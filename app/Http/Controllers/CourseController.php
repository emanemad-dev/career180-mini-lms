<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Actions\EnrollUserInCourse;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index()
    {
        $courses = Course::where('published', true)
            ->with('level')
            ->get();

        return view('courses.index', compact('courses'));
    }

    public function show(Course $course)
    {
        if (!$course->published && (!auth()->check() || !auth()->user()->isAdmin())) {
            abort(404);
        }

        $course->load(['level', 'lessons' => fn($q) => $q->orderBy('order')]);

        $isEnrolled = auth()->check() && 
                      auth()->user()->enrollments()
                          ->where('course_id', $course->id)
                          ->exists();

        $progress = null;
        if ($isEnrolled && auth()->check()) {
            $user = auth()->user();
            $totalLessons = $course->lessons()->count();
            
            // Get completed lessons for this course
            $completedLessons = \App\Models\LessonProgress::whereIn('lesson_id', $course->lessons()->pluck('id'))
                ->where('user_id', $user->id)
                ->whereNotNull('completed_at')
                ->count();

            $progress = $totalLessons > 0 ? round(($completedLessons / $totalLessons) * 100) : 0;
            
            \Log::info("Course progress: user={$user->id}, course={$course->id}, total={$totalLessons}, completed={$completedLessons}, progress={$progress}%");
        }

        return view('courses.show', compact('course', 'isEnrolled', 'progress'));
    }

    public function enroll(Course $course, Request $request)
    {
        auth()->check() || abort(401);

        try {
            app(EnrollUserInCourse::class)->execute(auth()->user(), $course);
            return back()->with('success', 'Successfully enrolled in course!');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
