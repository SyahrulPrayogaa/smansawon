<?php

namespace App\Filament\Resources\Exams\RelationManagers;

use App\Filament\Resources\Exams\ExamResource;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

use App\Filament\Imports\QuestionImporter;
use Filament\Actions\ImportAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;

use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;


class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';

    protected static ?string $relatedResource = ExamResource::class;

    protected static ?string $title = 'Daftar Soal';

    protected static ?string $modelLabel = 'Soal';

    protected static ?string $pluralModelLabel = 'Daftar Soal';

    /**
     * Label opsi yang tersedia (urutan A, B, C, ...).
     */
    private const OPTION_LABELS = ['A', 'B', 'C', 'D', 'E'];

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                RichEditor::make('question_text')
                    ->label('Teks Soal')
                    ->required()
                    ->helperText('Untuk notasi matematika, gunakan LaTeX. Contoh: \\(x^2 + 2x + 1\\)')
                    ->formatStateUsing(function ($state) {
                        if (blank($state)) {
                            return null;
                        }
                        // Kalau data lama belum HTML, ubah newline menjadi paragraf HTML
                        if ($state === strip_tags($state)) {
                            return '<p>' . nl2br(e($state)) . '</p>';
                        }

                        return $state;
                    })
                    ->dehydrateStateUsing(function ($state) {
                        return $state;
                    })
                    ->columnSpanFull(),

                FileUpload::make('image_path')
                    ->label('Gambar Soal')
                    ->image()
                    ->disk('public')
                    ->directory('exam-questions')
                    ->visibility('public')
                    ->imagePreviewHeight('200')
                    ->maxSize(2048)
                    ->downloadable()
                    ->openable()
                    ->previewable(true)
                    ->helperText('Opsional. Gunakan jika soal membutuhkan gambar, grafik, tabel, atau ilustrasi.')
                    ->columnSpanFull(),

                Select::make('question_type')
                    ->label('Jenis Soal')
                    ->options([
                        'multiple_choice'      => 'Pilihan Ganda',
                        'multiple_select'      => 'Pilihan Ganda Kompleks',
                        'true_false'           => 'Benar / Salah',
                        'statement_true_false' => 'Pernyataan Benar / Salah',
                    ])
                    ->default('multiple_choice')
                    ->required()
                    ->live()
                    ->afterStateUpdated(function ($set, $state): void {
                        $set('options', self::defaultOptions($state ?? 'multiple_choice'));
                    }),

                Hidden::make('order_number')
                    ->default(function () {
                        return ((int) $this->getOwnerRecord()
                            ->questions()
                            ->max('order_number')) + 1;
                    })
                    ->dehydrated(true),

                Hidden::make('score')
                    ->default(1),

                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),

                Repeater::make('options')
                    ->label('Pilihan Jawaban')
                    ->relationship()
                    // Opsi kosong dikirim sebagai NULL oleh Filament, sedangkan kolom option_text NOT NULL.
                    ->mutateRelationshipDataBeforeCreateUsing(function (array $data, $record = null): array {
                        $data['option_text'] = $data['option_text'] ?? '';

                        // Opsi yang baru ditambahkan belum punya label -> beri label kosong berikutnya.
                        if (blank($data['option_label'] ?? null)) {
                            $data['option_label'] = self::nextOptionLabel($record);
                        }

                        return $data;
                    })
                    ->mutateRelationshipDataBeforeSaveUsing(function (array $data): array {
                        $data['option_text'] = $data['option_text'] ?? '';

                        return $data;
                    })
                    ->schema([
                        TextInput::make('option_label')
                            ->label('Label')
                            ->placeholder('Otomatis')
                            ->disabled()
                            ->dehydrated(true)
                            ->maxLength(5),

                        Textarea::make('option_text')
                            ->label(fn(Get $get): string => $get('../../question_type') === 'statement_true_false'
                                ? 'Pernyataan'
                                : 'Isi Pilihan')
                            ->rows(2)
                            ->columnSpanFull(),

                        FileUpload::make('image_path')
                            ->label('Gambar Pilihan')
                            ->image()
                            ->disk('public')
                            ->directory('exam-option-images')
                            ->visibility('public')
                            ->imagePreviewHeight('160')
                            ->maxSize(2048)
                            ->downloadable()
                            ->openable()
                            ->previewable(true)
                            ->helperText('Opsional. Gunakan jika opsi jawaban membutuhkan gambar, grafik, rumus, atau ilustrasi.')
                            ->columnSpanFull(),

                        Toggle::make('is_correct')
                            ->label(fn(Get $get): string => $get('../../question_type') === 'statement_true_false'
                                ? 'Pernyataan ini Benar'
                                : 'Jawaban Benar')
                            ->helperText(fn(Get $get): ?string => $get('../../question_type') === 'statement_true_false'
                                ? 'Aktif = pernyataan BENAR, nonaktif = pernyataan SALAH.'
                                : null),
                    ])
                    ->columns(2)
                    ->default(self::defaultOptions('multiple_choice'))
                    ->minItems(2)
                    ->maxItems(count(self::OPTION_LABELS))
                    // Jenis Benar/Salah biasa tetap 2 opsi tetap. Jenis lain boleh tambah/hapus.
                    ->addable(fn(Get $get): bool => $get('question_type') !== 'true_false')
                    ->deletable(fn(Get $get): bool => $get('question_type') !== 'true_false')
                    ->addActionLabel(fn(Get $get): string => $get('question_type') === 'statement_true_false'
                        ? 'Tambah Pernyataan'
                        : 'Tambah Pilihan')
                    ->reorderable(false)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('question_text')
            ->columns([
                TextColumn::make('order_number')
                    ->label('No')
                    ->sortable()
                    ->width('60px'),

                TextColumn::make('question_text')
                    ->label('Soal')
                    ->html()
                    ->limit(60)
                    ->formatStateUsing(fn(?string $state): string => str(strip_tags($state ?? ''))->limit(90))
                    ->tooltip(fn($record): string => str(strip_tags($record->question_text ?? ''))->limit(250))
                    ->wrap()
                    ->searchable(),

                TextColumn::make('question_type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn(?string $state): string => match ($state) {
                        'multiple_choice'      => 'Pilihan Ganda',
                        'multiple_select'      => 'PG Kompleks',
                        'true_false'           => 'Benar / Salah',
                        'statement_true_false' => 'Pernyataan B/S',
                        default                => $state ?? '-',
                    })
                    ->toggleable(),

                IconColumn::make('image_path')
                    ->label('Gambar')
                    ->boolean()
                    ->getStateUsing(fn($record) => filled($record->image_path)),

                // Hanya hitung opsi yang terisi (teks atau gambar), opsi kosong diabaikan.
                TextColumn::make('options_count')
                    ->label('Opsi')
                    ->counts([
                        'options' => fn(Builder $query) => $query->where(function (Builder $q) {
                            $q->where(function (Builder $q) {
                                $q->whereNotNull('option_text')->where('option_text', '!=', '');
                            })->orWhere(function (Builder $q) {
                                $q->whereNotNull('image_path')->where('image_path', '!=', '');
                            });
                        }),
                    ]),

                TextColumn::make('score')
                    ->label('Skor')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Soal')
                    ->after(fn(Model $record) => self::normalizeOptions($record)),
                ImportAction::make('importQuestions')
                    ->label('Import Soal')
                    ->importer(QuestionImporter::class)
                    ->options([
                        'exam_id' => $this->getOwnerRecord()->id,
                    ])
                    ->csvDelimiter(',')
                    ->chunkSize(50),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Edit')
                    ->after(fn(Model $record) => self::normalizeOptions($record)),
                DeleteAction::make()
                    ->label('Hapus'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Hapus Terpilih'),
                ]),
            ]);
    }

    /**
     * Rapikan opsi setelah soal disimpan:
     * 1. Hapus opsi yang kosong (tanpa teks dan tanpa gambar).
     * 2. Susun ulang label menjadi A, B, C, ... berurutan sesuai urutan opsi.
     *
     * Dengan begitu setelah opsi dihapus/ditambah, labelnya tidak bolong (misal A, C, D).
     */
    private static function normalizeOptions(Model $question): void
    {
        $question->options()
            ->where(function ($q) {
                $q->where(function ($q) {
                    $q->whereNull('option_text')->orWhere('option_text', '');
                })->where(function ($q) {
                    $q->whereNull('image_path')->orWhere('image_path', '');
                });
            })
            ->delete();

        $question->options()
            ->orderBy('id')
            ->get()
            ->each(function ($option, int $index) {
                $label = self::OPTION_LABELS[$index] ?? null;

                if ($label !== null && $option->option_label !== $label) {
                    $option->update(['option_label' => $label]);
                }
            });
    }

    /**
     * Label pertama (A, B, C, ...) yang belum dipakai oleh soal ini.
     */
    private static function nextOptionLabel(mixed $question): string
    {
        $used = $question instanceof Model
            ? $question->options()->pluck('option_label')->all()
            : [];

        foreach (self::OPTION_LABELS as $label) {
            if (! in_array($label, $used, true)) {
                return $label;
            }
        }

        return self::OPTION_LABELS[count(self::OPTION_LABELS) - 1];
    }

    private static function defaultOptions(string $questionType = 'multiple_choice'): array
    {
        if ($questionType === 'true_false') {
            return [
                [
                    'option_label' => 'A',
                    'option_text' => 'Benar',
                    'is_correct' => false,
                ],
                [
                    'option_label' => 'B',
                    'option_text' => 'Salah',
                    'is_correct' => false,
                ],
            ];
        }

        // Pilihan ganda, pilihan ganda kompleks, dan pernyataan benar/salah
        // sama-sama dimulai dengan opsi A-E. Opsi yang tidak dipakai bisa dihapus.
        return collect(self::OPTION_LABELS)
            ->map(fn($label) => [
                'option_label' => $label,
                'option_text'  => '',
                'is_correct'   => false,
            ])
            ->all();
    }
}
