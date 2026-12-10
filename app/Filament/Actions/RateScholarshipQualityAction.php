<?php

namespace App\Filament\Actions;

use App\Contracts\ScholarshipQualityServiceInterface;
use App\Models\Scholarship;
use App\Models\User;
use App\Support\AdminNewFeature;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

/**
 * "Rating data" (rating kualitas data beasiswa, keputusan Farhan 2026-12-10): an admin rates how trustworthy a
 * scholarship's data is after checking it against the official sources. 3+ locks the data from the AI research; 1-2
 * asks the AI to research it again tonight; 5 is only given by Admin Product after their own QC. The form lists the
 * mentee reports that question the current rating.
 */
class RateScholarshipQualityAction extends Action
{
    /**
     * Build the record action.
     *
     * @param  string|null  $name  Action name.
     * @return static The configured action.
     */
    public static function make(?string $name = 'rateScholarshipQuality'): static
    {
        return parent::make($name)
            ->label(fn (Scholarship $record): string => $record->quality_source === ScholarshipQualityServiceInterface::SOURCE_ADMIN ? 'Rating ulang data' : 'Beri rating data')
            ->icon('heroicon-o-star')
            ->color('warning')
            ->badge(AdminNewFeature::badge('scholarship_quality'))
            ->badgeColor('danger')
            ->visible(fn (): bool => self::admin() !== null && app(ScholarshipQualityServiceInterface::class)->canRate(self::admin(), 1))
            ->modalHeading(fn (Scholarship $record): string => 'Rating data: '.$record->scholarship_name)
            ->modalDescription('Cek dulu syarat, berkas, tahapan, dana, dan jadwal di situs resmi. Rating 3 ke atas mengunci data dari riset AI.')
            ->fillForm(fn (Scholarship $record): array => [
                'rating' => $record->quality_source === ScholarshipQualityServiceInterface::SOURCE_ADMIN ? (string) $record->quality_rating : null,
            ])
            ->schema([
                Text::make(fn (Scholarship $record): HtmlString => self::summary($record))
                    ->color('gray')
                    ->columnSpanFull(),
                Radio::make('rating')
                    ->label('Rating')
                    ->options(collect(ScholarshipQualityServiceInterface::LABELS)->mapWithKeys(fn (string $label, int $rating): array => [$rating => $rating.' · '.$label])->all())
                    ->descriptions([
                        5 => 'Sudah kamu QC sendiri, semua sesuai sumber resmi. Dikunci dari AI.',
                        4 => 'Lengkap dan sesuai sumber, ada detail kecil yang belum. Dikunci dari AI.',
                        3 => 'Inti benar, beberapa bagian masih kosong. Dikunci dari AI.',
                        2 => 'Ada yang salah atau kurang penting. AI riset ulang malam ini.',
                        1 => 'Banyak yang salah. AI riset ulang malam ini.',
                    ])
                    ->disableOptionWhen(fn (int|string $value): bool => self::admin() === null
                        || ! app(ScholarshipQualityServiceInterface::class)->canRate(self::admin(), (int) $value))
                    ->live()
                    ->required(),
                Textarea::make('note')
                    ->label(fn (Get $get): string => (int) $get('rating') > 0 && (int) $get('rating') < Scholarship::QUALITY_LOCK_MIN ? 'Apa yang kurang?' : 'Catatan (opsional)')
                    ->helperText(fn (Get $get): ?string => (int) $get('rating') > 0 && (int) $get('rating') < Scholarship::QUALITY_LOCK_MIN
                        ? 'Kunci dibuka: berkas, tahapan, syarat, dan dana boleh diganti AI. Checklist mentee tidak berubah.'
                        : null)
                    ->rows(3)
                    ->maxLength(1000)
                    ->required(fn (Get $get): bool => (int) $get('rating') > 0 && (int) $get('rating') < Scholarship::QUALITY_LOCK_MIN),
            ])
            ->action(function (Scholarship $record, array $data): void {
                $admin = self::admin();

                if ($admin === null) {
                    return;
                }

                try {
                    $rating = (int) ($data['rating'] ?? 0);
                    app(ScholarshipQualityServiceInterface::class)->rate($record, $admin, $rating, is_string($data['note'] ?? null) ? $data['note'] : null);

                    Notification::make()
                        ->title('Rating '.$rating.' tersimpan')
                        ->body($rating < Scholarship::QUALITY_LOCK_MIN ? 'Kunci dibuka, AI meriset ulang beasiswa ini malam ini.' : 'Data dikunci dari riset AI.')
                        ->success()
                        ->send();
                } catch (ValidationException $exception) {
                    Notification::make()->title((string) collect($exception->errors())->flatten()->first())->warning()->send();
                } catch (AuthorizationException $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();
                }
            });
    }

    /**
     * Current rating and the reports that question it, for the top of the form.
     */
    private static function summary(Scholarship $record): HtmlString
    {
        $quality = app(ScholarshipQualityServiceInterface::class);
        $current = $record->quality_rating === null
            ? 'Belum dirating (perlu disusun dari sumber resmi).'
            : sprintf(
                'Sekarang %d, %s, %s%s.',
                $record->quality_rating,
                $record->quality_source === ScholarshipQualityServiceInterface::SOURCE_ADMIN ? 'dari admin' : 'otomatis dari kurasi',
                $record->quality_rated_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y') ?? '-',
                filled($record->quality_note) ? ': '.$record->quality_note : '',
            );
        $lines = ['<p>'.e($current).'</p>'];
        $reports = $quality->recentReports($record);

        if ($reports !== []) {
            $lines[] = '<p style="margin-top:.5rem;font-weight:600;color:#b45309">! '.e((string) $quality->reportsSince($record)['total']).' laporan mentee sejak rating ini:</p><ul style="margin-top:.25rem;list-style:disc;padding-left:1.25rem">';

            foreach ($reports as $report) {
                $lines[] = '<li>'.e($report['kind']).': '.e($report['text']).'</li>';
            }

            $lines[] = '</ul>';
        }

        return new HtmlString(implode('', $lines));
    }

    /**
     * The signed-in admin, if any.
     */
    private static function admin(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}
