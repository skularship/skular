<?php

namespace App\Livewire\Mentor;

use App\Contracts\LiveMentorContextServiceInterface;
use App\Contracts\LiveMentorServiceInterface;
use App\Contracts\MissionServiceInterface;
use App\Exceptions\AiMentorException;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Live Mentor AI (revisi 2026-12-05): the floating mentor button on every mentee page (layouts.app). It knows the
 * page it was opened on (route captured at mount, #[Locked]) and, on send, the question or step in view
 * (window.skularMentorFocus). Template questions per page kind, daily Diamond tiers (LiveMentorServiceInterface),
 * the answer-style setup on first open plus reminders, and a short feedback card when the mentee closes a session
 * with answers. The transcript lives in the server session only (never in the database).
 *
 * Masukan mentee 2026-12-09 ("nggak bisa lihat percakapan sebelumnya, tiap chat kayak beda konteks"): closing the
 * panel, the feedback card and the idle timeout no longer wipe the transcript. The idle timeout only starts a new
 * feedback session id.
 *
 * Keputusan Farhan 2026-12-10 ("jangan selamanya menyimpan teks, tapi punya konteks"): the conversation belongs to ONE
 * page. While the mentee stays on it the mentor keeps the earlier turns; another page (or "Mulai ulang") starts a fresh
 * conversation. When the mentor asks back it offers simple choices (tap = ask), plus "Tulis sendiri".
 */
class LiveChat extends Component
{
    private const SESSION_KEY = 'live_mentor.session';

    private const TRANSCRIPT_KEY = 'live_mentor.transcript';

    private const FEEDBACK_DUE_KEY = 'live_mentor.feedback_due';

    private const SETUP_SEEN_KEY = 'live_mentor.setup_seen';

    /**
     * Session id whose feedback the mentee skipped: closing the panel does not ask again for it.
     */
    private const FEEDBACK_SKIPPED_KEY = 'live_mentor.feedback_skipped';

    /**
     * Set when the feedback card came from "Obrolan baru": the transcript is cleared after it.
     */
    private const CLEAR_AFTER_FEEDBACK_KEY = 'live_mentor.clear_after_feedback';

    private const MAX_TRANSCRIPT = 60;

    #[Locked]
    public string $route_name = '';

    /**
     * @var array<string, int|string>
     */
    #[Locked]
    public array $route_params = [];

    /**
     * Whether the panel was opened on this page (loads prices and the transcript).
     */
    public bool $opened = false;

    /**
     * Panel screen: chat | setup | feedback.
     */
    public string $screen = 'chat';

    public string $question = '';

    /**
     * Role mode of the chat (config('live_mentor.modes'), masukan mentee 2026-12-06).
     */
    public string $mode = 'umum';

    /**
     * Answer-style form.
     *
     * @var array{length: string, tone: string, format: string, examples: string, note: string}
     */
    public array $prefs = ['length' => 'singkat', 'tone' => 'santai', 'format' => 'poin', 'examples' => 'ya', 'note' => ''];

    public string $rating = '';

    /**
     * @var array<int, string>
     */
    public array $tags = [];

    public string $note = '';

    /**
     * Whether to show the "atur gaya jawaban" reminder under the last answer.
     */
    public bool $remind_preferences = false;

    /**
     * Capture the page the mentor lives on.
     */
    public function mount(): void
    {
        $route = request()->route();
        $this->route_name = (string) $route?->getName();

        $params = [];

        foreach ($route?->parameters() ?? [] as $key => $value) {
            $value = $value instanceof Model ? $value->getKey() : $value;

            if (is_int($value) || is_string($value)) {
                $params[(string) $key] = is_string($value) ? Str::limit($value, 80, '') : $value;
            }
        }

        $this->route_params = $params;
    }

    /**
     * Open the panel: start or continue the session, then pick the first screen.
     */
    public function open(LiveMentorServiceInterface $mentor): void
    {
        $this->opened = true;
        $this->rollSession($mentor);

        $preferences = $mentor->preferences($this->user());
        $this->prefs = array_intersect_key($preferences, $this->prefs);

        if (session()->has(self::FEEDBACK_DUE_KEY)) {
            $this->screen = 'feedback';
        } elseif (! $preferences['is_set'] && ! session()->get(self::SETUP_SEEN_KEY, false) && $mentor->askedToday($this->user()) === 0) {
            $this->screen = 'setup';
        } else {
            $this->screen = 'chat';
        }
    }

    /**
     * Ask a typed question.
     *
     * @param  string|null  $focus  What is in view ("tryout:R-12"), from window.skularMentorFocus().
     * @param  string  $title  Browser title of the page.
     */
    public function send(LiveMentorServiceInterface $mentor, LiveMentorContextServiceInterface $contexts, ?string $focus = null, string $title = ''): void
    {
        $this->ask($mentor, $contexts, $this->question, $focus, $title, null);
    }

    /**
     * Ask a template question.
     *
     * @param  string  $key  Template key of config('live_mentor.templates').
     * @param  string|null  $focus  What is in view.
     * @param  string  $title  Browser title of the page.
     */
    public function askTemplate(LiveMentorServiceInterface $mentor, LiveMentorContextServiceInterface $contexts, string $key, ?string $focus = null, string $title = ''): void
    {
        $text = collect((array) config('live_mentor.templates', []))
            ->map(fn ($group): array => (array) $group)
            ->flatMap(fn (array $group): array => $group)
            ->get($key);

        if (! is_string($text)) {
            return;
        }

        $this->ask($mentor, $contexts, $text, $focus, $title, $key);
    }

    /**
     * Answer the mentor's question back by tapping one of its choices (keputusan Farhan 2026-12-10). The choice text
     * is read from the server transcript, never from the browser.
     *
     * @param  int  $index  Position of the choice under the last answer.
     * @param  string|null  $focus  What is in view.
     * @param  string  $title  Browser title of the page.
     */
    public function choose(LiveMentorServiceInterface $mentor, LiveMentorContextServiceInterface $contexts, int $index, ?string $focus = null, string $title = ''): void
    {
        $last = collect($this->transcript())->last();
        $choice = is_array($last) && $last['role'] === 'assistant' ? ($last['choices'][$index] ?? null) : null;

        if (! is_string($choice) || $choice === '') {
            return;
        }

        $this->ask($mentor, $contexts, $choice, $focus, $title, null);
    }

    /**
     * Switch the role mode; a new role starts with its starter question so the mentor opens the conversation.
     *
     * @param  string  $mode  Key of config('live_mentor.modes').
     * @param  string|null  $focus  What is in view.
     * @param  string  $title  Browser title of the page.
     */
    public function setMode(LiveMentorServiceInterface $mentor, LiveMentorContextServiceInterface $contexts, string $mode, ?string $focus = null, string $title = ''): void
    {
        $modes = (array) config('live_mentor.modes', []);

        if (! array_key_exists($mode, $modes) || $mode === $this->mode) {
            return;
        }

        $this->mode = $mode;
        $starter = data_get($modes, $mode.'.starter');

        if (is_string($starter) && $starter !== '') {
            $this->ask($mentor, $contexts, $starter, $focus, $title, null);
        }
    }

    /**
     * Save the answer style from the setup screen or a reminder.
     */
    public function savePreferences(LiveMentorServiceInterface $mentor): void
    {
        $this->prefs = array_intersect_key($mentor->savePreferences($this->user(), $this->prefs), $this->prefs);
        session()->put(self::SETUP_SEEN_KEY, true);
        $this->remind_preferences = false;
        $this->screen = 'chat';
        $this->dispatch('sfx', name: 'success');
        $this->dispatch('toast', variant: 'success', text: __('Gaya jawaban mentor tersimpan.'));
    }

    /**
     * Skip the setup for now (reminders come back later).
     */
    public function skipSetup(): void
    {
        session()->put(self::SETUP_SEEN_KEY, true);
        $this->screen = 'chat';
    }

    /**
     * Open the style form again from the chat.
     */
    public function editPreferences(): void
    {
        $this->screen = 'setup';
    }

    /**
     * Closing the panel: ask for feedback once when this session has answers.
     *
     * @return bool True when the panel may close now.
     */
    public function requestClose(LiveMentorServiceInterface $mentor): bool
    {
        if ($this->screen === 'chat' && session()->get(self::FEEDBACK_SKIPPED_KEY) !== $this->sessionUuid() && $mentor->needsFeedback($this->user(), $this->sessionUuid())) {
            session()->put(self::FEEDBACK_DUE_KEY, $this->sessionUuid());
            $this->screen = 'feedback';

            return false;
        }

        return true;
    }

    /**
     * Send the session feedback; the conversation stays unless it came from "Obrolan baru".
     */
    public function submitFeedback(LiveMentorServiceInterface $mentor): void
    {
        $uuid = (string) session()->get(self::FEEDBACK_DUE_KEY, $this->sessionUuid());

        try {
            $mentor->submitFeedback($this->user(), $uuid, $this->rating, $this->tags, $this->note, $this->contextType());
        } catch (ValidationException $exception) {
            $this->addError('feedback', (string) collect($exception->errors())->flatten()->first());

            return;
        }

        $this->finishFeedback();
        $this->dispatch('sfx', name: 'success');
        $this->dispatch('live-mentor-close');
        $this->dispatch('toast', variant: 'success', text: __('Makasih! Mentor bakal menyesuaikan jawabannya buat kamu.'));
    }

    /**
     * Skip the feedback; the conversation stays unless it came from "Obrolan baru".
     */
    public function skipFeedback(): void
    {
        session()->put(self::FEEDBACK_SKIPPED_KEY, (string) session()->get(self::FEEDBACK_DUE_KEY, $this->sessionUuid()));
        $this->finishFeedback();
        $this->dispatch('live-mentor-close');
    }

    /**
     * Start a new conversation now (the only way the transcript is cleared on purpose).
     */
    public function newSession(LiveMentorServiceInterface $mentor): void
    {
        if (session()->get(self::FEEDBACK_SKIPPED_KEY) !== $this->sessionUuid() && $mentor->needsFeedback($this->user(), $this->sessionUuid())) {
            session()->put(self::FEEDBACK_DUE_KEY, $this->sessionUuid());
            session()->put(self::CLEAR_AFTER_FEEDBACK_KEY, true);
            $this->screen = 'feedback';

            return;
        }

        $this->closeSession();
        $this->screen = 'chat';
    }

    /**
     * Render the floating button and, once opened, the panel.
     *
     * @return View The livewire.mentor.live-chat view.
     */
    public function render(LiveMentorServiceInterface $mentor): View
    {
        $hidden = ! $mentor->enabled() || in_array($this->route_name, (array) config('live_mentor.hidden_routes', []), true);
        $user = $this->user();
        $type = $this->contextType();
        /** @var array<string, array<string, string>> $templates */
        $templates = (array) config('live_mentor.templates', []);

        return view('livewire.mentor.live-chat', [
            'hidden' => $hidden,
            'messages' => $this->opened ? $this->transcript() : [],
            'next_cost' => $this->opened && ! $hidden ? $mentor->nextCost($user) : 0,
            'asked_today' => $this->opened && ! $hidden ? $mentor->askedToday($user) : 0,
            'per_tier' => max(1, (int) config('live_mentor.price.per_tier', 3)),
            'balance' => $this->opened ? (int) $user->fresh()?->coin_balance : 0,
            'diamond_ways' => $this->opened && ! $hidden ? app(MissionServiceInterface::class)->diamondWays() : [],
            'templates' => $templates[$type] ?? $templates['umum'] ?? [],
            'focus_templates' => $templates['soal'] ?? [],
            'options' => (array) config('live_mentor.preferences', []),
            'ratings' => (array) config('live_mentor.ratings', []),
            'feedback_tags' => (array) config('live_mentor.feedback_tags', []),
            'max_length' => (int) config('live_mentor.max_question_length', 600),
            'modes' => (array) config('live_mentor.modes', []),
        ]);
    }

    /**
     * Charge, ask and keep the turn in the session transcript.
     */
    private function ask(LiveMentorServiceInterface $mentor, LiveMentorContextServiceInterface $contexts, string $text, ?string $focus, string $title, ?string $template_key): void
    {
        $this->resetErrorBag('question');
        $this->rollSession($mentor);
        $user = $this->user();
        $text = trim($text);
        $focus = $focus !== null ? Str::limit($focus, 60, '') : null;

        $context = $contexts->resolve($user, $this->route_name, $this->route_params, $focus, Str::limit($title, 120, ''));
        $history = array_values(array_filter($this->transcript(), fn (array $turn): bool => ! ($turn['error'] ?? false)));
        // The choices the mentor offered stay in the history, so a tapped "B" makes sense to the model.
        $history = array_map(fn (array $turn): array => [
            'role' => $turn['role'],
            'content' => $turn['content'].(($turn['choices'] ?? []) !== [] ? "\n(Pilihan yang kamu tawarkan: ".implode('; ', $turn['choices']).')' : ''),
        ], $history);

        try {
            $reply = $mentor->ask($user, $text, $context, $history, $this->sessionUuid(), $template_key, $this->mode);
        } catch (ValidationException $exception) {
            $this->addError('question', (string) collect($exception->errors())->flatten()->first());

            return;
        } catch (AiMentorException $exception) {
            $this->push(['role' => 'user', 'content' => $text, 'label' => $context->label]);
            $this->push(['role' => 'assistant', 'content' => $exception->getMessage(), 'error' => true]);
            $this->question = '';

            return;
        }

        $this->push(['role' => 'user', 'content' => $text, 'label' => $context->label]);
        $this->push(['role' => 'assistant', 'content' => $reply->answer, 'cost' => $reply->cost, 'profile' => $reply->used_profile, 'choices' => $reply->choices]);
        $this->question = '';
        $this->remind_preferences = $mentor->shouldRemindPreferences($user);
        $this->dispatch('wallet-updated');
        $this->dispatch('sfx', name: 'ai');
    }

    /**
     * Keep the session alive, or start a new session id after the idle time (its feedback becomes due). The
     * transcript stays, so the mentee can scroll back and the mentor keeps the earlier turns as history.
     */
    private function rollSession(LiveMentorServiceInterface $mentor): void
    {
        /** @var array{uuid?: string, last_at?: int}|null $state */
        $state = session()->get(self::SESSION_KEY);
        $idle = max(1, (int) config('live_mentor.session_idle_minutes', 30)) * 60;

        if (is_array($state) && isset($state['uuid'], $state['last_at']) && time() - (int) $state['last_at'] > $idle) {
            if ($mentor->needsFeedback($this->user(), (string) $state['uuid'])) {
                session()->put(self::FEEDBACK_DUE_KEY, (string) $state['uuid']);
            }

            session()->forget(self::SESSION_KEY);
            $state = null;
        }

        session()->put(self::SESSION_KEY, [
            'uuid' => is_array($state) && isset($state['uuid']) ? (string) $state['uuid'] : Str::uuid()->toString(),
            'last_at' => time(),
        ]);
    }

    /**
     * After the feedback card: clear the conversation only when the mentee asked for a new one.
     */
    private function finishFeedback(): void
    {
        if (session()->pull(self::CLEAR_AFTER_FEEDBACK_KEY, false)) {
            $this->closeSession();

            return;
        }

        session()->forget(self::FEEDBACK_DUE_KEY);
        $this->rating = '';
        $this->tags = [];
        $this->note = '';
        $this->screen = 'chat';
    }

    /**
     * End the current session, its transcript and any due feedback.
     */
    private function closeSession(): void
    {
        session()->forget([self::SESSION_KEY, self::TRANSCRIPT_KEY, self::FEEDBACK_DUE_KEY, self::FEEDBACK_SKIPPED_KEY, self::CLEAR_AFTER_FEEDBACK_KEY]);
        $this->rating = '';
        $this->tags = [];
        $this->note = '';
        $this->remind_preferences = false;
        $this->screen = 'chat';
    }

    /**
     * Current session id.
     */
    private function sessionUuid(): string
    {
        $state = session()->get(self::SESSION_KEY);

        if (! is_array($state) || ! isset($state['uuid'])) {
            $state = ['uuid' => Str::uuid()->toString(), 'last_at' => time()];
            session()->put(self::SESSION_KEY, $state);
        }

        return (string) $state['uuid'];
    }

    /**
     * Turns kept in the session for THIS page (another page's conversation reads as empty).
     *
     * @return array<int, array{role: string, content: string, label?: string, error?: bool, cost?: int, profile?: bool, choices?: list<string>}>
     */
    private function transcript(): array
    {
        $stored = session()->get(self::TRANSCRIPT_KEY, []);

        if (! is_array($stored) || ($stored['page'] ?? null) !== $this->pageKey() || ! is_array($stored['turns'] ?? null)) {
            return [];
        }

        return array_values($stored['turns']);
    }

    /**
     * Add one turn to the session transcript; on a new page the old conversation is dropped first.
     *
     * @param  array{role: string, content: string, label?: string, error?: bool, cost?: int, profile?: bool, choices?: list<string>}  $turn
     */
    private function push(array $turn): void
    {
        $turns = [...$this->transcript(), $turn];
        session()->put(self::TRANSCRIPT_KEY, ['page' => $this->pageKey(), 'turns' => array_slice($turns, -self::MAX_TRANSCRIPT)]);
    }

    /**
     * The page the conversation belongs to: route name + its parameters.
     */
    private function pageKey(): string
    {
        return $this->route_name.'|'.json_encode($this->route_params);
    }

    /**
     * Page kind for the template questions.
     */
    private function contextType(): string
    {
        $route = $this->route_name;

        return match (true) {
            in_array($route, ['tryout.review', 'tryout.study'], true) => 'tryout',
            str_starts_with($route, 'tryout.') => 'tryout',
            str_starts_with($route, 'iq.') => 'iq',
            $route === 'scholarships.show' => 'beasiswa',
            $route === 'modules.show' => 'modul',
            $route === 'dashboard', str_starts_with($route, 'journey.'), str_starts_with($route, 'jalur.'), $route === 'profile.self' => 'langkah',
            default => 'umum',
        };
    }

    /**
     * The signed-in mentee.
     */
    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
