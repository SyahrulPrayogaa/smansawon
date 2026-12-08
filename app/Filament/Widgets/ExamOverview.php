<?php

namespace App\Filament\Widgets;

use App\Models\ClassRoom;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Student;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ExamOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Ringkasan Sistem Ujian';

    protected function getStats(): array
    {
        return [
            Stat::make('Jumlah Kelas', ClassRoom::query()->count())
                ->description('Total kelas terdaftar')
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('primary'),

            Stat::make('Jumlah Siswa', Student::query()->count())
                ->description('Total siswa terdaftar')
                ->descriptionIcon('heroicon-m-users')
                ->color('secondary'),

            Stat::make('Ujian Aktif', Exam::query()->where('is_active', true)->count())
                ->description('Ujian yang sedang aktif')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('info'),

            // Sedang mengerjakan = in_progress dan TIDAK terkunci
            // (sama dengan definisi di tabel Progres Ujian dan status di Hasil Ujian).
            Stat::make(
                'Sedang Ujian',
                ExamAttempt::query()
                    ->where('status', 'in_progress')
                    ->where('is_locked', false)
                    ->count()
            )
                ->description('Siswa yang sedang mengerjakan')
                ->descriptionIcon('heroicon-m-pencil-square')
                ->color('warning'),

            // Terkunci = in_progress dan is_locked
            Stat::make(
                'Siswa Terkunci',
                ExamAttempt::query()
                    ->where('status', 'in_progress')
                    ->where('is_locked', true)
                    ->count()
            )
                ->description('Perlu dibuka kuncinya oleh pengawas')
                ->descriptionIcon('heroicon-m-lock-closed')
                ->color('danger'),

            Stat::make('Selesai Ujian', ExamAttempt::query()->whereIn('status', ['submitted', 'expired'])->count())
                ->description('Sudah dikumpulkan atau waktu habis')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),
        ];
    }
}
