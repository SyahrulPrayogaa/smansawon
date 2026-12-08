<?php

namespace App\Services;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Question;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;

class ExamAttemptFinalizer
{
    /**
     * Hitung nilai akhir (0-100) dari jawaban yang sudah tersimpan.
     * Logikanya sama dengan ExamController::calculateFinalScore().
     */
    public function calculateScore(ExamAttempt $attempt): float
    {
        $totalQuestions = Question::query()
            ->where('exam_id', $attempt->exam_id)
            ->where('is_active', true)
            ->count();

        if ($totalQuestions === 0) {
            return 0;
        }

        $correctAnswers = ExamAnswer::query()
            ->where('exam_attempt_id', $attempt->id)
            ->where('is_correct', true)
            ->count();

        return round(($correctAnswers / $totalQuestions) * 100, 2);
    }

    /**
     * Waktu batas pengerjaan = waktu mulai + durasi ujian.
     */
    public function deadline(ExamAttempt $attempt): ?CarbonInterface
    {
        if (! $attempt->started_at || ! $attempt->exam) {
            return null;
        }

        return $attempt->started_at
            ->copy()
            ->addMinutes((int) $attempt->exam->duration_minutes);
    }

    /**
     * Ubah attempt yang waktunya habis menjadi "expired".
     *
     * Update dibuat atomic (hanya jika status masih in_progress) supaya tidak
     * menimpa siswa yang kebetulan baru saja mengumpulkan ujian di detik yang sama.
     *
     * Return true jika attempt benar-benar diubah.
     */
    public function expire(ExamAttempt $attempt, ?CarbonInterface $submittedAt = null): bool
    {
        $score = $this->calculateScore($attempt);

        return ExamAttempt::query()
            ->whereKey($attempt->id)
            ->where('status', 'in_progress')
            ->update([
                'status' => 'expired',
                'submitted_at' => $submittedAt ?? now(),
                'score' => $score,
            ]) > 0;
    }

    /**
     * Periksa semua attempt in_progress dan ubah yang waktunya sudah habis
     * menjadi expired. Return jumlah attempt yang diubah.
     */
    public function expireOverdue(): int
    {
        $expired = 0;

        ExamAttempt::query()
            ->with('exam')
            ->where('status', 'in_progress')
            ->whereNotNull('started_at')
            ->chunkById(100, function ($attempts) use (&$expired) {
                foreach ($attempts as $attempt) {
                    $deadline = $this->deadline($attempt);

                    if (! $deadline || $deadline->isFuture()) {
                        continue;
                    }

                    // submitted_at diisi waktu batas pengerjaan, bukan waktu pemeriksaan.
                    if ($this->expire($attempt, $deadline)) {
                        $expired++;
                    }
                }
            });

        return $expired;
    }

    /**
     * Sama seperti expireOverdue(), tetapi dibatasi maksimal sekali tiap $seconds detik
     * (dipakai di halaman admin yang sering dimuat/di-poll).
     */
    public function expireOverdueThrottled(int $seconds = 30): int
    {
        if (! Cache::add('exam-attempts:expire-sweep', true, $seconds)) {
            return 0;
        }

        return $this->expireOverdue();
    }
}
