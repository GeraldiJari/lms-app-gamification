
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
            ['label' => $quiz->title, 'url' => route('student.quizzes.show', [$course, $session, $quiz])],
            ['label' => 'Pengerjaan Kuis'],
        ]"
    />

    <x-student.page-header
        :title="$quiz->title"
        description="Kerjakan seluruh pertanyaan berikut dengan teliti."
    />

    @if(session('success'))
        <div class="rounded-lg bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700">
            <p class="font-medium">Jawaban belum berhasil disimpan.</p>
            <ul class="mt-2 list-inside list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <p class="text-sm text-gray-500">Jumlah soal</p>
                <p class="text-lg font-semibold text-gray-900">
                    {{ $questions->count() }} soal
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Waktu pengerjaan</p>
                <p class="text-lg font-semibold text-gray-900">
                    {{ $quiz->time_limit
                        ? $quiz->time_limit . ' menit'
                        : 'Tidak dibatasi' }}
                </p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Dimulai pada</p>
                <p class="text-lg font-semibold text-gray-900">
                    {{ $attempt->started_at
                        ? $attempt->started_at->format('d M Y H:i')
                        : '-' }}
                </p>
            </div>
        </div>
    </div>
    @if($remainingSeconds !== null)
    <div
        id="quiz-timer"
        data-remaining="{{ $remainingSeconds }}"
        data-finish-url="{{ route('student.quizzes.finish', [
            'course' => $course->id,
            'session' => $session->id,
            'quiz' => $quiz->id,
            'attempt' => $attempt->id,
        ]) }}"
        class="rounded-xl border border-indigo-200 bg-indigo-50 p-5"
    >
        <p class="text-sm font-medium text-indigo-700">
            Sisa Waktu Pengerjaan
        </p>

        <p
            id="timer-display"
            class="mt-2 text-3xl font-bold tabular-nums text-indigo-900"
        >
            --:--
        </p>

        <p class="mt-1 text-xs text-indigo-600">
            Waktu akan terus berjalan meskipun halaman dimuat ulang.
        </p>
    </div>
@endif

    @if($questions->isEmpty())
        <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-5 text-sm text-yellow-800">
            Belum ada pertanyaan pada kuis ini.
        </div>
    @else
        <form
            id="quiz-answer-form"
            method="POST"
            action="{{ route('student.quizzes.answers.save', [$course, $session, $quiz, $attempt]) }}"
            class="space-y-6"
        >
            @csrf

            @foreach($questions as $index => $question)
                @php
                    $savedAnswer = $answers->get($question->id);
                @endphp

                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                    <div class="mb-4 flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium text-indigo-600">
                                Pertanyaan {{ $index + 1 }}
                            </p>

                            <h3 class="mt-2 font-semibold text-gray-900">
                                {{ $question->question_text }}
                            </h3>
                        </div>

                        <span class="shrink-0 rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600">
                            {{ $question->points }} poin
                        </span>
                    </div>

                    @if($question->type === 'single_choice')
                        <div class="space-y-3">
                            @foreach($question->options as $option)
                                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50">
                                    <input
                                        type="radio"
                                        name="answers[{{ $question->id }}]"
                                        value="{{ $option->id }}"
                                        @checked((int) ($savedAnswer?->selected_option_id ?? 0) === (int) $option->id)
                                        class="mt-1 border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                    >

                                    <span class="text-sm text-gray-700">
                                        {{ $option->option_text }}
                                    </span>
                                </label>
                            @endforeach
                        </div>

                    @elseif($question->type === 'multiple_choice')
                        <div class="space-y-3">
                            {{-- Penanda agar pilihan kosong juga bisa disimpan. --}}
                            <input
                                type="hidden"
                                name="answers[{{ $question->id }}][]"
                                value=""
                            >

                            @foreach($question->options as $option)
                                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-4 transition hover:border-indigo-300 hover:bg-indigo-50">
                                    <input
                                        type="checkbox"
                                        name="answers[{{ $question->id }}][]"
                                        value="{{ $option->id }}"
                                        @checked($savedAnswer?->multipleOptions->contains('id', $option->id) ?? false)
                                        class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                    >

                                    <span class="text-sm text-gray-700">
                                        {{ $option->option_text }}
                                    </span>
                                </label>
                            @endforeach
                        </div>

                    @elseif($question->type === 'essay')
                        <textarea
                            name="answers[{{ $question->id }}]"
                            rows="5"
                            placeholder="Tuliskan jawaban kamu..."
                            class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >{{ $savedAnswer?->answer_text }}</textarea>
                    @endif
                </div>
            @endforeach

            <div class="flex justify-end">
                <button
                    type="submit"
                    class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700"
                >
                    Simpan Jawaban
                </button>
            </div>
        </form>
    @endif
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const timer = document.getElementById('quiz-timer');

        if (!timer) {
            return;
        }

        const display = document.getElementById('timer-display');
        const finishUrl = timer.dataset.finishUrl;
        let remaining = Number(timer.dataset.remaining);

        function renderTimer() {
            const minutes = Math.floor(remaining / 60);
            const seconds = remaining % 60;

            display.textContent =
                String(minutes).padStart(2, '0') + ':' +
                String(seconds).padStart(2, '0');

            if (remaining <= 300) {
                timer.classList.remove(
                    'border-indigo-200',
                    'bg-indigo-50'
                );

                timer.classList.add(
                    'border-red-200',
                    'bg-red-50'
                );

                display.classList.remove('text-indigo-900');
                display.classList.add('text-red-700');
            }
        }

        
        let isFinishing = false;

        function finishQuiz() {
            if (isFinishing) {
                return;
            }

            isFinishing = true;
            display.textContent = '00:00';

            const answerForm = document.getElementById('quiz-answer-form');

            if (!answerForm || !finishUrl) {
                isFinishing = false;
                alert('Gagal menyelesaikan kuis. Silakan hubungi pengajar.');
                return;
            }

            answerForm.action = finishUrl;

            const submitButton = answerForm.querySelector(
                'button[type="submit"]'
            );

            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = 'Menyelesaikan Kuis...';
            }

            answerForm.submit();
        }


        renderTimer();

        if (remaining <= 0) {
            finishQuiz();
            return;
        }

        const interval = setInterval(function () {
            remaining--;

            renderTimer();

            if (remaining <= 0) {
                clearInterval(interval);
                finishQuiz();
            }
        }, 1000);
    });
</script>
@endsection
