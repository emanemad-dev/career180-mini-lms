<x-mail::message>
    # Course Completed!

    Hi {{ $user->name }},

    Congratulations! 🎉 You've successfully completed the **{{ $course->title }}** course!

    This is a major achievement. You've demonstrated dedication and commitment to learning.

    Keep up the momentum and explore more courses to expand your knowledge and skills.

    <x-mail::button :url="route('home')">
        Explore More Courses
    </x-mail::button>

    Best regards,<br>
    Career 180 Team
</x-mail::message>