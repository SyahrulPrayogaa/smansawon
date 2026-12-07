<?php

namespace App\Filament\Widgets;

use App\Models\ClassRoom;
use App\Models\Exam;
use App\Models\ExamClassToken;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ExamProgressTable extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Progres Ujian per Kelas')
            ->description('Jumlah siswa yang belum mulai, sedang ujian, dan selesai. Diperbarui otomatis.')
            ->query($this->getQuery())
            ->columns([
                TextColumn::make('exam_title')
                    ->label('Ujian')
                    ->wrap()
                    ->searchable(
                        query: fn(Builder $query, string $search): Builder => $query
                            ->where('exams.title', 'like', "%{$search}%")
                    ),

                TextColumn::make('class_name')
                    ->label('Kelas')
                    ->badge()
                    ->color('gray')
                    ->searchable(
                        query: fn(Builder $query, string $search): Builder => $query
                            ->where('class_rooms.name', 'like', "%{$search}%")
                    ),

                TextColumn::make('total_students')
                    ->label('Total Siswa')
                    ->alignCenter(),

                TextColumn::make('not_started')
                    ->label('Belum Mulai')
                    ->state(fn($record): int => max(
                        0,
                        (int) $record->total_students
                            - (int) $record->in_progress_count
                            - (int) $record->locked_count
                            - (int) $record->finished_count
                    ))
                    ->badge()
                    ->color('gray')
                    ->alignCenter(),

                TextColumn::make('in_progress_count')
                    ->label('Sedang Ujian')
                    ->badge()
                    ->color(fn($state): string => (int) $state > 0 ? 'warning' : 'gray')
                    ->alignCenter(),

                TextColumn::make('locked_count')
                    ->label('Terkunci')
                    ->badge()
                    ->color(fn($state): string => (int) $state > 0 ? 'danger' : 'gray')
                    ->alignCenter(),

                TextColumn::make('finished_count')
                    ->label('Selesai')
                    ->badge()
                    ->color(fn($state): string => (int) $state > 0 ? 'success' : 'gray')
                    ->alignCenter(),
            ])
            ->groups([
                Group::make('subject_name')
                    ->label('Mata Pelajaran')
                    ->collapsible(),
            ])
            ->defaultGroup('subject_name')
            ->filters([
                Filter::make('active_only')
                    ->label('Hanya ujian aktif')
                    ->toggle()
                    ->default()
                    ->query(fn(Builder $query): Builder => $query->where('exams.is_active', true)),

                SelectFilter::make('school_subject_id')
                    ->label('Mata Pelajaran')
                    ->options(fn(): array => \App\Models\SchoolSubject::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->query(fn(Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn(Builder $q, $value): Builder => $q->where('exams.school_subject_id', $value)
                    )),

                SelectFilter::make('exam_id')
                    ->label('Ujian')
                    ->options(fn(): array => Exam::query()
                        ->orderBy('title')
                        ->pluck('title', 'id')
                        ->all()),

                SelectFilter::make('class_room_id')
                    ->label('Kelas')
                    ->options(fn(): array => ClassRoom::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all()),
            ])
            ->paginated(false)
            ->poll('10s')
            ->emptyStateHeading('Belum ada data ujian')
            ->emptyStateDescription('Data muncul setelah token ujian dibuat untuk suatu kelas.');
    }

    /**
     * Satu baris = satu pasangan ujian + kelas (dari tabel token ujian).
     * Jumlah siswa dihitung lewat subquery supaya tidak perlu relasi tambahan.
     */
    private function getQuery(): Builder
    {
        return ExamClassToken::query()
            ->join('exams', 'exams.id', '=', 'exam_class_tokens.exam_id')
            ->join('class_rooms', 'class_rooms.id', '=', 'exam_class_tokens.class_room_id')
            ->leftJoin('school_subjects', 'school_subjects.id', '=', 'exams.school_subject_id')
            ->select('exam_class_tokens.*')
            ->selectRaw('exams.title as exam_title')
            ->selectRaw('class_rooms.name as class_name')
            ->selectRaw("COALESCE(school_subjects.name, 'Tanpa Mata Pelajaran') as subject_name")
            // Total siswa aktif di kelas tersebut
            ->selectRaw('(
                select count(*) from students
                where students.class_room_id = exam_class_tokens.class_room_id
                  and students.is_active = 1
            ) as total_students')
            // Sedang mengerjakan (belum terkunci)
            ->selectRaw("(
                select count(*) from exam_attempts ea
                join students st on st.id = ea.student_id
                where ea.exam_id = exam_class_tokens.exam_id
                  and st.class_room_id = exam_class_tokens.class_room_id
                  and ea.status = 'in_progress'
                  and ea.is_locked = 0
            ) as in_progress_count")
            // Sedang mengerjakan tetapi terkunci karena pelanggaran
            ->selectRaw("(
                select count(*) from exam_attempts ea
                join students st on st.id = ea.student_id
                where ea.exam_id = exam_class_tokens.exam_id
                  and st.class_room_id = exam_class_tokens.class_room_id
                  and ea.status = 'in_progress'
                  and ea.is_locked = 1
            ) as locked_count")
            // Selesai = sudah dikumpulkan atau waktu habis
            ->selectRaw("(
                select count(*) from exam_attempts ea
                join students st on st.id = ea.student_id
                where ea.exam_id = exam_class_tokens.exam_id
                  and st.class_room_id = exam_class_tokens.class_room_id
                  and ea.status in ('submitted', 'expired')
            ) as finished_count")
            ->orderBy('subject_name')
            ->orderBy('exam_title')
            ->orderBy('class_name');
    }
}
