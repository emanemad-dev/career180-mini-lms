<x-mail::message>
    # Welcome to Career 180!

    Hi {{ $user->name }},

    Welcome to Career 180 LMS! We're excited to have you on board. Start exploring our courses and begin your learning
    journey today.

    <x-mail::button :url="route('home')">
        Explore Courses
    </x-mail::button>

    Best regards,<br>
    Career 180 Team
</x-mail::message>