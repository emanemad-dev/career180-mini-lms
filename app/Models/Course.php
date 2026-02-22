<?php

namespace App\Models;

use App\Models\CourseCompletion;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $fillable = ['level_id', 'title', 'slug', 'image', 'description', 'published'];

    protected $casts = [
        'published' => 'boolean',
    ];

    public function level()
    {
        return $this->belongsTo(Level::class);
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class)->orderBy('order');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function users()
    {
        return $this->hasManyThrough(User::class, Enrollment::class);
    }

    public function completions()
    {
        return $this->hasMany(CourseCompletion::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
