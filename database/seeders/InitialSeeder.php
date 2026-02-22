<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Level;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class InitialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $level1 = Level::create(['name' => 'Beginner']);
        $level2 = Level::create(['name' => 'Intermediate']);

        $course = Course::create([
            'level_id' => $level1->id,
            'title' => 'Laravel Basics',
            'slug' => 'laravel-basics',
            'description' => 'Intro to Laravel'
        ]);

        Lesson::create([
            'course_id' => $course->id,
            'title' => 'Intro',
            'order' => 1,
            'is_free_preview' => true
        ]);

        Lesson::create([
            'course_id' => $course->id,
            'title' => 'Routing',
            'order' => 2
        ]);
    }
}
