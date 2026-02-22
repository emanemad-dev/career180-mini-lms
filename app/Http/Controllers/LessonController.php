<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Lesson;
use App\Actions\StartLesson;
use App\Actions\CompleteLesson;
use App\Actions\MarkCourseAsCompleted;
use Illuminate\Http\Request;

class LessonController extends Controller
{
    public function show(Course $course, Lesson $lesson)
    {
        // Check if lesson belongs to course
        if ($lesson->course_id !== $course->id) {
            abort(404);
        }

        // Check access: enrolled or free preview
        $canAccess = $lesson->is_free_preview || 
                     (auth()->check() && auth()->user()->enrollments()
                        ->where('course_id', $course->id)
                        ->exists());

        if (!$canAccess) {
            return redirect()->route('courses.show', $course)->with('error', 'You need to enroll to view this lesson.');
        }

        // Get ordered lessons
        $lessons = $course->lessons()->orderBy('order')->get();
        $currentIndex = $lessons->search(fn($l) => $l->id === $lesson->id);
        
        $previousLesson = $currentIndex > 0 ? $lessons[$currentIndex - 1] : null;
        $nextLesson = $currentIndex < $lessons->count() - 1 ? $lessons[$currentIndex + 1] : null;

        // Start lesson progress tracking
        if (auth()->check()) {
            app(StartLesson::class)->execute(auth()->user(), $lesson);
        }

        return view('lessons.show', compact('course', 'lesson', 'previousLesson', 'nextLesson', 'lessons'));
    }

    public function complete(Course $course, Lesson $lesson, Request $request)
    {
        \Log::info("Complete endpoint called: user={$this->getUserId()}, lesson={$lesson->id}, course={$course->id}");
        
        if (!auth()->check()) {
            \Log::error("User not authenticated");
            return response()->json(['error' => 'Not authenticated'], 401);
        }

        // Check authorization
        $user = auth()->user();
        $canComplete = $lesson->is_free_preview || 
                       $user->enrollments()->where('course_id', $course->id)->exists();

        if (!$canComplete) {
            \Log::error("User {$user->id} cannot complete lesson {$lesson->id}");
            return response()->json(['error' => 'Not authorized'], 403);
        }

        $watchSeconds = (int) $request->input('watch_seconds', 0);
        \Log::info("Completing lesson: watch_seconds={$watchSeconds}");

        try {
            $progress = app(CompleteLesson::class)->execute($user, $lesson, $watchSeconds);
            \Log::info("Lesson completed: id={$progress->id}, completed_at={$progress->completed_at}");

            // Check if course is completed
            $completion = app(MarkCourseAsCompleted::class)->execute($user, $course);
            \Log::info("Course completion check: completion=" . ($completion ? 'yes' : 'no'));

            return response()->json([
                'message' => 'Lesson marked as completed',
                'course_completed' => $completion !== null,
            ]);
        } catch (\Exception $e) {
            \Log::error("Error completing lesson: " . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function getUserId()
    {
        return auth()->check() ? auth()->user()->id : null;
    }
}
