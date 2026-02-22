<?php

namespace App\Actions;

use App\Models\Course;
use App\Models\CourseCompletion;
use App\Models\User;
use App\Mail\CourseCompletedMail;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class MarkCourseAsCompleted
{
    public function execute(User $user, Course $course): ?CourseCompletion
    {
        // Check if all lessons are completed
        $totalLessons = $course->lessons()->count();
        $completedLessons = $user->lessonProgress()
            ->whereHas('lesson', fn($q) => $q->where('course_id', $course->id))
            ->whereNotNull('completed_at')
            ->count();

        if ($totalLessons === 0 || $completedLessons !== $totalLessons) {
            return null;
        }

        // Check if already completed
        $existing = CourseCompletion::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        // Create completion record
        $completion = CourseCompletion::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'completed_at' => Carbon::now(),
        ]);

        // Send email asynchronously
        Mail::queue(new CourseCompletedMail($user, $course));

        return $completion;
    }
}
