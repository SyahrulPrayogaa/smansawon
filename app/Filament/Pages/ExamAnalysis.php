<?php

namespace App\Filament\Pages;

use App\Models\ClassRoom;
use App\Models\Exam;
use App\Models\SchoolSubject;
use App\Services\ExamAnalysisService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use UnitEnum;

class ExamAnalysis extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationLabel = 'Analisis Hasil Ujian';

    protected static ?string $title = 'Analisis Hasil Ujian';

    protected static string|UnitEnum|null $navigationGroup = 'Manajemen Ujian';

    protected static ?int $navigationSort = 8;

    protected string $view = 'admin.filament.pages.exam-analysis.view-exam-analysis';

    public ?int $class_room_id = null;

    public ?int $school_subject_id = null;

    public ?int $exam_id = null;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('class_room_id')
                    ->label('Kelas')
                    ->options(
                        ClassRoom::query()
                            ->orderBy('name')
                            ->pluck('name', 'id')
                    )
                    ->searchable()
                    ->preload()
                    ->live(),

                Select::make('school_subject_id')
                    ->label('Mata Pelajaran')
                    ->options(
                        SchoolSubject::query()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                    )
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(function (): void {
                        $this->exam_id = null;
                    }),

                Select::make('exam_id')
                    ->label('Paket Ujian')
                    ->options(function (): array {
                        if (! $this->school_subject_id) {
                            return [];
                        }

                        return Exam::query()
                            ->where('school_subject_id', $this->school_subject_id)
                            ->orderBy('title')
                            ->pluck('title', 'id')
                            ->toArray();
                    })
                    ->searchable()
                    ->preload()
                    ->live()
                    ->disabled(fn(): bool => ! filled($this->school_subject_id)),
            ])
            ->columns(3);
    }

    /**
     * Data analisis untuk ditampilkan di layar. Null jika filter belum lengkap.
     */
    public function getAnalysis(): ?array
    {
        if (! $this->class_room_id || ! $this->school_subject_id || ! $this->exam_id) {
            return null;
        }

        return app(ExamAnalysisService::class)->build($this->exam_id, $this->class_room_id);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printAnalysis')
                ->label('Cetak Analisis')
                ->icon('heroicon-o-printer')
                ->color('warning')
                ->url(fn(): string => route('admin.exam-analysis.print', [
                    'class_room_id' => $this->class_room_id,
                    'exam_id' => $this->exam_id,
                ]))
                ->openUrlInNewTab()
                ->disabled(fn(): bool => ! $this->class_room_id || ! $this->school_subject_id || ! $this->exam_id),
        ];
    }
}
