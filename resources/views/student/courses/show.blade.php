@extends('student.layouts.app')

@section('content')
<div class="space-y-6 sm:space-y-8">
{{-- <div class="space-y-8"> --}}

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
            ],
        ]"
    />

    {{-- Course Header --}}
    <x-student.page-header
        :title="$course->name"
        :description="$course->description"
    />

    {{-- Course Progress --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">

        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-slate-500">
                    Course Progress
                </p>

                <p class="mt-1 text-2xl font-bold text-slate-800">
                    {{ $progress['percentage'] }}%
                </p>
            </div>

            <div class="text-right">
                <p class="text-sm text-slate-500">
                    {{ $progress['completed'] }}
                    / {{ $progress['total'] }} Aktivitas
                </p>

                <p class="text-xs text-slate-400">
                    selesai
                </p>
            </div>
        </div>

        <div class="mt-4 h-3 overflow-hidden rounded-full bg-slate-100">
            <div
                class="h-full rounded-full bg-blue-600 transition-all duration-500"
                style="width: {{ $progress['percentage'] }}%"
            ></div>
        </div>

        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">

            <div class="rounded-xl bg-slate-50 p-4">
                <p class="text-sm text-slate-500">Materi</p>
                <p class="mt-1 font-semibold text-slate-800">
                    {{ $progress['materials']['completed'] }}
                    / {{ $progress['materials']['total'] }}
                </p>
            </div>

            <div class="rounded-xl bg-slate-50 p-4">
                <p class="text-sm text-slate-500">Tugas</p>
                <p class="mt-1 font-semibold text-slate-800">
                    {{ $progress['assignments']['completed'] }}
                    / {{ $progress['assignments']['total'] }}
                </p>
            </div>

            <div class="rounded-xl bg-slate-50 p-4">
                <p class="text-sm text-slate-500">Kuis</p>
                <p class="mt-1 font-semibold text-slate-800">
                    {{ $progress['quizzes']['completed'] }}
                    / {{ $progress['quizzes']['total'] }}
                </p>
            </div>

        </div>

    </div>



    {{-- Learning Journey --}}
    <div>

        <x-student.section-title
            title="Learning Journey"
            description="Ikuti setiap pertemuan untuk menyelesaikan course."
        />


        <div class="space-y-4">

            @forelse($course->sessions as $session)

                <x-student.session-item
                    :session="$session"
                    :course="$course"
                    :number="$loop->iteration"
                    :completed-material-ids="$completedMaterialIds"
                />

            @empty

                <x-student.empty-state
                    title="Belum ada pertemuan"
                    description="Course ini belum memiliki pertemuan."
                />

            @endforelse

        </div>

    </div>

</div>

@endsection