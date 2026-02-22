# Career 180 Mini-LMS

A full-stack Laravel learning management system built with Laravel 12, Livewire 3, Alpine.js, Tailwind CSS, Filament v3, Plyr.js, and Pest for testing.

## Features

### Core Functionality

- **Public Home** - Lists all published courses with images, titles, and levels
- **Registration & Authentication** - User registration with automated Welcome email
- **Course Enrollment** - Authenticated users can enroll in published courses (idempotent)
- **Course Viewing** - Display course details, lessons, and progress tracking
- **Lesson Streaming** - Video player powered by Plyr.js
- **Progress Tracking** - Track lesson completion and watch time
- **Course Completion** - Automatic detection and completion email
- **Admin Panel** - Filament v3 for CRUD operations

### Interactive Features (Alpine.js)

1. **Collapsible Lesson Accordion** - Expand/collapse lessons on course page
2. **Confirmation Modal** - Confirm lesson completion before marking complete
3. **Progress Bar Animation** - Smooth progress updates on course completion

### Architecture

- **Action Classes** - Single-responsibility business logic with transaction support
- **Policies** - Role-based access control (users cannot modify others' progress)
- **Async Jobs** - Email dispatch via queue

## Tech Stack

```
- PHP 8.2+
- Laravel 12
- Livewire 3
- Alpine.js 3
- Tailwind CSS
- Filament v3
- Plyr.js 3
- Pest (Testing)
```

## Installation

### 1. Clone & Setup

```bash
git clone <repo-url>
cd career180-mini-lms
composer install
npm install
```

### 2. Environment Setup

```bash
cp .env.example .env
php artisan key:generate
```

### 3. Database Setup

```bash
php artisan migrate
php artisan db:seed
```

### 4. Build Assets

```bash
npm run dev
# or for production
npm run build
```

### 5. Start Development Server

```bash
php artisan serve
```

Queue for async email (in another terminal):

```bash
php artisan queue:work
```

## Credentials

### Admin User

- **Email:** admin@example.com
- **Password:** password

### Student User

- **Email:** student@example.com
- **Password:** password

## Database Schema

### Core Tables

- `users` - User accounts with is_admin flag
- `levels` - Course difficulty levels
- `courses` - Courses with slug uniqueness and published status
- `lessons` - Individual lessons with video_url and free_preview flag
- `enrollments` - User course enrollments (unique constraint)
- `lesson_progress` - Track lesson start, completion, and watch time
- `course_completions` - Record course completion (unique per user/course)

### Key Constraints

- Course slugs are globally unique and safe for deletion/restoration
- User-Lesson progress is one-to-one (unique index)
- User-Course completion is one-to-one (unique index)
- Enrollment is one-to-one per user/course (unique index)
- Cascade delete from course → enrollments/lessons → progress

## Routes

### Public Routes

- `GET /` - Home (list published courses)
- `GET /courses` - Courses index
- `GET /courses/{course}` - Course detail page
- `GET /courses/{course}/lessons/{lesson}` - Lesson player

### Authenticated Routes

- `POST /courses/{course}/enroll` - Enroll in course
- `POST /courses/{course}/lessons/{lesson}/complete` - Mark lesson complete

### Admin Routes

- `GET /admin` - Filament admin dashboard
- CRUD resources for Levels, Courses, Users, Enrollments, Progress

## Testing

Run all tests:

```bash
php artisan test
```

Run specific test file:

```bash
php artisan test tests/Feature/CourseAndEnrollmentTest.php
```

Watch mode:

```bash
php artisan test --watch
```

### Test Coverage

- Unit tests for models and relationships
- Feature tests for enrollment, access control, completion
- Database constraint and transaction consistency tests
- Idempotent enrollment and course completion

## API Actions

### EnrollUserInCourse

```php
app(EnrollUserInCourse::class)->execute($user, $course);
```

- Idempotent (won't create duplicate)
- Only allows published courses
- Sends no email

### StartLesson

```php
app(StartLesson::class)->execute($user, $lesson);
```

- Creates or updates lesson progress
- Records started_at timestamp

### CompleteLesson

```php
app(CompleteLesson::class)->execute($user, $lesson, $watchSeconds);
```

- Marks lesson as completed
- Updates watch time (keeps max value)
- Returns updated progress record

### MarkCourseAsCompleted

```php
app(MarkCourseAsCompleted::class)->execute($user, $course);
```

- Checks all lessons are completed
- Creates unique completion record
- Sends completion email asynchronously
- Returns null if course not complete or already completed

## Admin Panel (Filament)

Access at `/admin` with admin user.

### Resources

- **Levels** - Create/Read/Update/Delete with course count
- **Courses** - CRUD with lessons repeater (drag-to-reorder)
- **Users** - Read-only directory with enrollment count
- **Enrollments** - Manage user course enrollments
- **Dashboard** - Total courses, enrollments, avg completion

## Email Templates

### Welcome Email (`emails.welcome`)

Sent automatically on user registration.

### Course Completion Email (`emails.course-completed`)

Sent once when user completes all lessons in a course.

Both emails use Laravel's Mail component and are queued asynchronously.

## Performance & Best Practices

### Database Optimization

- Indexed relationships (user_id, lesson_id, course_id)
- Indexed lesson order sorting
- Unique constraints for data integrity
- Proper foreign key constraints with cascade delete

### Concurrency Handling

- Database constraints prevent race conditions
- Atomic operations for enrollment and completion
- Idempotent actions prevent duplicates
- Email deduplication via unique completion record

### User Data Isolation

- Policies enforce user can only modify own progress
- Scope queries to authenticated user
- No cross-user data exposure in views

### Timezone Handling

- Store timestamps in UTC in database
- Display in user's timezone (configurable in app.blade.php)

## Seeded Data

The seeder creates:

- 1 admin user (admin@example.com)
- 1 student user (student@example.com)
- 3 levels (Beginner, Intermediate, Advanced)
- 2 courses with 2-3 lessons each
- 1 enrollment (student enrolled in first course)
- Free preview on first lesson of first course

## File Structure

```
app/
  Actions/
    - EnrollUserInCourse
    - StartLesson
    - CompleteLesson
    - RegisterUser
    - MarkCourseAsCompleted
  Filament/Resources/
    - LevelResource
    - CourseResource
    - UserResource
    - EnrollmentResource
  Http/Controllers/
    - CourseController
    - LessonController
  Mail/
    - WelcomeMail
    - CourseCompletedMail
  Models/
    - User, Course, Level, Lesson, Enrollment
    - LessonProgress, CourseCompletion

resources/views/
  courses/
    - index.blade.php (course list)
    - show.blade.php (course detail with accordion)
  lessons/
    - show.blade.php (lesson player with Plyr)
  emails/
    - welcome.blade.php
    - course-completed.blade.php

database/
  migrations/
  factories/
  seeders/

tests/
  Feature/
    - CourseAndEnrollmentTest.php
  Unit/
    - ModelsTest.php
```

## Alpine.js Features

### 1. Lesson Accordion (Course Page)

```html
<div x-data="{ open: true }">
    <button @click="open = !open">Toggle Lesson</button>
    <div x-show="open">Lesson Content</div>
</div>
```

- Collapsible lesson list with visual indicators
- Completed lessons show ✓, free preview shows 👁️, locked shows 🔒

### 2. Completion Modal (Lesson Page)

```html
<div x-data="{ showModal: false }">
    <button @click="showModal = true">Mark Complete</button>
    <div x-show="showModal">Confirmation Dialog</div>
</div>
```

- Modal confirmation before marking lesson complete
- Closes on backdrop click with @click.away

### 3. Progress Bar Animation

```html
<div
    class="bg-blue-600 h-2 rounded-full transition-all duration-500"
    style="width: {{ $progress }}%"
></div>
```

- Smooth CSS transition on progress updates
- Duration 500ms for visual feedback

### 4. Plyr Integration

```html
<video id="player" playsinline controls>
    <source src="{{ $lesson->video_url }}" type="video/mp4" />
</video>
<script>
    new Plyr('#player', {
      controls: [...],
      quality: { default: 720, options: [360, 720] }
    });
</script>
```

- Full-featured HTML5 video player
- Multiple quality options
- Custom controls (play, progress, volume, pip, fullscreen)

## Assumptions & Limitations

### Assumptions

1. **Video URLs** are publicly accessible
2. **Email configuration** is set in `.env` (uses Mail queue)
3. **Users have one timezone** (stored in app timezone, configure in config/app.php)
4. **Lessons are always watched in order** (can revisit)
5. **Watch time tracking** is client-side estimate (not strict)

### Limitations

1. **No video upload** - Uses external URLs only
2. **No lesson scheduling** - All published lessons available immediately
3. **No certificate generation** - Completion tracked but no cert
4. **No discussion forums** - No peer-to-peer interaction
5. **No progress analytics** - Basic completion only
6. **No lesson prerequisites** - Lessons can be accessed out of order

## If You Had More Time

1. **Video Upload System**
    - Use Laravel Vapor/S3 for video storage
    - Generate multiple quality versions (360p, 720p, 1080p)
    - Implement HLS streaming for better performance

2. **Advanced Progress Analytics**
    - Time spent per lesson dashboard
    - Heatmaps showing problem areas
    - Completion predictions using ML
    - Export progress reports

3. **Gamification**
    - Badge system for course completion
    - Leaderboards
    - Points/XP system
    - Achievements

4. **Enhanced Interactivity**
    - Lesson quizzes with auto-grading
    - Discussion forums per course
    - Peer code review
    - Live instructor office hours

5. **Advanced Features**
    - Course prerequisites/paths
    - Batch user enrollment via CSV
    - Custom user roles beyond admin/student
    - Multi-language course support
    - Certificate generation (PDF)

6. **Infrastructure**
    - Video CDN integration
    - Caching layer (Redis)
    - Real-time notifications (Pusher/Ably)
    - API rate limiting
    - Search engine (Meilisearch/Algolia)

7. **Testing**
    - E2E tests with Dusk
    - API tests for controllers
    - Performance tests
    - Load testing
    - Test coverage reporting (80%+ target)

8. **DevOps**
    - Docker Compose setup
    - GitHub Actions CI/CD
    - Automated deployment
    - Health checks & monitoring
    - Error tracking (Sentry)

## Support

For issues or questions, please check the tests for usage examples.

## License

MIT License - See LICENSE file for details
In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
