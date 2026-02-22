<?php

namespace App\Actions;

use App\Models\LessonProgress;
use App\Models\Lesson;
use App\Models\User;
use Carbon\Carbon;

class CompleteLesson
{
    public function execute(User $user, Lesson $lesson, int $watchSeconds = 0): LessonProgress
    {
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

        $progress->update([
            'completed_at' => Carbon::now(),
            'watch_seconds' => max($progress->watch_seconds, $watchSeconds),
        ]);

        return $progress;
    }
}
