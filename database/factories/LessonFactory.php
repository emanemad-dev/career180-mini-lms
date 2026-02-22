<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Lesson>
 */
class LessonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Using W3Schools sample video that works reliably without external dependencies
        $videoUrl = 'https://www.w3schools.com/html/mov_bbb.mp4';

        return [
            'course_id' => Course::factory(),
            'title' => fake()->words(3, true),
            'order' => fake()->randomDigitNotNull(),
            'video_url' => $videoUrl,
            'duration_seconds' => fake()->randomElement([300, 600, 900, 1200, 1500]),
            'is_free_preview' => fake()->boolean(20), // 20% chance of being free preview
        ];
    }
}
