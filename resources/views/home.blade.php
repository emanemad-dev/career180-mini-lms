<x-layout>
    <div class="grid grid-cols-3 gap-4">
        @foreach($courses as $course)
            <div class="border p-4">
                <h2>{{ $course->title }}</h2>
                <p>{{ $course->level->name }}</p>

                @auth
                    <form method="POST" action="/courses/{{ $course->id }}/enroll">
                        @csrf
                        <button>Enroll</button>
                    </form>
                @else
                    <a href="/login">Login to Enroll</a>
                @endauth
            </div>
        @endforeach
    </div>
</x-layout>