<?php

namespace App\Console\Commands;

use App\Models\AttemptRecording;
use App\Models\AttemptSnapshot;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('cbt:purge-snapshots')]
#[Description('Delete CBT proctoring photos and audio clips older than the retention period')]
class PurgeProctoringSnapshots extends Command
{
    public function handle(): int
    {
        $cutoff = now()->subDays((int) config('recruitment.proctoring.snapshot_retention_days'));
        $deleted = 0;

        AttemptSnapshot::where('taken_at', '<', $cutoff)->chunkById(200, function ($snapshots) use (&$deleted) {
            Storage::delete($snapshots->pluck('path')->all());
            AttemptSnapshot::whereKey($snapshots->modelKeys())->delete();
            $deleted += $snapshots->count();
        });

        $deletedClips = 0;

        AttemptRecording::where('recorded_at', '<', $cutoff)->chunkById(200, function ($recordings) use (&$deletedClips) {
            Storage::delete($recordings->pluck('path')->all());
            AttemptRecording::whereKey($recordings->modelKeys())->delete();
            $deletedClips += $recordings->count();
        });

        $this->info("{$deleted} proctoring photo(s) and {$deletedClips} audio clip(s) older than {$cutoff->toDateString()} deleted.");

        return self::SUCCESS;
    }
}
