
@extends('student.layouts.app')

@section('content')


@if (session('success') || $errors->any())
    <div
        id="assignment-toast"
        role="alert"
        class="fixed right-4 top-4 z-50 w-[calc(100%-2rem)] max-w-sm rounded-2xl border p-4 shadow-xl
            {{ session('success')
                ? 'border-green-200 bg-white text-green-800'
                : 'border-red-200 bg-white text-red-800' }}"
    >
        <div class="flex items-start gap-3">
            <div class="min-w-0 flex-1">
                @if (session('success'))
                    <p class="font-semibold">Berhasil</p>
                    <p class="mt-1 text-sm">{{ session('success') }}</p>
                @else
                    <p class="font-semibold">Pengumpulan gagal</p>
                    <ul class="mt-1 list-inside list-disc space-y-1 text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <button
                type="button"
                id="assignment-toast-close"
                aria-label="Tutup notifikasi"
                class="shrink-0 rounded-lg p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-800"
            >
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="2" d="M6 6l12 12M18 6L6 18"/>
                </svg>
            </button>
        </div>
    </div>

    <script>
        (() => {
            const toast = document.getElementById('assignment-toast');
            const closeButton = document.getElementById('assignment-toast-close');

            if (!toast || !closeButton) return;

            const hideToast = () => toast.remove();

            closeButton.addEventListener('click', hideToast);

            window.setTimeout(hideToast, {{ session('success') ? 5000 : 8000 }});
        })();
    </script>
@endif

@php
    $timezone = 'Asia/Jakarta';

    $deadline = $assignment->deadline
        ? \Carbon\Carbon::parse($assignment->deadline, $timezone)
            ->timezone($timezone)
        : null;

    $now = now($timezone);

    $deadlinePassed = $deadline && $now->greaterThan($deadline);
@endphp


<div class="mx-auto max-w-6xl space-y-6 sm:space-y-8">

    {{-- Breadcrumb --}}
    <x-student.breadcrumb
        :items="[
            [
                'label' => 'Dashboard',
                'url' => route('student.dashboard'),
            ],
            [
                'label' => 'My Courses',
                'url' => route('student.courses'),
            ],
            [
                'label' => $course->name,
                'url' => route('student.courses.show', [
                    'course' => $course,
                ]),
            ],
            [
                'label' => $session->title,
                'url' => route('student.sessions.show', [
                    'course' => $course,
                    'session' => $session,
                ]),
            ],
            [
                'label' => $assignment->title,
            ],
        ]"
    />

    {{-- Assignment Hero --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-blue-950 p-6 text-white shadow-lg sm:p-8">

        <div class="absolute -right-12 -top-12 h-48 w-48 rounded-full bg-blue-500/10 blur-3xl"></div>

        <div class="relative">

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-medium text-blue-100">
                    <span class="h-2 w-2 rounded-full bg-blue-400"></span>
                    Assignment
                </span>

                <span class="text-xs text-slate-300">
                    {{ $course->name }}
                </span>
            </div>

            <h1 class="mt-5 max-w-3xl break-words text-2xl font-bold tracking-tight sm:text-3xl lg:text-4xl">
                {{ $assignment->title }}
            </h1>

            <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-300 sm:text-base">
                Selesaikan tugas sesuai instruksi dan perhatikan batas waktu pengumpulan.
            </p>

            <div class="mt-6 flex flex-wrap items-center gap-3 text-sm">

                <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 text-slate-100">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v6l4 2m6-2a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z"/>
                    </svg>
                    {{ $deadline ? $deadline->format('d M Y, H:i') : 'Tanpa deadline' }}
                </span>

                <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2 text-slate-100">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                    </svg>
                    {{ $session->title }}
                </span>

            </div>

        </div>
    </section>

    {{-- Main Content --}}
    <div class="mx-auto max-w-6xl space-y-6">

        {{-- Instructions --}}
        <div class="space-y-6 lg:col-span-2">

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">

                <div class="flex items-start gap-3">

                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>
                        </svg>
                    </div>

                    <div class="min-w-0">
                        <h2 class="text-lg font-bold text-slate-800">
                            Instruksi Tugas
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Baca instruksi berikut sebelum mengerjakan.
                        </p>
                    </div>

                </div>

                <div class="mt-6 border-t border-slate-100 pt-5">

                    @if ($assignment->description)
                        <div class="whitespace-pre-line break-words text-sm leading-7 text-slate-600 sm:text-base">
                            {{ $assignment->description }}
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center">
                            <p class="font-medium text-slate-700">
                                Belum ada instruksi tugas
                            </p>

                            <p class="mt-1 text-sm text-slate-500">
                                Silakan periksa kembali nanti.
                            </p>
                        </div>
                    @endif

                </div>

            </section>


            {{-- Submission Status and Form --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">

                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M12 16V4m0 0L7 9m5-5 5 5M5 14v5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-5"/>
                        </svg>
                    </div>

                    <div class="min-w-0">
                        <h2 class="text-lg font-bold text-slate-800">
                            Pengumpulan Tugas
                        </h2>

                        <p class="mt-1 text-sm leading-6 text-slate-500">
                            @if ($submission)
                                Berikut informasi file tugas yang terakhir kamu kirim.
                            @else
                                Unggah file tugas yang telah kamu kerjakan.
                            @endif
                        </p>
                    </div>
                </div>

                {{-- Success Message --}}
                @if (session('success'))
                    <div class="mt-5 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
                        {{ session('success') }}
                    </div>
                @endif

                {{-- Validation Errors --}}
                @if ($errors->any())
                    <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        <p class="font-semibold">Pengumpulan gagal:</p>

                        <ul class="mt-2 list-inside list-disc space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($submission)
                    
                    @php
                        $submittedAt = $submission->submitted_at
                            ? \Carbon\Carbon::parse($submission->submitted_at, $timezone)
                                ->timezone($timezone)
                            : null;

                        $submittedLate = $deadline && $submittedAt
                            && $submittedAt->greaterThan($deadline);

                        $isGraded = ! is_null($submission->score);
                    @endphp

                    {{-- Existing Submission --}}
                    <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:p-5">

                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white text-blue-600 shadow-sm ring-1 ring-slate-200">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z M14 2v6h6 M8 13h8 M8 17h8"/>
                                </svg>
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="break-all font-semibold text-slate-800">
                                    {{ $submission->original_filename ?: basename($submission->file_path) }}
                                </p>

                                <p class="mt-1 text-sm text-slate-500">
                                    File tugas terakhir
                                </p>
                            </div>

                            <span class="inline-flex w-fit items-center gap-2 rounded-full bg-green-100 px-3 py-1.5 text-xs font-semibold text-green-700">
                                <span class="h-2 w-2 rounded-full bg-green-500"></span>
                                Terkirim
                            </span>
                        </div>

                        <div class="mt-5 grid gap-4 border-t border-slate-200 pt-5 sm:grid-cols-2">

                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Waktu pengumpulan terakhir
                                </p>

                                <p class="mt-1 text-sm font-semibold text-slate-800">
                                    {{ $submittedAt?->format('d M Y, H:i') ?? 'Tidak tersedia' }}
                                    @if ($submittedAt)
                                        WIB
                                    @endif
                                </p>
                            </div>

                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Status pengumpulan
                                </p>

                                <p class="mt-1 text-sm font-semibold {{ $submittedLate ? 'text-amber-700' : 'text-green-700' }}">
                                    {{ $status }}
                                </p>
                            </div>

                            <div class="sm:col-span-2">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Status penilaian
                                </p>

                                <p class="mt-1 text-sm font-semibold text-slate-800">
                                    {{ $isGraded ? 'Sudah dinilai' : 'Menunggu penilaian' }}
                                </p>

                                @if ($isGraded)
                                    <p class="mt-1 text-sm text-slate-600">
                                        Nilai:
                                        <span class="font-bold">{{ $submission->score }}</span>
                                    </p>
                                @endif
                            </div>

                        </div>
                    </div>

                    {{-- Replace File --}}
                    @if ($deadlinePassed)

                        <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4">
                            <p class="font-semibold text-amber-800">
                                Batas pengumpulan telah lewat
                            </p>

                            <p class="mt-1 text-sm leading-6 text-amber-700">
                                File tidak dapat diganti melalui halaman ini setelah deadline.
                            </p>
                        </div>

                    @else

                        <div class="mt-6">
                            <h3 class="font-semibold text-slate-800">
                                Ganti File Tugas
                            </h3>

                            <p class="mt-1 text-sm leading-6 text-slate-500">
                                Pilih file baru jika ingin memperbaiki tugas.
                                File sebelumnya akan digantikan setelah file baru berhasil disimpan.
                            </p>

                            <form
                                action="{{ route('student.assignments.submit', [
                                    'course' => $course,
                                    'session' => $session,
                                    'assignment' => $assignment,
                                ]) }}"
                                method="POST"
                                enctype="multipart/form-data"
                                class="mt-4 space-y-4"
                            >
                                @csrf

                                <div>
                                    <label for="file" class="mb-2 block text-sm font-semibold text-slate-700">
                                        File pengganti
                                    </label>

                                    <input
                                        type="file"
                                        id="file"
                                        name="file"
                                        accept=".pdf,.doc,.docx,.zip"
                                        required
                                        class="block w-full cursor-pointer rounded-xl border border-slate-300 bg-white text-sm text-slate-600
                                            file:mr-4 file:border-0 file:bg-blue-50 file:px-4 file:py-3
                                            file:font-semibold file:text-blue-700 hover:file:bg-blue-100
                                            focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    >
                                </div>

                                <button
                                    type="submit"
                                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-3
                                        text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700
                                        focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                                >
                                    Ganti File Tugas
                                </button>
                            </form>
                        </div>

                    @endif

                @else

                    {{-- First Submission --}}
                    <form
                        action="{{ route('student.assignments.submit', [
                            'course' => $course,
                            'session' => $session,
                            'assignment' => $assignment,
                        ]) }}"
                        method="POST"
                        enctype="multipart/form-data"
                        class="mt-6 space-y-5"
                    >
                        @csrf

                        <div>
                            <label for="file" class="mb-2 block text-sm font-semibold text-slate-700">
                                File Tugas
                            </label>

                            <input
                                type="file"
                                id="file"
                                name="file"
                                accept=".pdf,.doc,.docx,.zip"
                                required
                                class="block w-full cursor-pointer rounded-xl border border-slate-300 bg-white text-sm text-slate-600
                                    file:mr-4 file:border-0 file:bg-blue-50 file:px-4 file:py-3
                                    file:font-semibold file:text-blue-700 hover:file:bg-blue-100
                                    focus:outline-none focus:ring-2 focus:ring-blue-500"
                            >

                            <p class="mt-2 text-xs leading-5 text-slate-500">
                                Format: PDF, DOC, DOCX, atau ZIP. Ukuran maksimal 10 MB.
                            </p>
                        </div>

                        <button
                            type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-3
                                text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700
                                focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                        >
                            Kirim Tugas
                            <span aria-hidden="true">&rarr;</span>
                        </button>
                    </form>

                @endif

            </section>



        </div>

    </div>

</div>

@endsection
