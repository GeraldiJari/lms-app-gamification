
@extends('student.layouts.app')

@section('content')
<div class="space-y-8">
    <x-student.breadcrumb
        :items="[
            ['label' => 'Dashboard', 'url' => route('student.dashboard')],
            ['label' => 'My Courses', 'url' => route('student.courses')],
            ['label' => $course->name, 'url' => route('student.courses.show', $course)],
            ['label' => $session->title, 'url' => route('student.sessions.show', [$course, $session])],
            ['label' => 'Quizzes'],
        ]"
    />

    <x-student.page-header
        title="Quizzes"
        description="Daftar kuis untuk {{ $session->title }}."
    />

    <div class="space-y-4">
        @forelse($quizzes as $quiz)
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">
                            {{ $quiz->title }}
                        </h3>

                        <p class="mt-1 text-sm text-gray-500">
                            {{ $quiz->questions_count }} soal
                            ·
                            {{ $quiz->time_limit
                                ? $quiz->time_limit . ' menit'
                                : 'Tanpa batas waktu' }}
                        </p>

                        @if($quiz->deadline)
                            <p class="mt-1 text-sm text-gray-500">
                                Deadline:
                                {{ $quiz->deadline->format('d M Y H:i') }}
                            </p>
                        @endif
                    </div>

                    <a
                        href="{{ route('student.quizzes.show', [$course, $session, $quiz]) }}"
                        class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                    >
                        Lihat Detail
                    </a>
                </div>
            </div>
        @empty
            <x-student.empty-state
                title="Belum ada quiz"
                description="Belum ada kuis untuk pertemuan ini."
            />
        @endforelse
    </div>
</div>
@endsection
