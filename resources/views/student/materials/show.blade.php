@extends('student.layouts.app')

@section('content')

@php
    $isCompleted = \App\Models\MaterialProgress::where('user_id', auth()->id())
        ->where('material_id', $material->id)
        ->whereNotNull('completed_at')
        ->exists();
@endphp

<div class="space-y-6 sm:space-y-8">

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
                'url' => route('student.courses.show', $course),
            ],
            [
                'label' => $session->title,
                'url' => route('student.sessions.show', [
                    'course' => $course,
                    'session' => $session,
                ]),
            ],
            [
                'label' => $material->title,
            ],
        ]"
    />


    <article
        class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8 lg:p-10"
    >

        <header class="mb-8 border-b border-slate-100 pb-6">

            <div class="mb-3">
                <span
                    class="inline-flex rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700"
                >
                    Material
                </span>
            </div>

            <h1 class="text-2xl font-bold tracking-tight text-slate-800 sm:text-3xl">
                {{ $material->title }}
            </h1>

        </header>

        {{-- Material Content --}}
        <div class="space-y-8">

            @foreach ($material->content ?? [] as $block)

                @switch($block['type'] ?? null)

                    @case('text')
                        <x-student.material.text :block="$block" />
                        @break

                    @case('image')
                        <x-student.material.image :block="$block" />
                        @break

                    @case('video')
                        <x-student.material.video :block="$block" />
                        @break

                    @case('link')
                        <x-student.material.link :block="$block" />
                        @break

                    @case('file')
                        <x-student.material.file :block="$block" />
                        @break

                @endswitch

            @endforeach

        </div>


        {{-- Completion --}}
        <div class="mt-10 border-t border-slate-100 pt-6">

            @if ($isCompleted)
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">

                    <div class="flex items-center gap-2 text-sm font-medium text-green-600">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-green-50">
                            ✓
                        </span>

                        <span>Materi selesai</span>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('student.materials.uncomplete', [
                            'course' => $course,
                            'session' => $session,
                            'material' => $material,
                        ]) }}"
                    >
                        @csrf

                        <button
                            type="submit"
                            class="text-sm font-medium text-slate-500 transition hover:text-red-600"
                        >
                            Batalkan selesai
                        </button>
                    </form>

                </div>
            @else
                <form
                    method="POST"
                    action="{{ route('student.materials.complete', [
                        'course' => $course,
                        'session' => $session,
                        'material' => $material,
                    ]) }}"
                >
                    @csrf

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700"
                    >
                        Tandai sebagai selesai
                    </button>
                </form>
            @endif

        </div>

        {{-- Material Navigation --}}
        <div class="mt-6 border-t border-slate-100 pt-6">

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">

                {{-- Previous --}}
                @if ($previousMaterial)
                    <a
                        href="{{ route('student.materials.show', [
                            'course' => $course,
                            'session' => $session,
                            'material' => $previousMaterial,
                        ]) }}"
                        class="group rounded-xl border border-slate-200 bg-white p-4 transition hover:border-blue-300 hover:shadow-sm"
                    >
                        <p class="text-xs font-medium text-slate-500">
                            ← Materi Sebelumnya
                        </p>

                        <p class="mt-1 font-semibold text-slate-800 transition group-hover:text-blue-600">
                            {{ $previousMaterial->title }}
                        </p>
                    </a>
                @else
                    <div></div>
                @endif


                {{-- Next --}}
                @if ($nextMaterial)
                    <a
                        href="{{ route('student.materials.show', [
                            'course' => $course,
                            'session' => $session,
                            'material' => $nextMaterial,
                        ]) }}"
                        class="group rounded-xl border border-slate-200 bg-white p-4 text-left transition hover:border-blue-300 hover:shadow-sm sm:text-right"
                    >
                        <p class="text-xs font-medium text-slate-500">
                            Materi Berikutnya →
                        </p>

                        <p class="mt-1 font-semibold text-slate-800 transition group-hover:text-blue-600">
                            {{ $nextMaterial->title }}
                        </p>
                    </a>
                @endif

            </div>

        </div>

    </article>

</div>

@endsection