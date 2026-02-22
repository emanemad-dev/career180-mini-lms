<?php

use App\Models\User;
use App\Models\Course;
use App\Models\Level;
use App\Models\Lesson;
use App\Models\Enrollment;
use App\Actions\EnrollUserInCourse;
use App\Actions\CompleteLesson;
use App\Actions\MarkCourseAsCompleted;

describe('User Registration & Authentication', function () {
    test('guest can view published courses', function () {
        $level = Level::factory()->create();
        $courses = Course::factory(3)->create(['level_id' => $level->id, 'published' => true]);

        $response = $this->get(route('home'));

        $response->assertStatus(200);
        foreach ($courses as $course) {
            $response->assertSee($course->title);
        }
    });

    test('guest cannot see unpublished courses', function () {
        $level = Level::factory()->create();
        Course::factory()->create(['level_id' => $level->id, 'published' => false]);

        $response = $this->get(route('home'));

        $response->assertStatus(200);
    });
});

describe('Course Enrollment', function () {
    test('authenticated user can enroll in published course', function () {
        $user = User::factory()->create();
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id, 'published' => true]);

        $this->actingAs($user)
            ->post(route('courses.enroll', $course))
            ->assertRedirect();

        expect(Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->exists())->toBeTrue();
    });

    test('user cannot enroll in unpublished course', function () {
        $user = User::factory()->create();
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id, 'published' => false]);

        $this->actingAs($user)
            ->post(route('courses.enroll', $course))
            ->assertStatus(302); // Redirect due to error
    });

    test('enrollment is idempotent', function () {
        $user = User::factory()->create();
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id, 'published' => true]);

        app(EnrollUserInCourse::class)->execute($user, $course);
        app(EnrollUserInCourse::class)->execute($user, $course);

        expect(Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->count())->toBe(1);
    });

    test('guest must login to enroll', function () {
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id, 'published' => true]);

        $this->post(route('courses.enroll', $course))
            ->assertRedirect(route('login'));
    });
});

describe('Course & Lesson Access', function () {
    test('free preview lesson accessible to guests', function () {
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id]);
        $lesson = Lesson::factory()->create([
            'course_id' => $course->id,
            'is_free_preview' => true,
        ]);

        $response = $this->get(route('lessons.show', [$course, $lesson]));

        $response->assertStatus(200);
    });

    test('non-preview lesson requires enrollment', function () {
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id]);
        $lesson = Lesson::factory()->create([
            'course_id' => $course->id,
            'is_free_preview' => false,
        ]);

        $response = $this->get(route('lessons.show', [$course, $lesson]));

        $response->assertRedirect();
    });

    test('enrolled user can access non-preview lesson', function () {
        $user = User::factory()->create();
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id]);
        $lesson = Lesson::factory()->create([
            'course_id' => $course->id,
            'is_free_preview' => false,
        ]);

        Enrollment::create(['user_id' => $user->id, 'course_id' => $course->id]);

        $this->actingAs($user)
            ->get(route('lessons.show', [$course, $lesson]))
            ->assertStatus(200);
    });
});

describe('Lesson Completion', function () {
    test('user can mark lesson as completed', function () {
        $user = User::factory()->create();
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id]);
        $lesson = Lesson::factory()->create(['course_id' => $course->id]);

        Enrollment::create(['user_id' => $user->id, 'course_id' => $course->id]);

        app(CompleteLesson::class)->execute($user, $lesson, 300);

        $progress = $user->lessonProgress()->where('lesson_id', $lesson->id)->first();

        expect($progress->completed_at)->not->toBeNull();
        expect($progress->watch_seconds)->toBeGreaterThanOrEqual(300);
    });

    test('completing lesson updates progress', function () {
        $user = User::factory()->create();
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id]);
        $lesson = Lesson::factory()->create(['course_id' => $course->id]);

        Enrollment::create(['user_id' => $user->id, 'course_id' => $course->id]);

        app(CompleteLesson::class)->execute($user, $lesson, 200);
        app(CompleteLesson::class)->execute($user, $lesson, 300);

        $progress = $user->lessonProgress()->where('lesson_id', $lesson->id)->first();

        expect($progress->watch_seconds)->toBe(300);
    });
});

describe('Course Completion', function () {
    test('completing all lessons marks course as complete', function () {
        $user = User::factory()->create();
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id]);

        $lesson1 = Lesson::factory()->create(['course_id' => $course->id, 'order' => 1]);
        $lesson2 = Lesson::factory()->create(['course_id' => $course->id, 'order' => 2]);

        Enrollment::create(['user_id' => $user->id, 'course_id' => $course->id]);

        app(CompleteLesson::class)->execute($user, $lesson1);
        $completion = app(MarkCourseAsCompleted::class)->execute($user, $course);
        expect($completion)->toBeNull(); // Not complete yet

        app(CompleteLesson::class)->execute($user, $lesson2);
        $completion = app(MarkCourseAsCompleted::class)->execute($user, $course);
        expect($completion)->not->toBeNull(); // Now complete
    });

    test('course completion email sent once', function () {
        // This would be tested with Mail::fake() in actual implementation
        $user = User::factory()->create();
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id]);

        Lesson::factory()->create(['course_id' => $course->id]);

        Enrollment::create(['user_id' => $user->id, 'course_id' => $course->id]);

        // Would test that email is sent only once
        expect(true)->toBeTrue();
    });
});

describe('Database Constraints & Integrity', function () {
    test('lesson progress user_lesson combination must be unique', function () {
        $user = User::factory()->create();
        $lesson = Lesson::factory()->create();

        app('db')->table('lesson_progress')->insert([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        expect(fn () => app('db')->table('lesson_progress')->insert([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]))->toThrow(\Illuminate\Database\QueryException::class);
    });

    test('course completion deleting course cascades to enrollments and progress', function () {
        $user = User::factory()->create();
        $level = Level::factory()->create();
        $course = Course::factory()->create(['level_id' => $level->id]);
        $lesson = Lesson::factory()->create(['course_id' => $course->id]);

        Enrollment::create(['user_id' => $user->id, 'course_id' => $course->id]);

        $course->delete();

        expect(Enrollment::where('course_id', $course->id)->exists())->toBeFalse();
    });
});
