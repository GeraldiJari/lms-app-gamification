@extends('student.layouts.app')

@section('content')

<div class="space-y-6">

    <div class="bg-white rounded-xl shadow-sm p-6">

        <h1 class="text-3xl font-bold">
            Halo, {{ auth()->user()->name }} 👋
        </h1>

        <p class="text-gray-500 mt-2">
            Selamat datang kembali di LMS.
        </p>

    </div>



{{-- Gamification Overview --}}
<div class="grid gap-6 md:grid-cols-2">

    {{-- Total Points --}}
    <div class="rounded-xl bg-gradient-to-br from-indigo-600 to-blue-700 p-6 text-white shadow-sm">
        <p class="text-sm font-medium text-indigo-100">Total Points</p>

        <h2 class="mt-2 text-4xl font-bold">
            {{ number_format($gamification['total_points']) }}
        </h2>

        <p class="mt-2 text-sm text-indigo-100">
            Terus belajar dan kumpulkan poin!
        </p>
    </div>

    {{-- Earned Achievements --}}
    <div class="rounded-xl bg-white p-6 shadow-sm">
        <p class="text-sm font-medium text-gray-500">
            Achievements Earned
        </p>

        <h2 class="mt-2 text-4xl font-bold text-gray-800">
            {{ $gamification['achievement_count'] }}
        </h2>

        <p class="mt-2 text-sm text-gray-500">
            Pencapaian yang sudah kamu dapatkan.
        </p>
    </div>

</div>

{{-- Achievement Collection --}}
<div class="rounded-xl bg-white p-6 shadow-sm">

    <div class="flex items-center justify-between">
        <h2 class="text-xl font-bold text-gray-800">
            My Achievements
        </h2>

        <span class="text-sm text-gray-500">
            {{ $gamification['achievement_count'] }} achievements
        </span>
    </div>

    @if ($gamification['earned_achievements']->isNotEmpty())

        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">

            @foreach ($gamification['earned_achievements'] as $userAchievement)

                @php
                    $achievement = $userAchievement->achievement;
                @endphp

                <div class="rounded-xl border border-gray-200 p-4">

                    <div class="flex h-20 w-20 items-center justify-center overflow-hidden rounded-xl bg-gray-50">

                        @if ($achievement->image_path)
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($achievement->image_path) }}"
                                alt="{{ $achievement->name }}"
                                class="h-full w-full object-contain p-2"
                            >
                        @elseif ($achievement->icon)
                            <span class="text-4xl">
                                {{ $achievement->icon }}
                            </span>
                        @else
                            <span class="text-4xl">🏆</span>
                        @endif

                    </div>

                    <h3 class="mt-3 font-semibold text-gray-800">
                        {{ $achievement->name }}
                    </h3>

                    <span class="mt-2 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                        {{ match ($achievement->rarity) {
                            'common' => 'bg-gray-100 text-gray-600',
                            'rare' => 'bg-blue-100 text-blue-700',
                            'epic' => 'bg-purple-100 text-purple-700',
                            'legendary' => 'bg-amber-100 text-amber-700',
                            default => 'bg-gray-100 text-gray-600',
                        } }}">
                        {{ ucfirst($achievement->rarity) }}
                    </span>

                    <p class="mt-1 text-sm text-gray-500">
                        {{ $achievement->description ?? 'Achievement pencapaian siswa.' }}
                    </p>

                    <p class="mt-3 text-xs text-gray-400">
                        Diperoleh:
                        {{ $userAchievement->completed_at?->format('d M Y') ?? '-' }}
                    </p>

                </div>

            @endforeach

        </div>

    @else

        <div class="mt-5 rounded-xl border border-dashed border-gray-300 p-6 text-center">
            <div class="text-4xl">🎯</div>

            <p class="mt-3 font-medium text-gray-700">
                Belum ada Achievement.
            </p>

            <p class="mt-1 text-sm text-gray-500">
                Selesaikan materi, tugas, dan kuis untuk mendapatkan Achievement pertamamu.
            </p>
        </div>

    @endif

</div>

{{-- Next Achievements --}}
@if ($gamification['next_achievements']->isNotEmpty())

    <div class="rounded-xl bg-white p-6 shadow-sm">

        <h2 class="text-lg font-bold text-gray-800">
            Next Achievements
        </h2>

        <div class="mt-4 grid gap-4 md:grid-cols-2">

            @foreach ($gamification['next_achievements'] as $achievement)

                @php
                    $progress = $achievement->userAchievements->first();
                    $criteria = $achievement->criteria ?? [];
                    $progressData = $progress?->progress ?? [];
                @endphp

                <div class="rounded-xl border border-gray-200 p-4">

                    <div class="flex items-start gap-4">

                        <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-gray-50">

                            @if ($achievement->image_path)
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($achievement->image_path) }}"
                                    alt="{{ $achievement->name }}"
                                    class="h-full w-full object-contain p-2"
                                >
                            @elseif ($achievement->icon)
                                <span class="text-4xl">
                                    {{ $achievement->icon }}
                                </span>
                            @else
                                <span class="text-4xl">🏆</span>
                            @endif

                        </div>

                        <div class="min-w-0 flex-1">

                            <h3 class="font-semibold text-gray-800">
                                {{ $achievement->name }}
                            </h3>

                            <p class="mt-1 text-sm text-gray-500">
                                {{ $achievement->description ?? 'Achievement pencapaian siswa.' }}
                            </p>

                            <span class="mt-2 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold
                                {{ match ($achievement->rarity) {
                                    'common' => 'bg-gray-100 text-gray-600',
                                    'rare' => 'bg-blue-100 text-blue-700',
                                    'epic' => 'bg-purple-100 text-purple-700',
                                    'legendary' => 'bg-amber-100 text-amber-700',
                                    default => 'bg-gray-100 text-gray-600',
                                } }}">
                                {{ ucfirst($achievement->rarity) }}
                            </span>

                        </div>

                    </div>

                    @if (!empty($criteria))

                        <div class="mt-4 space-y-3">

                            @foreach ($criteria as $key => $target)

                                @php
                                    $current = (int) ($progressData[$key] ?? 0);
                                    $target = (int) $target;
                                    $percentage = $target > 0
                                        ? min(100, ($current / $target) * 100)
                                        : 0;
                                @endphp

                                <div>
                                    <div class="mb-1 flex justify-between text-xs text-gray-500">
                                        <span>{{ ucwords(str_replace('_', ' ', $key)) }}</span>
                                        <span>{{ $current }} / {{ $target }}</span>
                                    </div>

                                    <div class="h-2 overflow-hidden rounded-full bg-gray-100">
                                        <div
                                            class="h-full rounded-full bg-indigo-600"
                                            style="width: {{ $percentage }}%"
                                        ></div>
                                    </div>
                                </div>

                            @endforeach

                        </div>

                    @else

                        <p class="mt-4 text-sm text-gray-500">
                            Achievement ini diberikan secara khusus.
                        </p>

                    @endif

                </div>

            @endforeach

        </div>

    </div>

@endif


    {{-- Join Course --}}
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-xl font-bold">
            Gabung Kelas
        </h2>

        <p class="text-gray-500 mt-2">
            Masukkan kode kelas yang diberikan oleh guru.
        </p>

        <form
            action="{{ route('student.courses.join') }}"
            method="POST"
            class="mt-4 flex flex-col sm:flex-row gap-3"
        >
            @csrf

            <input
                type="text"
                name="join_code"
                value="{{ old('join_code') }}"
                placeholder="Contoh: AB12CD34"
                maxlength="12"
                required
                class="w-full rounded-xl border border-slate-300 px-4 py-3 uppercase focus:border-blue-500 focus:ring-blue-500"
            >

            <button
                type="submit"
                class="shrink-0 rounded-xl bg-blue-600 px-5 py-3 font-semibold text-white hover:bg-blue-700"
            >
                Gabung Kelas
            </button>
        </form>

        @error('join_code')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
    
    {{-- Statistics Card --}}
    <div class="grid gap-6 md:grid-cols-3">

        <div class="rounded-xl bg-white p-6 shadow-sm">
            <p class="text-gray-500">Course</p>

            <h2 class="mt-2 text-3xl font-bold">
                {{ $courses->count() }}
            </h2>
        </div>

        <div class="rounded-xl bg-white p-6 shadow-sm">
            <p class="text-gray-500">Assignment</p>

            <h2 class="mt-2 text-3xl font-bold">
                {{ $summary['assignments']['completed'] }}
                / {{ $summary['assignments']['total'] }}
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Tugas dikumpulkan
            </p>
        </div>

        <div class="rounded-xl bg-white p-6 shadow-sm">
            <p class="text-gray-500">Quiz</p>

            <h2 class="mt-2 text-3xl font-bold">
                {{ $summary['quizzes']['completed'] }}
                / {{ $summary['quizzes']['total'] }}
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Kuis diselesaikan
            </p>
        </div>

    </div>


    {{--  Preview Courses --}}
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-xl font-bold mb-5">
            My Courses
        </h2>

        <div class="space-y-3">

            @forelse($courses as $course)

                <div class="flex justify-between items-center">

                    <h2 class="text-xl font-semibold">
                        {{ $course->name }}
                    </h2>

                    <span class="bg-blue-100 text-blue-600 px-3 py-1 rounded-full text-sm">
                        {{ $course->sessions_count }} Session
                    </span>

                </div>

                <p class="text-gray-500 mt-4">
                    {{ Str::limit($course->description,100) }}
                </p>

                
                <div class="mt-4">

                    <div class="mb-2 flex items-center justify-between">
                        <span class="text-sm font-medium text-gray-600">
                            Learning Progress
                        </span>

                        <span class="text-sm font-semibold text-gray-800">
                            {{ $course->learning_progress['percentage'] }}%
                        </span>
                    </div>

                    <div class="h-2 overflow-hidden rounded-full bg-gray-100">
                        <div
                            class="h-full rounded-full bg-blue-600"
                            style="width: {{ $course->learning_progress['percentage'] }}%"
                        ></div>
                    </div>

                </div>


                <div class="mt-6">

                    <a
                        href="{{ route('student.courses.show',$course) }}"
                        class="inline-flex items-center bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-xl">

                        Buka Course →

                    </a>

                </div>

            @empty

                <p class="text-gray-500">

                    Belum ada course.

                </p>

            @endforelse

        </div>

    </div>
    

</div>

@endsection