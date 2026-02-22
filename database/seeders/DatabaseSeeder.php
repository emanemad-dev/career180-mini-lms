<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Level;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Enrollment;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create admin users
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'is_admin' => true,
        ]);

        // Create 10 regular students
        $students = User::factory(10)->create([
            'is_admin' => false,
        ]);

        // Create levels
        $beginner = Level::factory()->create(['name' => 'Beginner']);
        $intermediate = Level::factory()->create(['name' => 'Intermediate']);
        $advanced = Level::factory()->create(['name' => 'Advanced']);

        // Video URLs that work reliably
        $videoUrl = 'https://www.w3schools.com/html/mov_bbb.mp4';

        // Create 10+ courses with multiple lessons
        for ($i = 1; $i <= 5; $i++) {
            $course = Course::factory()->create([
                'level_id' => $beginner->id,
                'title' => "Beginner Course $i: Complete Guide",
                'slug' => "beginner-course-$i",
                'description' => "This is a comprehensive beginner course $i covering all the fundamentals you need to get started.",
                'published' => true,
                'image' => 'https://picsum.photos/640/480?random=' . rand(1000, 9999),
            ]);

            // Create 4-5 lessons per course
            for ($j = 1; $j <= 5; $j++) {
                Lesson::factory()->create([
                    'course_id' => $course->id,
                    'title' => "Lesson $j: " . fake()->words(3, true),
                    'order' => $j,
                    'video_url' => $videoUrl,
                    'duration_seconds' => (300 + ($j * 150)),
                    'is_free_preview' => ($j === 1), // First lesson is free preview
                ]);
            }

            // Enroll random students
            foreach ($students->random(rand(3, 7)) as $student) {
                Enrollment::firstOrCreate([
                    'user_id' => $student->id,
                    'course_id' => $course->id,
                ]);
            }
        }

        // Create intermediate courses
        for ($i = 1; $i <= 4; $i++) {
            $course = Course::factory()->create([
                'level_id' => $intermediate->id,
                'title' => "Intermediate Course $i: Advanced Topics",
                'slug' => "intermediate-course-$i",
                'description' => "Dive deeper into intermediate concepts and best practices for course $i.",
                'published' => true,
                'image' => 'https://picsum.photos/640/480?random=' . rand(1000, 9999),
            ]);

            // Create 4-5 lessons per course
            for ($j = 1; $j <= 4; $j++) {
                Lesson::factory()->create([
                    'course_id' => $course->id,
                    'title' => "Lesson $j: " . fake()->words(3, true),
                    'order' => $j,
                    'video_url' => $videoUrl,
                    'duration_seconds' => (600 + ($j * 200)),
                    'is_free_preview' => false,
                ]);
            }

            // Enroll random students
            foreach ($students->random(rand(2, 5)) as $student) {
                Enrollment::firstOrCreate([
                    'user_id' => $student->id,
                    'course_id' => $course->id,
                ]);
            }
        }

        // Create advanced courses
        for ($i = 1; $i <= 3; $i++) {
            $course = Course::factory()->create([
                'level_id' => $advanced->id,
                'title' => "Advanced Course $i: Master Level",
                'slug' => "advanced-course-$i",
                'description' => "Master the most complex and advanced topics in course $i. Perfect for experts.",
                'published' => true,
                'image' => 'https://picsum.photos/640/480?random=' . rand(1000, 9999),
            ]);

            // Create 5 lessons per course
            for ($j = 1; $j <= 5; $j++) {
                Lesson::factory()->create([
                    'course_id' => $course->id,
                    'title' => "Lesson $j: " . fake()->words(4, true),
                    'order' => $j,
                    'video_url' => $videoUrl,
                    'duration_seconds' => (900 + ($j * 250)),
                    'is_free_preview' => false,
                ]);
            }

            // Enroll random students
            foreach ($students->random(rand(1, 4)) as $student) {
                Enrollment::firstOrCreate([
                    'user_id' => $student->id,
                    'course_id' => $course->id,
                ]);
            }
        }

        echo "\n✅ Database seeded successfully!\n";
        echo "- 1 admin user\n";
        echo "- 10 student users\n";
        echo "- 3 difficulty levels\n";
        echo "- 12 courses (5 Beginner, 4 Intermediate, 3 Advanced)\n";
        echo "- 54 lessons total\n";
        echo "- Multiple enrollments\n\n";
    }
}

