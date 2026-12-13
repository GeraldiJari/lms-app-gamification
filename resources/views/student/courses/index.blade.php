@extends('student.layouts.app')

@section('content')

<div class="space-y-6">

    <div>

        <h1 class="text-3xl font-bold">
            My Courses
        </h1>
        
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

        <p class="text-gray-500">
            Daftar course yang kamu ikuti
        </p>

    </div>

    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">

        @forelse($courses as $course)

            <a
                href="{{ route('student.courses.show', $course) }}"
                class="block bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-lg transition duration-300"
            >

                <div class="p-6">

                    <div class="flex justify-between">

                        <h2 class="text-xl font-semibold">

                            {{ $course->name }}

                        </h2>

                        <span
                            class="bg-blue-100 text-blue-700 text-sm px-3 py-1 rounded-full">

                            {{ $course->sessions_count }} Session

                        </span>

                    </div>

                    <p class="text-gray-500 mt-4">

                        {{ Str::limit($course->description,100) }}

                    </p>


<div class="mt-5">

    <div class="mb-2 flex items-center justify-between">
        <span class="text-sm font-medium text-slate-600">
            Learning Progress
        </span>

        <span class="text-sm font-semibold text-slate-800">
            {{ $course->learning_progress['percentage'] }}%
        </span>
    </div>

    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
        <div
            class="h-full rounded-full bg-blue-600 transition-all duration-500"
            style="width: {{ $course->learning_progress['percentage'] }}%"
        ></div>
    </div>

    <p class="mt-2 text-xs text-slate-500">
        {{ $course->learning_progress['completed'] }}
        dari {{ $course->learning_progress['total'] }}
        aktivitas selesai
    </p>

</div>


                </div>

            </a>

        @empty

            <div
                class="bg-white rounded-xl shadow-sm p-6">

                Belum ada course.

            </div>

        @endforelse

    </div>

</div>

@endsection