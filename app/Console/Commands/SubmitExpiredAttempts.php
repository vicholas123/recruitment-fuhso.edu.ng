<?php

namespace App\Console\Commands;

use App\Services\CbtService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cbt:submit-expired')]
#[Description('Mark CBT attempts whose time ran out without being submitted')]
class SubmitExpiredAttempts extends Command
{
    public function handle(CbtService $cbt): int
    {
        $count = $cbt->submitExpired();

        $this->info("{$count} expired attempt(s) submitted.");

        return self::SUCCESS;
    }
}
