<?php

namespace App\Filament\Resources\ExamAttempts\Tables;

use App\Models\ExamAttempt;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Actions\Action;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

class ExamAttemptsTable
{
    /**
     * Label tampilan status (bahasa Indonesia).
     * Key "locked" bukan nilai di database, melainkan turunan dari
     * status = in_progress dan is_locked = true.
     */
    private const STATUS_LABELS = [
        'in_progress' => 'Sedang Mengerjakan',
        'submitted'   => 'Selesai',
        'expired'     => 'Waktu Habis',
        'locked'      => 'Terkunci',
    ];

    /**
     * Warna badge status.
     * Pilihan warna Filament: primary, success, warning, danger, info, gray.
     */
    private const STATUS_COLORS = [
        'in_progress' => 'warning', // kuning
        'submitted'   => 'success', // hijau
        'expired'     => 'gray',    // abu-abu
        'locked'      => 'danger',  // merah
    ];

    /**
     * Tentukan status yang ditampilkan untuk satu attempt.
     */
    private static function statusKey(ExamAttempt $record): string
    {
        if ($record->status === 'in_progress' && $record->is_locked) {
            return 'locked';
        }

        return (string) $record->status;
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_number')
                    ->label('No')
                    ->rowIndex()
                    ->width('60px'),

                TextColumn::make('student.nisn')
                    ->label('NISN')
                    ->searchable(),

                TextColumn::make('student.name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('student.classRoom.name')
                    ->label('Kelas')
                    ->sortable(),

                TextColumn::make('exam.title')
                    ->label('Ujian')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('started_at')
                    ->label('Mulai')
                    ->dateTime('d M Y H:i'),

                TextColumn::make('submitted_at')
                    ->label('Selesai')
                    ->dateTime('d M Y H:i'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn(ExamAttempt $record): string => self::statusKey($record))
                    ->formatStateUsing(fn(string $state): string => self::STATUS_LABELS[$state] ?? $state)
                    ->color(fn(string $state): string => self::STATUS_COLORS[$state] ?? 'gray'),

                TextColumn::make('score')
                    ->label('Nilai')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUS_LABELS)
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'locked' => $query
                                ->where('status', 'in_progress')
                                ->where('is_locked', true),
                            'in_progress' => $query
                                ->where('status', 'in_progress')
                                ->where('is_locked', false),
                            'submitted', 'expired' => $query->where('status', $data['value']),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label('Lihat Jawaban'),
                Action::make('unlockExam')
                    ->label('Buka Kunci')
                    ->icon('heroicon-o-lock-open')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Buka Kunci Ujian')
                    ->modalDescription('Siswa akan bisa melanjutkan ujian setelah kunci dibuka.')
                    ->visible(fn(ExamAttempt $record): bool => $record->is_locked && $record->status === 'in_progress')
                    ->action(function (ExamAttempt $record): void {
                        $record->update([
                            'is_locked' => false,
                            'tab_leave_count' => 0,
                            'unlocked_at' => now(),
                            'lock_reason' => null,
                        ]);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
