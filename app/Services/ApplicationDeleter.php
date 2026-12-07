<?php

namespace App\Services;

use App\Models\Application;
use App\Models\AttemptRecording;
use App\Models\AttemptSnapshot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ApplicationDeleter
{
    public function delete(Application $application): void
    {
        $attemptIds = $application->attempts()->pluck('id');
        $files = array_merge(
            array_filter([$application->cv_path, $application->credentials_path, $application->photo_path]),
            AttemptSnapshot::whereIn('exam_attempt_id', $attemptIds)->pluck('path')->all(),
            AttemptRecording::whereIn('exam_attempt_id', $attemptIds)->pluck('path')->all(),
        );

        DB::transaction(fn () => $application->delete());

        Storage::delete($files);
    }
}
