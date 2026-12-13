
@extends('student.layouts.app')

@section('content')
<div class="space-y-8">
    <x-student.breadcrumb
        :items="[
            ['label' => 'Dashboard', 'url' => route('student.dashboard')],
            ['label' => 'My Courses', 'url' => route('student.courses')],
            ['label' => $course->name, 'url' => route('student.courses.show', $course)],
            ['label' => $session->title, 'url' => route('student.sessions.show', [$course, $session])],
            ['label' => 'Quizzes', 'url' => route('student.quizzes.index', [$course, $session])],
            ['label' => $quiz->title],
        ]"
    />

    <x-student.page-header
        :title="$quiz->title"
        description="Informasi dan ketentuan pengerjaan kuis."
    />

    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm space-y-6">
        <div>
            <h3 class="font-semibold text-gray-900">Deskripsi Kuis</h3>
            <p class="mt-2 whitespace-pre-line text-gray-600">
                {{ $quiz->description ?: 'Tidak ada deskripsi.' }}
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-lg bg-gray-50 p-4">
                <p class="text-sm text-gray-500">Jumlah Soal</p>
                <p class="mt-1 text-xl font-semibold">
                    {{ $quiz->questions_count }}
                </p>
            </div>

            <div class="rounded-lg bg-gray-50 p-4">
                <p class="text-sm text-gray-500">Waktu Pengerjaan</p>
                <p class="mt-1 text-xl font-semibold">
                    {{ $quiz->time_limit
                        ? $quiz->time_limit . ' menit'
                        : 'Tidak dibatasi' }}
                </p>
            </div>

            <div class="rounded-lg bg-gray-50 p-4">
                <p class="text-sm text-gray-500">Deadline</p>
                <p class="mt-1 text-base font-semibold">
                    {{ $quiz->deadline
                        ? $quiz->deadline->format('d M Y H:i')
                        : 'Tidak ada deadline' }}
                </p>
            </div>
        </div>
        
        @if($latestAttempt)
            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-gray-900">
                        Hasil Pengerjaan Terakhir
                    </h3>

                    @if($latestAttempt->score !== null)
                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-medium text-green-700">
                            Dinilai
                        </span>
                    @else
                        <span class="rounded-full bg-yellow-100 px-3 py-1 text-xs font-medium text-yellow-700">
                            Menunggu Penilaian
                        </span>
                    @endif
                </div>

                <div class="mt-4">
                    @if($latestAttempt->score !== null)
                        <p class="text-sm text-gray-500">Nilai Akhir</p>

                        <p class="mt-1 text-3xl font-bold text-indigo-600">
                            {{ $latestAttempt->score }}
                        </p>
                    @else
                        <p class="mt-2 text-sm text-gray-600">
                            Jawaban telah dikumpulkan. Nilai akan tersedia setelah proses penilaian selesai.
                        </p>
                    @endif

                    <p class="mt-3 text-xs text-gray-500">
                        Diselesaikan:
                        {{ $latestAttempt->finished_at->format('d M Y H:i') }}
                    </p>
                </div>
            </div>
        @endif

        @if($latestAttempt)
            @php
                $essayFeedbacks = $latestAttempt->answers
                    ->filter(fn ($answer) =>
                        $answer->question?->type === 'essay'
                        && filled($answer->essay_feedback)
                    );
            @endphp

            @if($essayFeedbacks->isNotEmpty())
                <div class="mt-5 border-t border-gray-200 pt-5">
                    <h4 class="font-semibold text-gray-900">
                        Feedback Guru
                    </h4>

                    <div class="mt-3 space-y-4">
                        @foreach($essayFeedbacks as $answer)
                            <div class="rounded-lg bg-gray-50 p-4">
                                <p class="text-sm font-medium text-gray-800">
                                    {{ $answer->question?->question_text }}
                                </p>

                                <p class="mt-2 text-sm text-gray-600">
                                    {{ $answer->essay_feedback }}
                                </p>

                                <p class="mt-2 text-xs text-gray-500">
                                    Nilai Essay:
                                    {{ $answer->essay_score ?? 'Belum dinilai' }}
                                    / {{ $answer->question?->points }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif

        @if($quiz->deadline && now()->greaterThan($quiz->deadline))
            <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700">
                Kuis ini sudah melewati deadline.
            </div>
        @elseif(!$canStartAttempt)
            <div class="rounded-xl border border-red-200 bg-red-50 p-5">
                <p class="font-semibold text-red-800">
                    Kesempatan pengerjaan telah habis
                </p>

                <p class="mt-1 text-sm text-red-700">
                    Kamu telah menggunakan seluruh kesempatan pengerjaan kuis ini.
                </p>

                <p class="mt-3 text-sm font-medium text-red-800">
                    Percobaan: {{ $userAttempts }} dari {{ $maxAttempts }}
                </p>

                <button
                    type="button"
                    disabled
                    class="mt-4 cursor-not-allowed rounded-lg bg-gray-300 px-5 py-2.5 text-sm font-medium text-gray-500"
                >
                    Mulai Kuis
                </button>
            </div>
        @else
            <div class="border-t border-gray-200 pt-5">
                <p class="mb-3 text-sm text-gray-500">
                    Pastikan kamu siap sebelum memulai pengerjaan kuis.
                </p>

                <div class="mb-4 rounded-lg bg-indigo-50 p-4">
                    <p class="text-sm font-medium text-indigo-800">
                        Informasi Percobaan
                    </p>

                    <p class="mt-1 text-sm text-indigo-700">
                        Percobaan digunakan: {{ $userAttempts }} dari {{ $maxAttempts }}
                    </p>

                    <p class="text-sm text-indigo-700">
                        Sisa kesempatan: {{ $remainingAttempts }}
                    </p>

                    @if($hasUnfinishedAttempt)
                        <p class="mt-2 text-xs font-medium text-indigo-800">
                            Kamu memiliki pengerjaan yang belum selesai. Tombol di bawah
                            akan melanjutkan pengerjaan tersebut.
                        </p>
                    @endif
                </div>

                <form
                    method="POST"
                    action="{{ route('student.quizzes.start', [$course, $session, $quiz]) }}"
                >
                    @csrf

                    <button
                        type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700"
                    >
                        {{ $hasUnfinishedAttempt ? 'Lanjutkan Kuis' : 'Mulai Kuis' }}
                    </button>
                </form>
            </div>
        @endif


    </div>
</div>
@endsection
