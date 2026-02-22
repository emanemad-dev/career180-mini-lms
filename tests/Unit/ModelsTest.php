<?php

use App\Models\User;
use App\Models\Course;
use App\Models\Level;
use App\Models\Lesson;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\CourseCompletion;

describe('Levels', function () {
    test('can create a level', function () {
        $level = Level::factory()->create(['name' => 'Beginner']);

        expect($level->name)->toBe('Beginner');
    });

    test('level has many courses', function () {
        $level = Level::factory()->create();
        Course::factory(3)->create(['level_id' => $level->id]);

        expect($level->courses)->toHaveCount(3);
    });
});

describe('Courses', function () {
    test('can create a course with slug', function () {
        $level = Level::factory()->create();
        $course = Course::factory()->create([
            'level_id' => $level->id,
            'title' => 'Laravel Basics',
            'slug' => 'laravel-basics',
        ]);

        expect($course->slug)->toBe('laravel-basics');
        expect($course->level_id)->toBe($level->id);
    });

    test('course slug must be unique', function () {
        $level = Level::factory()->create();
        Course::factory()->create(['level_id' => $level->id, 'slug' => 'unique-slug']);

        expect(fn () => Course::factory()->create(['level_id' => $level->id, 'slug' => 'unique-slug']))
            ->toThrow(\Illuminate\Database\QueryException::class);
    });

    test('course has many lessons ordered by order field', function () {
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id]);

        Lesson::factory()->create(['course_id' => $course->id, 'title' => 'Lesson 1', 'order' => 3]);
        Lesson::factory()->create(['course_id' => $course->id, 'title' => 'Lesson 2', 'order' => 1]);
        Lesson::factory()->create(['course_id' => $course->id, 'title' => 'Lesson 3', 'order' => 2]);

        $lessons = $course->lessons;

        expect($lessons->pluck('order')->toArray())->toBe([1, 2, 3]);
    });

    test('can get course by slug', function () {
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id, 'slug' => 'test-course']);

        $found = Course::where('slug', 'test-course')->first();

        expect($found->id)->toBe($course->id);
    });
});

describe('Enrollments', function () {
    test('user can enroll in course', function () {
        $user = User::factory()->create();
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id, 'published' => true]);

        $enrollment = Enrollment::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
        ]);

        expect($enrollment->user_id)->toBe($user->id);
        expect($enrollment->course_id)->toBe($course->id);
    });

    test('user cannot enroll in same course twice', function () {
        $user = User::factory()->create();
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id]);

        Enrollment::create(['user_id' => $user->id, 'course_id' => $course->id]);

        expect(fn () => Enrollment::create(['user_id' => $user->id, 'course_id' => $course->id]))
            ->toThrow(\Illuminate\Database\QueryException::class);
    });

    test('user has many enrollments', function () {
        $user = User::factory()->create();
        $level = Level::factory()->create();

        Course::factory(3)->create(['level_id' => $level->id])->each(function ($course) use ($user) {
            Enrollment::create(['user_id' => $user->id, 'course_id' => $course->id]);
        });

        expect($user->enrollments)->toHaveCount(3);
    });
});

describe('Lesson Progress', function () {
    test('can track lesson progress', function () {
        $user = User::factory()->create();
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id]);
        $lesson = Lesson::factory()->create(['course_id' => $course->id]);

        $progress = LessonProgress::create([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'started_at' => now(),
            'watch_seconds' => 120,
        ]);

        expect($progress->watch_seconds)->toBe(120);
        expect($progress->isCompleted())->toBeFalse();
    });

    test('can mark lesson as completed', function () {
        $user = User::factory()->create();
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id]);
        $lesson = Lesson::factory()->create(['course_id' => $course->id]);

        $progress = LessonProgress::create([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'started_at' => now(),
        ]);

        $progress->update(['completed_at' => now()]);

        expect($progress->refresh()->isCompleted())->toBeTrue();
    });

    test('user can have progress for only one instance per lesson', function () {
        $user = User::factory()->create();
        $lesson = Lesson::factory()->create();

        LessonProgress::create(['user_id' => $user->id, 'lesson_id' => $lesson->id]);

        expect(fn () => LessonProgress::create(['user_id' => $user->id, 'lesson_id' => $lesson->id]))
            ->toThrow(\Illuminate\Database\QueryException::class);
    });
});

describe('Course Completion', function () {
    test('can mark course as completed', function () {
        $user = User::factory()->create();
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id]);

        $completion = CourseCompletion::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'completed_at' => now(),
        ]);

        expect($completion->user_id)->toBe($user->id);
        expect($completion->course_id)->toBe($course->id);
    });

    test('course can only be completed once per user', function () {
        $user = User::factory()->create();
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id]);

        CourseCompletion::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'completed_at' => now(),
        ]);

        expect(fn () => CourseCompletion::create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'completed_at' => now(),
        ]))->toThrow(\Illuminate\Database\QueryException::class);
    });
});
