<?php

namespace App\Actions;

use App\Models\LessonProgress;
use App\Models\Lesson;
use App\Models\User;
use Carbon\Carbon;

class StartLesson
{
    public function execute(User $user, Lesson $lesson): LessonProgress
    {
        // Find or create lesson progress
        $progress = LessonProgress::firstOrCreate(
            [
                'user_id' => $user->id,
                'lesson_id' => $lesson->id,
            ],
            [
                'started_at' => Carbon::now(),
                'watch_seconds' => 0,
            ]
        );

        // Update started_at if it was null
        if (!$progress->started_at) {
            $progress->update(['started_at' => Carbon::now()]);
        }

        return $progress;
    }
}
