<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\GameStatements\GameStatementResource;
use App\Filament\Resources\IqQuestions\IqQuestionResource;
use App\Filament\Resources\LandingAnnouncements\LandingAnnouncementResource;
use App\Filament\Resources\Modules\ModuleResource;
use App\Filament\Resources\Notices\NoticeResource;
use App\Filament\Resources\Scholarships\ScholarshipResource;
use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Filament\Resources\TryoutQuestions\TryoutQuestionResource;
use App\Filament\Widgets\ActionInbox;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\WidgetConfiguration;
use Illuminate\Contracts\Support\Htmlable;

/**
 * The one dashboard of the curriculum + product team (revisi 2026-12-05: Kurikulum and Product are one team).
 *
 * Top: "Perlu ditindak" (ActionInbox), the queues someone has to clear. Then shortcuts grouped exactly like the
 * mentee menus (Daftar, Beasiswa, Latihan, Game, Toko, Lonceng & Event, Landing, Pengaturan Situs), each with a
 * link to the mentee page it changes, then the existing widgets. Every shortcut only shows when the admin may use it.
 */
class Dashboard extends BaseDashboard
{
    /**
     * Get the dashboard subheading.
     *
     * @return string|null Subheading text.
     */
    public function getSubheading(): string|Htmlable|null
    {
        return 'Satu tempat untuk tim kurikulum dan produk: bereskan antrean di atas, lalu ubah isi tiap menu mentee lewat pintasan di bawah.';
    }

    /**
     * Lay out the shortcuts above the widgets.
     *
     * @param  Schema  $schema  The page schema.
     * @return Schema The configured schema.
     */
    public function content(Schema $schema): Schema
    {
        $groups = array_filter($this->shortcutGroups(), fn (array $group): bool => array_filter($group['actions'], fn (Action $action): bool => $action->isVisible()) !== []);
        $sections = [];

        foreach ($groups as $title => $group) {
            $sections[] = Section::make($title)
                ->description($group['about'])
                ->compact()
                ->schema([Actions::make($group['actions'])]);
        }

        $components = parent::content($schema)->getComponents();

        if ($sections !== []) {
            array_unshift($components, Section::make('Ubah apa yang mentee lihat')
                ->description('Dikelompokkan sama persis dengan menu mentee.')
                ->collapsible()
                ->schema([Grid::make(['default' => 1, 'md' => 2, 'xl' => 4])->schema($sections)]));
        }

        // The queues come first, above the shortcuts (the widget grid below no longer holds ActionInbox).
        if (ActionInbox::canView()) {
            array_unshift($components, Livewire::make(ActionInbox::class));
        }

        return $schema->components($components);
    }

    /**
     * Widgets of the grid below the shortcuts; ActionInbox is placed on top by content().
     *
     * @return array<class-string|WidgetConfiguration>
     */
    public function getWidgets(): array
    {
        return array_values(array_filter(parent::getWidgets(), fn (string|WidgetConfiguration $widget): bool => $widget !== ActionInbox::class));
    }

    /**
     * Shortcuts per mentee menu.
     *
     * @return array<string, array{about: string, actions: array<int, Action>}>
     */
    protected function shortcutGroups(): array
    {
        $settings_tab = fn (string $name, string $label): Action => Action::make("settings_{$name}")
            ->label('Pengaturan '.$label)
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->color('gray')
            ->link()
            ->url(fn (): string => SiteSettings::getUrl(['tab' => $name]))
            ->visible(fn (): bool => SiteSettings::canAccess());

        return [
            'Daftar' => [
                'about' => 'Langkah persiapan, modul, dan bantuan AI menulis.',
                'actions' => [
                    Action::make('createModule')->label('Buat modul baru')->icon(Heroicon::OutlinedPlus)
                        ->url(fn (): string => ModuleResource::getUrl('create'))->visible(fn (): bool => ModuleResource::canCreate()),
                    Action::make('draftModules')->label('Modul draf')->icon(Heroicon::OutlinedPencilSquare)->color('warning')
                        ->url(fn (): string => ModuleResource::getUrl('index', ['filters' => ['content_status' => ['value' => 'draft']]]))
                        ->visible(fn (): bool => ModuleResource::canViewAny()),
                    Action::make('modules')->label('Semua modul')->icon(Heroicon::OutlinedBookOpen)->color('gray')
                        ->url(fn (): string => ModuleResource::getUrl('index'))->visible(fn (): bool => ModuleResource::canViewAny()),
                    $settings_tab('daftar', 'Daftar'),
                    $this->menteePage('daftar_page', 'dashboard'),
                ],
            ],
            'Beasiswa' => [
                'about' => 'Katalog beasiswa, syarat, tahapan, dan batas Pilihanku.',
                'actions' => [
                    Action::make('createScholarship')->label('Tambah beasiswa')->icon(Heroicon::OutlinedPlus)
                        ->url(fn (): string => ScholarshipResource::getUrl('create'))->visible(fn (): bool => ScholarshipResource::canCreate()),
                    Action::make('scholarships')->label('Semua beasiswa')->icon(Heroicon::OutlinedAcademicCap)->color('gray')
                        ->url(fn (): string => ScholarshipResource::getUrl('index'))->visible(fn (): bool => ScholarshipResource::canViewAny()),
                    $settings_tab('beasiswa', 'Beasiswa'),
                    $this->menteePage('beasiswa_page', 'scholarships.index'),
                ],
            ],
            'Latihan' => [
                'about' => 'Try Out, Tes IQ, dan kuota mentor AI.',
                'actions' => [
                    Action::make('tryoutQuestions')->label('Bank soal Try Out')->icon(Heroicon::OutlinedClipboardDocumentList)
                        ->url(fn (): string => TryoutQuestionResource::getUrl('index'))->visible(fn (): bool => TryoutQuestionResource::canViewAny()),
                    Action::make('iqQuestions')->label('Bank soal IQ')->icon(Heroicon::OutlinedLightBulb)->color('gray')
                        ->url(fn (): string => IqQuestionResource::getUrl('index'))->visible(fn (): bool => IqQuestionResource::canViewAny()),
                    $settings_tab('latihan', 'Latihan'),
                    $this->menteePage('latihan_page', 'practice.index'),
                ],
            ],
            'Game' => [
                'about' => 'Soal Benar atau Mitos, Kuis Beasiswa, Arena, misi harian.',
                'actions' => [
                    Action::make('gameStatements')->label('Soal game')->icon(Heroicon::OutlinedPuzzlePiece)
                        ->url(fn (): string => GameStatementResource::getUrl('index'))->visible(fn (): bool => GameStatementResource::canViewAny()),
                    $settings_tab('game', 'Game'),
                    $settings_tab('misi', 'Misi & EXP'),
                    $this->menteePage('game_page', 'game.index'),
                ],
            ],
            'Toko & Diamond' => [
                'about' => 'Harga, paket Diamond, Tukar Diamond, voucher (persetujuan ganda).',
                'actions' => [
                    $settings_tab('toko', 'Toko & Diamond'),
                    $this->menteePage('toko_page', 'premium'),
                ],
            ],
            'Lonceng & Event' => [
                'about' => 'Notifikasi di lonceng mentee dan jadwal event.',
                'actions' => [
                    Action::make('createNotice')->label('Kirim notifikasi')->icon(Heroicon::OutlinedBell)
                        ->url(fn (): string => NoticeResource::getUrl('create'))->visible(fn (): bool => NoticeResource::canCreate()),
                    Action::make('events')->label('Event')->icon(Heroicon::OutlinedCalendarDays)->color('gray')
                        ->url(fn (): string => EventResource::getUrl('index'))->visible(fn (): bool => EventResource::canViewAny()),
                ],
            ],
            'Landing & Bantuan' => [
                'about' => 'Pengumuman berjalan, testimoni, dan FAQ.',
                'actions' => [
                    Action::make('announcements')->label('Pengumuman landing')->icon(Heroicon::OutlinedMegaphone)
                        ->url(fn (): string => LandingAnnouncementResource::getUrl('index'))->visible(fn (): bool => LandingAnnouncementResource::canViewAny()),
                    Action::make('testimonials')->label('Testimoni')->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('gray')
                        ->url(fn (): string => TestimonialResource::getUrl('index'))->visible(fn (): bool => TestimonialResource::canViewAny()),
                    Action::make('faqs')->label('FAQ')->icon(Heroicon::OutlinedQuestionMarkCircle)->color('gray')
                        ->url(fn (): string => FaqResource::getUrl('index'))->visible(fn (): bool => FaqResource::canViewAny()),
                    $this->menteePage('landing_page', 'home'),
                ],
            ],
            'Teks di halaman mentee' => [
                'about' => 'Buka halaman mentee, nyalakan mode edit, lalu klik pensil di teks mana pun.',
                'actions' => [
                    $this->menteePage('edit_texts', 'dashboard', 'Edit teks langsung'),
                    $settings_tab('umum', 'Umum & Loading'),
                ],
            ],
        ];
    }

    /**
     * Link that opens a mentee page in a new tab.
     */
    private function menteePage(string $name, string $route, string $label = 'Lihat halaman mentee'): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->color('gray')
            ->link()
            ->url(fn (): string => route($route))
            ->openUrlInNewTab();
    }
}
