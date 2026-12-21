@extends('student.layouts.app')

@section('content')

<div class="space-y-6">

    {{-- Page Header --}}
    <div class="rounded-xl bg-white p-6 shadow-sm">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

            <div>
                <h1 class="text-2xl font-bold text-slate-800">
                    Notifications
                </h1>

                <p class="mt-1 text-sm text-slate-500">
                    Semua informasi dan aktivitas gamifikasi akunmu.
                </p>
            </div>

            @if (auth()->user()->unreadNotifications()->exists())
                <form
                    method="POST"
                    action="{{ route('student.notifications.read-all') }}"
                >
                    @csrf

                    <button
                        type="submit"
                        class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700"
                    >
                        Mark All as Read
                    </button>
                </form>
            @endif

        </div>

    </div>

    {{-- Notification List --}}
    <div class="overflow-hidden rounded-xl bg-white shadow-sm">

        @forelse ($notifications as $notification)

            @php
                $data = $notification->data;
            @endphp

            <div class="flex flex-col gap-4 border-b border-slate-100 p-5 transition hover:bg-slate-50 sm:flex-row sm:items-start
                {{ $notification->read_at ? '' : 'bg-indigo-50/40' }}">

                {{-- Icon --}}
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-2xl">
                    @switch($data['category'] ?? 'general')
                        @case('achievement')
                            🏆
                            @break

                        @case('reward')
                            🎁
                            @break

                        @case('collection')
                            📚
                            @break

                        @case('points')
                            ⭐
                            @break

                        @default
                            🔔
                    @endswitch
                </div>

                {{-- Content --}}
                <div class="min-w-0 flex-1">

                    <div class="flex flex-wrap items-center gap-2">

                        <h3 class="font-semibold text-slate-800">
                            {{ $data['title'] ?? 'Notification' }}
                        </h3>

                        @if (! $notification->read_at)
                            <span class="rounded-full bg-indigo-100 px-2 py-1 text-[10px] font-semibold text-indigo-700">
                                New
                            </span>
                        @endif

                    </div>

                    <p class="mt-1 text-sm leading-relaxed text-slate-600">
                        {{ $data['message'] ?? '' }}
                    </p>

                    <p class="mt-2 text-xs text-slate-400">
                        {{ $notification->created_at->format('d M Y, H:i') }}
                        ·
                        {{ $notification->created_at->diffForHumans() }}
                    </p>

                    @if (! $notification->read_at)
                        <form
                            method="POST"
                            action="{{ route('student.notifications.read', $notification->id) }}"
                            class="mt-3"
                        >
                            @csrf

                            <button
                                type="submit"
                                class="text-xs font-semibold text-indigo-600 hover:text-indigo-800"
                            >
                                Mark as read
                            </button>
                        </form>
                    @endif

                </div>

            </div>

        @empty

            <div class="p-12 text-center">

                <div class="text-5xl">🔔</div>

                <h3 class="mt-4 font-semibold text-slate-700">
                    No Notifications
                </h3>

                <p class="mt-1 text-sm text-slate-400">
                    Belum ada notifikasi untuk akunmu.
                </p>

            </div>

        @endforelse

    </div>

    {{-- Pagination --}}
    <div>
        {{ $notifications->links() }}
    </div>

</div>

@endsection
