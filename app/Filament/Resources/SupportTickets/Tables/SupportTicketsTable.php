<?php

namespace App\Filament\Resources\SupportTickets\Tables;

use App\Contracts\SupportTicketServiceInterface;
use App\Contracts\SupportTriageServiceInterface;
use App\Enums\SupportTicketCategory;
use App\Enums\SupportTicketStatus;
use App\Models\SupportTicket;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * List table of the Tiket bantuan resource: columns, filters, the ticket
 * detail view, the private screenshot download and the status actions.
 * Feedback T2 (2026-12-08): the automatic check (Bukti), the AI sorting and the reply the mentee sees.
 */
class SupportTicketsTable
{
    /**
     * Admin labels of the nightly repair agent's progress (SupportAgentServiceInterface::STATUSES, Feedback T3).
     *
     * @var array<string, string>
     */
    public const AGENT_LABELS = [
        'dikerjakan' => 'Sedang dikerjakan',
        'diperbaiki_staging' => 'Diperbaiki di staging, cek dulu',
        'butuh_manusia' => 'Butuh tim',
    ];

    /**
     * Admin labels of the automatic check (SupportTriageServiceInterface::VERIFICATIONS).
     *
     * @var array<string, string>
     */
    public const VERIFICATION_LABELS = [
        'terbukti' => 'Terbukti (error tercatat)',
        'pola' => 'Banyak mentee',
        'diteruskan' => 'Diteruskan ke AI riset',
        'belum' => 'Belum ada bukti',
        'ragu' => 'Kurang jelas',
    ];

    /**
     * Add columns, filters and actions to the table.
     *
     * @param  Table  $table  The table to configure.
     * @return Table The configured table.
     */
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['user', 'handler']))
            ->emptyStateHeading('Belum ada tiket bantuan')
            ->emptyStateDescription('Laporan bug dan permintaan bantuan dari halaman Bantuan mentee akan muncul di sini.')
            ->emptyStateIcon('heroicon-o-lifebuoy')
            ->columns([
                TextColumn::make('subject')
                    ->label('Judul')
                    ->searchable()
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('category')
                    ->label('Jenis')
                    ->badge(),
                TextColumn::make('verification')
                    ->label('Bukti')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => self::VERIFICATION_LABELS[$state] ?? '—')
                    ->color(fn (?string $state): string => match ($state) {
                        'terbukti', 'pola' => 'danger',
                        'diteruskan' => 'info',
                        'ragu' => 'gray',
                        default => 'warning',
                    })
                    ->tooltip(fn (SupportTicket $record): ?string => $record->verification_note)
                    ->placeholder('—'),
                TextColumn::make('triage_severity')
                    ->label('Prioritas')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'tinggi' => 'danger',
                        'sedang' => 'warning',
                        default => 'gray',
                    })
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('agent_status')
                    ->label('AI Agent')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => self::AGENT_LABELS[$state] ?? '—')
                    ->color(fn (?string $state): string => match ($state) {
                        'diperbaiki_staging' => 'success',
                        'butuh_manusia' => 'warning',
                        default => 'gray',
                    })
                    ->tooltip(fn (SupportTicket $record): ?string => $record->agent_note)
                    ->placeholder('—')
                    ->toggleable(),
                IconColumn::make('reply')
                    ->label('Dibalas')
                    ->boolean()
                    ->getStateUsing(fn (SupportTicket $record): bool => filled($record->reply))
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Mentee')
                    ->placeholder('Akun dihapus')
                    ->searchable(),
                IconColumn::make('screenshot_path')
                    ->label('Gambar')
                    ->boolean()
                    ->getStateUsing(fn (SupportTicket $record): bool => filled($record->screenshot_path))
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Dikirim')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(SupportTicketStatus::options()),
                SelectFilter::make('category')
                    ->label('Jenis')
                    ->options(SupportTicketCategory::options()),
                SelectFilter::make('verification')
                    ->label('Bukti')
                    ->options(self::VERIFICATION_LABELS),
                SelectFilter::make('agent_status')
                    ->label('AI Agent')
                    ->options(self::AGENT_LABELS),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Lihat')
                    ->modalHeading('Detail tiket bantuan')
                    ->schema([
                        Section::make('Laporan mentee')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('subject')->label('Judul')->columnSpanFull(),
                                TextEntry::make('category')->label('Jenis')->badge(),
                                TextEntry::make('status')->label('Status')->badge(),
                                // Revisi 2026-12-07: one click straight to the page the mentee reported.
                                TextEntry::make('page_url')
                                    ->label('Halaman bermasalah')
                                    ->formatStateUsing(fn (?string $state): string => $state === null ? '—' : 'Buka halaman ↗ '.(parse_url($state, PHP_URL_PATH) ?: '/'))
                                    ->url(fn (SupportTicket $record): ?string => $record->page_url, shouldOpenInNewTab: true)
                                    ->color('primary')
                                    ->weight('bold')
                                    ->placeholder('— (laporan lama, halaman tidak tercatat)')
                                    ->columnSpanFull(),
                                TextEntry::make('screenshot_path')
                                    ->label('Tangkapan layar')
                                    ->html()
                                    ->formatStateUsing(fn (SupportTicket $record): string => self::screenshotHtml($record))
                                    ->placeholder('— (tidak dilampirkan)')
                                    ->columnSpanFull(),
                                TextEntry::make('description')
                                    ->label('Penjelasan & konteks')
                                    ->extraAttributes(['style' => 'white-space: pre-line'])
                                    ->columnSpanFull(),
                                TextEntry::make('user_agent')->label('Browser')->placeholder('—')->columnSpanFull(),
                            ]),
                        Section::make('Cek otomatis & AI')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('verification')->label('Bukti')->badge()
                                    ->formatStateUsing(fn (?string $state): string => self::VERIFICATION_LABELS[$state] ?? '—')->placeholder('—'),
                                TextEntry::make('triage_severity')->label('Prioritas (AI)')->badge()->placeholder('—'),
                                TextEntry::make('verification_note')->label('Yang ditemukan sistem')->placeholder('— (belum ada bukti)')->columnSpanFull(),
                                TextEntry::make('triage_summary')->label('Ringkasan AI')->placeholder('— (belum dipilah)')->columnSpanFull(),
                                TextEntry::make('duplicate_of_id')->label('Sama dengan tiket')
                                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : '#'.$state)->placeholder('—'),
                                TextEntry::make('triage_kind')->label('Jenis menurut AI')->placeholder('—'),
                                TextEntry::make('agent_status')->label('AI Agent perbaikan')->badge()
                                    ->formatStateUsing(fn (?string $state): string => self::AGENT_LABELS[$state] ?? '—')->placeholder('— (belum diambil)'),
                                TextEntry::make('agent_ref')->label('Commit di staging')->placeholder('—')->copyable(),
                                TextEntry::make('agent_note')->label('Catatan AI Agent (cara cek di staging)')
                                    ->extraAttributes(['style' => 'white-space: pre-line'])->placeholder('—')->columnSpanFull(),
                                TextEntry::make('reply')->label('Balasan yang dilihat mentee')
                                    ->formatStateUsing(fn (SupportTicket $record): string => (string) $record->reply.($record->reply_source === 'ai' ? ' (Mentor AI)' : ''))
                                    ->placeholder('— (belum dibalas)')->columnSpanFull(),
                            ]),
                        Section::make('Penanganan')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('user.name')->label('Mentee')->placeholder('Akun dihapus'),
                                TextEntry::make('user.email')->label('Email')->placeholder('—')->copyable(),
                                TextEntry::make('created_at')->label('Dikirim')->dateTime(),
                                TextEntry::make('handler.name')->label('Ditangani oleh')->placeholder('—'),
                                TextEntry::make('resolved_at')->label('Selesai pada')->dateTime()->placeholder('—'),
                                TextEntry::make('admin_note')->label('Catatan admin')->placeholder('—')->columnSpanFull(),
                            ]),
                    ]),
                Action::make('downloadScreenshot')
                    ->label('Unduh gambar')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->authorize('view')
                    ->visible(fn (SupportTicket $record): bool => filled($record->screenshot_path))
                    ->action(fn (SupportTicket $record): ?StreamedResponse => Storage::disk('local')->exists((string) $record->screenshot_path)
                        ? Storage::disk('local')->download((string) $record->screenshot_path)
                        : null),
                Action::make('reply')
                    ->label('Balas mentee')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('primary')
                    ->authorize('update')
                    ->visible(fn (SupportTicket $record): bool => $record->user_id !== null)
                    ->modalHeading('Balas mentee')
                    ->modalDescription('Balasan muncul di tombol Tanya / lapor mentee (dengan titik merah) dan menggantikan jawaban Mentor AI.')
                    ->fillForm(fn (SupportTicket $record): array => ['reply' => $record->reply_source === 'admin' ? $record->reply : null])
                    ->schema([
                        Textarea::make('reply')
                            ->label('Balasan (dilihat mentee, pakai "kamu")')
                            ->required()
                            ->rows(4)
                            ->maxLength(SupportTicketServiceInterface::MAX_DESCRIPTION_LENGTH),
                    ])
                    ->action(function (SupportTicket $record, array $data): void {
                        $admin = Auth::user();

                        if (! $admin instanceof User) {
                            return;
                        }

                        app(SupportTicketServiceInterface::class)->reply($record, $admin, (string) ($data['reply'] ?? ''));

                        Notification::make()->success()->title('Balasan terkirim ke mentee')->send();
                    }),
                ActionGroup::make([
                    Action::make('retriage')
                        ->label('Cek & pilah ulang')
                        ->icon('heroicon-o-arrow-path')
                        ->authorize('update')
                        ->action(function (SupportTicket $record): void {
                            $record->forceFill(['triage_status' => 'pending', 'triage_attempts' => 0])->save();
                            $done = app(SupportTriageServiceInterface::class)->triage($record);

                            Notification::make()->{$done ? 'success' : 'warning'}()
                                ->title($done ? 'Tiket sudah dicek dan dipilah ulang' : 'Cek otomatis selesai, pemilahan AI belum berhasil')
                                ->send();
                        }),
                    Action::make('requeueAgent')
                        ->label('Kembalikan ke AI Agent')
                        ->icon('heroicon-o-cpu-chip')
                        ->authorize('update')
                        ->visible(fn (SupportTicket $record): bool => $record->agent_status !== null && $record->status->isOpen())
                        ->requiresConfirmation()
                        ->modalDescription('Tiket masuk lagi ke antrean AI Agent perbaikan malam. Catatan agent sebelumnya tetap tersimpan.')
                        ->action(function (SupportTicket $record): void {
                            $record->forceFill(['agent_status' => null, 'agent_updated_at' => now()])->save();

                            Notification::make()->success()->title('Tiket kembali ke antrean AI Agent')->send();
                        }),
                    self::statusAction('startHandling', SupportTicketStatus::InProgress, 'Tangani', 'heroicon-o-wrench-screwdriver', 'info'),
                    self::statusAction('resolve', SupportTicketStatus::Resolved, 'Tandai selesai', 'heroicon-o-check-circle', 'success'),
                    self::statusAction('close', SupportTicketStatus::Closed, 'Tutup', 'heroicon-o-x-circle', 'gray'),
                ])->label('Ubah status')->button(),
            ]);
    }

    /**
     * Inline preview of the private screenshot (data URI, admin only), clickable to open full size.
     *
     * @param  SupportTicket  $record  The ticket.
     * @return string Safe HTML, or a dash when the file is missing.
     */
    private static function screenshotHtml(SupportTicket $record): string
    {
        $path = (string) $record->screenshot_path;
        $disk = Storage::disk('local');

        if ($path === '' || ! $disk->exists($path)) {
            return '—';
        }

        $mime = $disk->mimeType($path);
        $mime = is_string($mime) && in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true) ? $mime : 'image/png';
        $src = 'data:'.$mime.';base64,'.base64_encode((string) $disk->get($path));

        return '<a href="'.e($src).'" target="_blank" rel="noopener"><img src="'.e($src).'" alt="Tangkapan layar laporan" style="max-height:28rem;width:100%;object-fit:contain;border-radius:12px;border:1px solid rgb(0 0 0 / .1)"></a>';
    }

    /**
     * Build one action that moves an open ticket to the given status.
     *
     * @param  string  $name  Action name.
     * @param  SupportTicketStatus  $status  Target status.
     * @param  string  $label  Button label.
     * @param  string  $icon  Heroicon name.
     * @param  string  $color  Filament color.
     * @return Action The configured action.
     */
    private static function statusAction(string $name, SupportTicketStatus $status, string $label, string $icon, string $color): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->authorize('update')
            ->visible(fn (SupportTicket $record): bool => $record->status->isOpen() && $record->status !== $status)
            ->modalHeading($label.' tiket')
            ->modalDescription($status === SupportTicketStatus::Resolved
                ? 'Pelapor otomatis mendapat '.(int) config('coins.report_fixed_reward', 1).' Diamond sebagai terima kasih (sekali per tiket).'
                : null)
            ->schema([
                Textarea::make('admin_note')
                    ->label('Catatan admin (internal)')
                    ->rows(3)
                    ->maxLength(SupportTicketServiceInterface::MAX_DESCRIPTION_LENGTH),
            ])
            ->action(function (SupportTicket $record, array $data) use ($status): void {
                $admin = Auth::user();

                if (! $admin instanceof User) {
                    return;
                }

                $note = $data['admin_note'] ?? null;

                app(SupportTicketServiceInterface::class)->updateStatus($record, $admin, $status, is_string($note) ? $note : null);

                Notification::make()->success()->title('Status tiket diperbarui menjadi '.$status->label())->send();
            });
    }
}
