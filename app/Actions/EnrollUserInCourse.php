<?php

namespace App\Actions;

use App\Models\User;
use App\Models\Enrollment;
use App\Models\Course;
use Illuminate\Database\Eloquent\Model;

class EnrollUserInCourse
{
    public function execute(User $user, Course $course): Enrollment
    {
        // Check if user is already enrolled
        $existing = Enrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->exists();

        if ($existing) {
            return Enrollment::where('user_id', $user->id)
                ->where('course_id', $course->id)
                ->first();
        }

        // Only allow enrollment in published courses
        if (!$course->published) {
            throw new \Exception('Cannot enroll in unpublished courses.');
        }

        return Enrollment::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
        ]);
    }
}
