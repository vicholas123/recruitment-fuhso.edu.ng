<?php

namespace App\Console\Commands;

use App\Services\CbtService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cbt:send-reminders')]
#[Description('Email CBT reminders to invited candidates who have not started: the day before the test opens and before the last full-time start')]
class SendCbtReminders extends Command
{
    public function handle(CbtService $cbt): int
    {
        $count = $cbt->sendReminders();

        $this->info("{$count} reminder(s) queued.");

        return self::SUCCESS;
    }
}
