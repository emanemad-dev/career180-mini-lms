<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $course->title }}
                </h2>
                <p class="text-sm text-gray-600 mt-1">{{ $course->level->name }} Level</p>
            </div>
            @if($progress !== null)
            <div class="text-right">
                <div class="text-3xl font-bold text-blue-600">{{ $progress }}%</div>
                <p class="text-sm text-gray-600">Complete</p>
            </div>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if($errors->any())
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
                {{ $errors->first() }}
            </div>
            @endif

            @if(session('error'))
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
                {{ session('error') }}
            </div>
            @endif

            @if(session('success'))
            <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded">
                {{ session('success') }}
            </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Main Content -->
                <div class="lg:col-span-2">
                    @if($course->image)
                    <img src="{{ $course->image }}" alt="{{ $course->title }}"
                        class="w-full h-96 object-cover rounded-lg shadow-lg mb-6">
                    @else
                    <div
                        class="w-full h-96 bg-gradient-to-r from-blue-500 to-purple-600 rounded-lg shadow-lg mb-6 flex items-center justify-center">
                        <span class="text-white text-6xl">📚</span>
                    </div>
                    @endif

                    <div class="bg-white rounded-lg shadow p-6">
                        <h3 class="text-2xl font-bold text-gray-900 mb-4">About This Course</h3>
                        <p class="text-gray-700 mb-6">{{ $course->description }}</p>

                        @if(!$isEnrolled && auth()->check())
                        <form action="{{ route('courses.enroll', $course) }}" method="POST">
                            @csrf
                            <button type="submit"
                                class="w-full bg-green-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-green-700 transition">
                                Enroll Now
                            </button>
                        </form>
                        @elseif(!auth()->check())
                        <p class="text-center text-gray-600 mb-4">You need to login to enroll in this course.</p>
                        <a href="{{ route('login') }}"
                            class="block text-center w-full bg-blue-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-blue-700 transition">
                            Login to Enroll
                        </a>
                        @endif

                        @if($progress !== null)
                        <div class="mt-6 pt-6 border-t">
                            <div class="mb-2 flex justify-between">
                                <span class="text-sm font-medium text-gray-700">Course Progress</span>
                                <span class="text-sm font-medium text-gray-700">{{ $progress }}%</span>
                            </div>
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-blue-600 h-2 rounded-full transition-all duration-500"
                                    style="width: {{ $progress }}%"></div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Sidebar: Lessons List -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-lg shadow sticky top-4">
                        <div class="p-6 border-b">
                            <h3 class="text-lg font-bold text-gray-900">Lessons ({{ $course->lessons->count() }})</h3>
                        </div>

                        <!-- Alpine.js Accordion for Lessons -->
                        <div x-data="{ open: true }" class="divide-y">
                            @foreach($course->lessons as $lesson)
                            <div class="border-b last:border-b-0">
                                <button @click="open = !open"
                                    class="w-full px-6 py-4 text-left hover:bg-gray-50 transition flex items-center justify-between">
                                    <div class="flex items-center space-x-3">
                                        @if($isEnrolled && $lesson->userProgress &&
                                        $lesson->userProgress->isCompleted())
                                        <span class="text-green-600 text-lg">✓</span>
                                        @elseif($lesson->is_free_preview)
                                        <span class="text-gray-400 text-lg">👁️</span>
                                        @else
                                        <span class="text-gray-400 text-lg">🔒</span>
                                        @endif
                                        <div>
                                            <p class="font-medium text-gray-900">{{ $lesson->title }}</p>
                                            @if($lesson->duration_seconds)
                                            <p class="text-xs text-gray-500">
                                                {{ floor($lesson->duration_seconds / 60) }}m {{
                                                $lesson->duration_seconds % 60 }}s
                                            </p>
                                            @endif
                                        </div>
                                    </div>
                                    <svg x-show="open" class="w-5 h-5 text-gray-500 transform transition" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
                                    </svg>
                                    <svg x-show="!open" class="w-5 h-5 text-gray-500 transform transition" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M5 10l7-7m0 0l7 7m-7-7v18"></path>
                                    </svg>
                                </button>

                                <div x-show="open" class="px-6 py-3 bg-gray-50 text-sm">
                                    @if($isEnrolled || $lesson->is_free_preview)
                                    <a href="{{ route('lessons.show', [$course, $lesson]) }}"
                                        class="block text-blue-600 hover:text-blue-700 font-medium">
                                        Start Lesson →
                                    </a>
                                    @else
                                    <p class="text-gray-500">Enroll to unlock this lesson</p>
                                    @endif
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>