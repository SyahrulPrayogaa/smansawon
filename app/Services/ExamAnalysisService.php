<?php

namespace App\Services;

use App\Models\ClassRoom;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Menyusun data analisis hasil ujian untuk satu ujian dan satu kelas.
 * Dipakai oleh halaman Filament (tampilan layar) dan halaman cetak,
 * supaya angka di keduanya selalu sama.
 */
class ExamAnalysisService
{
    public function build(int $examId, int $classRoomId): array
    {
        // Pastikan attempt yang waktunya habis sudah ditandai expired
        // (hanya jika service ExamAttemptFinalizer sudah dibuat).
        if (class_exists(ExamAttemptFinalizer::class)) {
            app(ExamAttemptFinalizer::class)->expireOverdueThrottled();
        }

        $exam = Exam::query()->with('schoolSubject')->findOrFail($examId);
        $classRoom = ClassRoom::query()->findOrFail($classRoomId);

        $questions = Question::query()
            ->with('options')
            ->where('exam_id', $examId)
            ->where('is_active', true)
            ->orderBy('order_number')
            ->orderBy('id')
            ->get();

        // Hanya attempt yang sudah selesai (dikumpulkan atau waktu habis).
        $attempts = ExamAttempt::query()
            ->with(['student', 'answers.options'])
            ->where('exam_id', $examId)
            ->whereIn('status', ['submitted', 'expired'])
            ->whereHas('student', fn($q) => $q->where('class_room_id', $classRoomId))
            ->get()
            ->sortBy(fn(ExamAttempt $a) => mb_strtolower($a->student->name))
            ->values();

        $participants = $attempts->count();

        $answersByAttempt = [];
        foreach ($attempts as $attempt) {
            $answersByAttempt[$attempt->id] = $attempt->answers->keyBy('question_id');
        }

        $questionRows = [];
        $marks = []; // [attempt_id][question_id] = correct|wrong|empty

        foreach ($questions as $index => $question) {
            $isStatement = $question->question_type === 'statement_true_false';

            $options = $question->options->sortBy('option_label')->values();

            if ($isStatement) {
                $options = $options
                    ->filter(fn($o) => filled(trim(strip_tags($o->option_text ?? ''))) || filled($o->image_path))
                    ->values();
            }

            $correctStudents = [];
            $wrongStudents = [];
            $emptyStudents = [];
            $answered = 0;

            // Statistik per opsi / per pernyataan
            $optionStats = [];
            foreach ($options as $option) {
                $optionStats[$option->id] = [
                    'chosen' => 0,      // soal biasa: berapa siswa memilih opsi ini
                    'true_count' => 0,  // pernyataan: dijawab Benar
                    'false_count' => 0, // pernyataan: dijawab Salah
                    'matched' => 0,     // pernyataan: jawaban siswa sesuai kunci
                ];
            }

            foreach ($attempts as $attempt) {
                $info = [
                    'name' => $attempt->student->name,
                    'nisn' => $attempt->student->nisn,
                ];

                $answer = $answersByAttempt[$attempt->id]->get($question->id);

                if (! $answer) {
                    $emptyStudents[] = $info;
                    $marks[$attempt->id][$question->id] = 'empty';

                    continue;
                }

                $answered++;

                if ($answer->is_correct) {
                    $correctStudents[] = $info;
                    $marks[$attempt->id][$question->id] = 'correct';
                } else {
                    $wrongStudents[] = $info;
                    $marks[$attempt->id][$question->id] = 'wrong';
                }

                $chosenIds = $answer->options->pluck('id')->all();

                foreach ($options as $option) {
                    $isChosen = in_array($option->id, $chosenIds);

                    if ($isStatement) {
                        if ($isChosen) {
                            $optionStats[$option->id]['true_count']++;
                        } else {
                            $optionStats[$option->id]['false_count']++;
                        }

                        if ($isChosen === (bool) $option->is_correct) {
                            $optionStats[$option->id]['matched']++;
                        }
                    } elseif ($isChosen) {
                        $optionStats[$option->id]['chosen']++;
                    }
                }
            }

            $correctCount = count($correctStudents);
            $percentCorrect = $participants > 0 ? round($correctCount / $participants * 100, 1) : null;

            $optionRows = $options->map(function ($option) use ($optionStats, $participants, $answered, $isStatement) {
                $stat = $optionStats[$option->id];

                return [
                    'label' => $option->option_label,
                    'text' => $this->plain($option->option_text, 90),
                    'has_image' => filled($option->image_path),
                    'is_correct' => (bool) $option->is_correct,
                    'chosen' => $stat['chosen'],
                    'chosen_percent' => $participants > 0 ? round($stat['chosen'] / $participants * 100, 1) : 0,
                    'true_count' => $stat['true_count'],
                    'false_count' => $stat['false_count'],
                    'matched' => $stat['matched'],
                    'matched_percent' => $answered > 0 ? round($stat['matched'] / $answered * 100, 1) : 0,
                    'is_statement' => $isStatement,
                ];
            })->all();

            $questionRows[] = [
                'id' => $question->id,
                'number' => $index + 1,
                'is_statement' => $isStatement,
                'text' => $this->plain($question->question_text, 220),
                'has_image' => filled($question->image_path),
                'answered' => $answered,
                'correct_count' => $correctCount,
                'wrong_count' => count($wrongStudents),
                'empty_count' => count($emptyStudents),
                'percent_correct' => $percentCorrect,
                'options' => $optionRows,
                'correct_students' => $correctStudents,
                'wrong_students' => $wrongStudents,
                'empty_students' => $emptyStudents,
            ];
        }

        // Matriks per siswa
        $studentRows = [];

        foreach ($attempts as $attempt) {
            $studentMarks = [];
            $correct = 0;
            $wrong = 0;
            $empty = 0;

            foreach ($questions as $question) {
                $mark = $marks[$attempt->id][$question->id] ?? 'empty';
                $studentMarks[] = $mark;

                match ($mark) {
                    'correct' => $correct++,
                    'wrong' => $wrong++,
                    default => $empty++,
                };
            }

            $studentRows[] = [
                'name' => $attempt->student->name,
                'nisn' => $attempt->student->nisn,
                'score' => is_null($attempt->score) ? null : (float) $attempt->score,
                'correct' => $correct,
                'wrong' => $wrong,
                'empty' => $empty,
                'marks' => $studentMarks,
            ];
        }

        $scores = $attempts->pluck('score')->filter(fn($s) => ! is_null($s))->map(fn($s) => (float) $s);

        return [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'subject' => $exam->schoolSubject?->name ?? '-',
                'date' => $this->examDate($attempts, $exam),
            ],
            'class_room' => [
                'id' => $classRoom->id,
                'name' => $classRoom->name,
            ],
            'summary' => [
                'participants' => $participants,
                'total_questions' => $questions->count(),
                'average' => $scores->isNotEmpty() ? round($scores->avg(), 2) : null,
                'highest' => $scores->isNotEmpty() ? $scores->max() : null,
                'lowest' => $scores->isNotEmpty() ? $scores->min() : null,
            ],
            'questions' => $questionRows,
            'students' => $studentRows,
        ];
    }

    /**
     * Tanggal ujian (tanpa jam), diambil dari waktu mulai siswa di kelas ini.
     * Jika berlangsung lebih dari satu hari, tampil sebagai rentang tanggal.
     * Jika belum ada siswa yang mulai, memakai jadwal mulai ujian.
     */
    private function examDate(Collection $attempts, Exam $exam): string
    {
        $dates = $attempts
            ->pluck('started_at')
            ->filter()
            ->sortBy(fn($date) => $date->getTimestamp())
            ->values();

        if ($dates->isEmpty()) {
            return $exam->starts_at?->translatedFormat('d F Y') ?? '-';
        }

        $first = $dates->first()->translatedFormat('d F Y');
        $last = $dates->last()->translatedFormat('d F Y');

        return $first === $last ? $first : $first . ' – ' . $last;
    }

    /**
     * Ubah HTML (RichEditor) menjadi teks biasa yang ringkas.
     * Notasi LaTeX \( ... \) dibiarkan agar bisa dirender MathJax.
     */
    private function plain(?string $html, int $limit): string
    {
        $text = preg_replace('/<\/(p|div|li)>|<br\s*\/?>/i', ' ', (string) $html);
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return Str::limit($text, $limit);
    }
}
