<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Our Courses') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($courses as $course)
                <div
                    class="bg-white rounded-lg shadow overflow-hidden hover:shadow-lg transition transform hover:scale-105">
                    @if($course->image)
                    <img src="{{ $course->image }}" alt="{{ $course->title }}" class="w-full h-48 object-cover">
                    @else
                    <div
                        class="w-full h-48 bg-gradient-to-r from-blue-500 to-purple-600 flex items-center justify-center">
                        <span class="text-white text-3xl">📚</span>
                    </div>
                    @endif

                    <div class="p-6">
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="text-lg font-semibold text-gray-900">{{ $course->title }}</h3>
                            <span
                                class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                                {{ $course->level->name }}
                            </span>
                        </div>

                        <p class="text-gray-600 text-sm mb-4 line-clamp-2">{{ $course->description }}</p>

                        <div class="text-sm text-gray-500 mb-4">
                            {{ $course->lessons->count() }} lessons
                        </div>

                        <a href="{{ route('courses.show', $course) }}"
                            class="inline-block w-full text-center bg-blue-600 text-white py-2 px-4 rounded-lg hover:bg-blue-700 transition">
                            View Course
                        </a>
                    </div>
                </div>
                @empty
                <div class="col-span-full text-center py-12">
                    <p class="text-gray-500 text-lg">No courses available yet.</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>