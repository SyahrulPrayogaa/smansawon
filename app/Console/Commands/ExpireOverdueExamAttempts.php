<?php

namespace App\Console\Commands;

use App\Services\ExamAttemptFinalizer;
use Illuminate\Console\Command;

class ExpireOverdueExamAttempts extends Command
{
    protected $signature = 'exams:expire-attempts';

    protected $description = 'Tandai attempt ujian yang waktunya sudah habis sebagai expired dan hitung nilainya.';

    public function handle(ExamAttemptFinalizer $finalizer): int
    {
        $expired = $finalizer->expireOverdue();

        $this->info("{$expired} attempt ujian ditandai expired.");

        return self::SUCCESS;
    }
}
