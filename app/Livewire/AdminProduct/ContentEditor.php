<?php

namespace App\Livewire\AdminProduct;

use App\Contracts\ContentOverrideServiceInterface;
use App\Contracts\JourneyContentServiceInterface;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Admin Product side panel: edit a mentee-facing text in place.
 *
 * Opened by the pencil of <x-edit.text> with an encrypted payload (key,
 * default, label, page), so the browser cannot invent keys or defaults.
 * Saving publishes immediately; every save is logged with before/after for
 * the Super Admin, who can restore it in the admin panel ("Riwayat konten").
 * Also renders the floating "Mode edit / Lihat sebagai user" switch.
 */
class ContentEditor extends Component
{
    /**
     * Whether the panel is open.
     */
    public bool $open = false;

    /**
     * Override key being edited.
     */
    #[Locked]
    public string $key = '';

    /**
     * Code or config default of the key.
     */
    #[Locked]
    public string $default = '';

    /**
     * Human label of the element.
     */
    #[Locked]
    public string $label = '';

    /**
     * Route name of the page the element is on.
     */
    #[Locked]
    public ?string $page = null;

    /**
     * Show a textarea instead of a single line.
     */
    #[Locked]
    public bool $multiline = false;

    /**
     * The text being edited.
     */
    public string $value = '';

    /**
     * Open the panel for one element.
     *
     * @param  string  $token  Encrypted payload from <x-edit.text>.
     */
    #[On('content-editor-open')]
    public function openEditor(string $token): void
    {
        $overrides = app(ContentOverrideServiceInterface::class);

        if (! $overrides->canEdit($this->editor())) {
            abort(403);
        }

        try {
            $payload = decrypt($token);
        } catch (DecryptException) {
            return;
        }

        if (! is_array($payload) || ! is_string($payload['key'] ?? null)) {
            return;
        }

        $this->key = $payload['key'];
        $this->default = app(JourneyContentServiceInterface::class)->defaultText($this->key) ?? (string) ($payload['default'] ?? '');
        $this->label = (string) ($payload['label'] ?? $this->key);
        $this->page = is_string($payload['page'] ?? null) ? $payload['page'] : null;
        $this->multiline = (bool) ($payload['multiline'] ?? false) || str_ends_with($this->key, ':prompts') || mb_strlen($this->default) > 90;
        $this->value = $overrides->get($this->key, $this->default);
        $this->resetErrorBag();
        $this->open = true;
    }

    /**
     * Save and publish the text.
     */
    public function save(): void
    {
        $this->validate(['value' => ['nullable', 'string', 'max:5000']]);

        app(ContentOverrideServiceInterface::class)->saveText($this->editor(), $this->key, $this->value, $this->default, $this->page, $this->label);

        $this->finish(__('Tersimpan dan langsung tampil.'));
    }

    /**
     * Restore the code/config default.
     */
    public function restoreDefault(): void
    {
        app(ContentOverrideServiceInterface::class)->saveText($this->editor(), $this->key, '', $this->default, $this->page, $this->label);

        $this->finish(__('Kembali ke teks bawaan.'));
    }

    /**
     * Close without saving.
     */
    public function close(): void
    {
        $this->open = false;
    }

    /**
     * Turn the pencils on or off ("Lihat sebagai user").
     */
    public function toggleMode(): void
    {
        $overrides = app(ContentOverrideServiceInterface::class);

        if (! $overrides->canEdit($this->editor())) {
            abort(403);
        }

        $overrides->setEditing(! $overrides->isEditing($this->editor()));

        $this->js('window.location.reload()');
    }

    /**
     * Close the panel and reload the page so the new text shows everywhere.
     */
    private function finish(string $message): void
    {
        $this->open = false;
        $this->dispatch('sfx', name: 'success');
        session()->flash('content_editor_status', $message);
        $this->js('window.location.reload()');
    }

    /**
     * The signed-in editor.
     */
    private function editor(): User
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }

    /**
     * Render the switch and the panel (nothing for mentees).
     *
     * @return View The livewire.admin-product.content-editor view.
     */
    public function render(): View
    {
        $overrides = app(ContentOverrideServiceInterface::class);
        $user = Auth::user();

        return view('livewire.admin-product.content-editor', [
            'can_edit' => $user instanceof User && $overrides->canEdit($user),
            'editing' => $user instanceof User && $overrides->isEditing($user),
            'status' => session('content_editor_status'),
        ]);
    }
}
