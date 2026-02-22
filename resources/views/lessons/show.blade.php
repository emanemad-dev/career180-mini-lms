<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $lesson->title }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Main Content -->
                <div class="lg:col-span-2" x-data="lessonComponent()">
                    <div class="bg-white rounded-lg shadow overflow-hidden mb-6" x-ref="playerContainer">
                        <!-- Video Player with Plyr -->
                        <div id="player-container" class="bg-black">
                            <video id="player" playsinline controls
                                data-poster="https://picsum.photos/1200/600?random=1">
                                <source src="{{ $lesson->video_url }}" type="video/mp4" />
                                Your browser does not support the video tag.
                            </video>
                        </div>
                    </div>

                    <!-- Lesson Info -->
                    <div class="bg-white rounded-lg shadow p-6 mb-6">
                        <h1 class="text-3xl font-bold text-gray-900 mb-4">{{ $lesson->title }}</h1>

                        @if($lesson->duration_seconds)
                        <p class="text-gray-600 mb-6">
                            <span class="font-semibold">Duration:</span>
                            {{ floor($lesson->duration_seconds / 60) }} minutes
                        </p>
                        @endif

                        <!-- Completion Modal Trigger - Alpine.js -->
                        @if(auth()->check())
                        <button x-show="!isLessonCompleted" @click="showModal = true"
                            class="w-full bg-green-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-green-700 transition">
                            Mark Lesson as Completed
                        </button>

                        <div x-show="showModal"
                            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
                            <div class="bg-white rounded-lg shadow-lg p-8 max-w-md w-full mx-4"
                                @click.away="showModal = false">
                                <h3 class="text-lg font-bold text-gray-900 mb-4">Confirm Completion?</h3>
                                <p class="text-gray-600 mb-6">
                                    Are you sure you want to mark this lesson as completed?
                                </p>
                                <div class="flex gap-3">
                                    <button @click="showModal = false"
                                        class="flex-1 bg-gray-300 text-gray-800 py-2 px-4 rounded hover:bg-gray-400 transition">
                                        Cancel
                                    </button>
                                    <button @click="completeLesson(); showModal = false"
                                        class="flex-1 bg-green-600 text-white py-2 px-4 rounded hover:bg-green-700 transition">
                                        Confirm
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div x-show="isLessonCompleted"
                            class="bg-green-50 border border-green-200 text-green-700 px-6 py-4 rounded-lg">
                            <p class="font-semibold">✓ Lesson Completed</p>
                            <p class="text-sm mt-2">Great job! You've completed this lesson.</p>
                        </div>
                        @else
                        <p class="text-center text-gray-600 py-4">
                            <a href="{{ route('login') }}"
                                class="text-blue-600 hover:text-blue-700 font-semibold">Login</a>
                            to mark lessons as completed.
                        </p>
                        @endif
                    </div>
                </div>

                <!-- Navigation -->
                <div class="flex gap-4">
                    @if($previousLesson)
                    <a href="{{ route('lessons.show', [$course, $previousLesson]) }}"
                        class="flex-1 bg-gray-600 text-white py-3 px-6 rounded-lg text-center font-semibold hover:bg-gray-700 transition">
                        ← Previous Lesson
                    </a>
                    @else
                    <div class="flex-1"></div>
                    @endif

                    @if($nextLesson)
                    <a href="{{ route('lessons.show', [$course, $nextLesson]) }}"
                        class="flex-1 bg-blue-600 text-white py-3 px-6 rounded-lg text-center font-semibold hover:bg-blue-700 transition">
                        Next Lesson →
                    </a>
                    @endif
                </div>
            </div>

            <!-- Sidebar: Course Lessons -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow sticky top-4">
                    <div class="p-6 border-b">
                        <a href="{{ route('courses.show', $course) }}"
                            class="text-blue-600 hover:text-blue-700 font-semibold text-sm mb-2 inline-block">
                            ← Back to Course
                        </a>
                        <h3 class="text-lg font-bold text-gray-900">Lessons</h3>
                    </div>

                    <div class="divide-y max-h-96 overflow-y-auto">
                        @foreach($lessons as $l)
                        <div class="p-4 {{ $l->id === $lesson->id ? 'bg-blue-50 border-l-4 border-blue-600' : '' }}">
                            <a href="{{ route('lessons.show', [$course, $l]) }}"
                                class="block font-medium text-gray-900 hover:text-blue-600 transition">
                                {{ $l->title }}
                            </a>
                            @if($l->duration_seconds)
                            <p class="text-xs text-gray-500 mt-1">
                                {{ floor($l->duration_seconds / 60) }}m
                            </p>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>

    <!-- Plyr Script & Alpine Component -->
    <script src="https://cdn.plyr.io/3.7.8/plyr.js"></script>
    <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css" />

    <script>
        function lessonComponent() {
            return {
                player: null,
                isLessonCompleted: false,
                showModal: false,
                isAuthenticated: {{ auth()->check() ? 'true' : 'false' }},
                courseId: {{ $course->id }},
                lessonId: {{ $lesson->id }},

                init() {
                    this.initPlayer();
                },

                initPlayer() {
                    // Initialize Plyr.js
                    const videoEl = document.querySelector('#player');
                    if (videoEl) {
                        this.player = new Plyr(videoEl, {
                            controls: ['play-large', 'play', 'progress', 'current-time', 'mute', 'volume', 'captions', 'settings', 'pip', 'airplay', 'fullscreen'],
                        });

                        // Auto-complete lesson when video ends
                        this.player.on('ended', () => {
                            console.log('Video ended, auto-completing lesson...');
                            // Auto-complete without showing modal
                            this.autoCompleteLesson();
                        });
                    }
                },

                async autoCompleteLesson() {
                    // Automatically complete the lesson when video ends
                    if (!this.isAuthenticated || this.isLessonCompleted) {
                        return;
                    }

                    const watchSeconds = this.player ? Math.floor(this.player.currentTime || 0) : 0;

                    try {
                        const response = await fetch('{{ route("lessons.complete", [$course, $lesson]) }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({ watch_seconds: watchSeconds }),
                        });

                        const data = await response.json();
                        
                        if (response.ok) {
                            this.isLessonCompleted = true;
                            console.log('Lesson auto-completed!');
                            
                            // Show success message
                            alert('✅ Lesson completed automatically!');
                            
                            // Reload to show updated progress
                            setTimeout(() => location.reload(), 1500);
                        }
                    } catch (error) {
                        console.error('Error auto-completing lesson:', error);
                    }
                },

                async completeLesson() {
                    if (!this.isAuthenticated) {
                        alert('Please login to mark lessons as completed');
                        return;
                    }

                    const watchSeconds = this.player ? Math.floor(this.player.currentTime || 0) : 0;

                    try {
                        const response = await fetch('{{ route("lessons.complete", [$course, $lesson]) }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({ watch_seconds: watchSeconds }),
                        });

                        const data = await response.json();
                        console.log('Response:', data);
                        
                        if (response.ok) {
                            this.isLessonCompleted = true;
                            this.showModal = false;
                            
                            // Reload to show updated progress
                            setTimeout(() => location.reload(), 1000);
                            
                            if (data.course_completed) {
                                alert('🎉 Congratulations! You completed the course!');
                            }
                        } else {
                            alert('Error: ' + (data.message || 'Could not mark lesson as completed'));
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        alert('Error marking lesson as completed: ' + error.message);
                    }
                },
            };
        }
    </script>
</x-app-layout>