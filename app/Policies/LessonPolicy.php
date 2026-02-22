<?php

namespace App\Policies;

use App\Models\Lesson;
use App\Models\User;

class LessonPolicy
{
    public function complete(User $user, Lesson $lesson): bool
    {
        // User can complete lesson if:
        // 1. Lesson is free preview, OR
        // 2. User is enrolled in the course
        return $lesson->is_free_preview || 
               $user->enrollments()
                   ->where('course_id', $lesson->course_id)
                   ->exists();
    }

    public function view(User $user, Lesson $lesson): bool
    {
        return $this->complete($user, $lesson);
    }
}
