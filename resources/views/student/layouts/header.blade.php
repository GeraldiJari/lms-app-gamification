<header class="sticky top-0 z-30 h-16 border-b border-slate-200 bg-white/95 backdrop-blur">

    <div class="flex h-full items-center justify-between px-4 sm:px-6 lg:px-8">

        {{-- Mobile Menu --}}
        <button
            type="button"
            class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-600 transition hover:bg-slate-100 lg:hidden"
        >
            <span class="text-xl">☰</span>
        </button>

        {{-- Header Context --}}
        <div class="hidden lg:block">
            <p class="text-sm font-medium text-slate-500">
                Learning Management System
            </p>
        </div>

        {{-- User Actions --}}
        <div class="flex items-center gap-3">

            {{-- Notification Dropdown --}}
            <div class="relative">

                @php
                    $currentUser = auth()->user();

                    $unreadCount = $currentUser
                        ->unreadNotifications()
                        ->count();

                    $recentNotifications = $currentUser
                        ->notifications()
                        ->latest()
                        ->take(5)
                        ->get();
                @endphp

                <details class="group">

                    <summary
                        class="relative flex h-10 w-10 cursor-pointer list-none items-center justify-center rounded-xl text-slate-600 transition hover:bg-slate-100 [&::-webkit-details-marker]:hidden"
                        aria-label="Notifications"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="h-6 w-6"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.7"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 0 0-4-5.7V5a2 2 0 1 0-4 0v.3A6 6 0 0 0 6 11v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 0 1-6 0"
                            />
                        </svg>

                        @if ($unreadCount > 0)
                            <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">
                                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                            </span>
                        @endif
                    </summary>

                    {{-- Dropdown Content --}}
                    <div class="absolute right-0 z-50 mt-3 w-[min(360px,calc(100vw-2rem))] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">

                        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">

                            <div>
                                <h3 class="font-semibold text-slate-800">
                                    Notifications
                                </h3>

                                <p class="text-xs text-slate-500">
                                    {{ $unreadCount }} unread
                                </p>
                            </div>

                            @if ($unreadCount > 0)
                                <form
                                    method="POST"
                                    action="{{ route('student.notifications.read-all') }}"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="text-xs font-medium text-indigo-600 hover:text-indigo-800"
                                    >
                                        Mark all as read
                                    </button>
                                </form>
                            @endif

                        </div>

                        <div class="max-h-96 overflow-y-auto">

                            @forelse ($recentNotifications as $notification)

                                @php
                                    $data = $notification->data;
                                @endphp

                                <div class="border-b border-slate-100 px-4 py-3 transition hover:bg-slate-50
                                    {{ $notification->read_at ? 'bg-white' : 'bg-indigo-50/50' }}">

                                    <div class="flex items-start gap-3">

                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-lg">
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

                                        <div class="min-w-0 flex-1">

                                            <div class="flex items-start justify-between gap-2">

                                                <p class="text-sm font-semibold text-slate-800">
                                                    {{ $data['title'] ?? 'Notification' }}
                                                </p>

                                                @if (! $notification->read_at)
                                                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-indigo-600"></span>
                                                @endif

                                            </div>

                                            <p class="mt-1 text-xs leading-relaxed text-slate-600">
                                                {{ $data['message'] ?? '' }}
                                            </p>

                                            <div class="mt-2 flex items-center justify-between gap-2">

                                                <span class="text-[11px] text-slate-400">
                                                    {{ $notification->created_at->diffForHumans() }}
                                                </span>

                                                @if (! $notification->read_at)
                                                    <form
                                                        method="POST"
                                                        action="{{ route('student.notifications.read', $notification->id) }}"
                                                    >
                                                        @csrf

                                                        <button
                                                            type="submit"
                                                            class="text-[11px] font-medium text-indigo-600 hover:text-indigo-800"
                                                        >
                                                            Mark as read
                                                        </button>
                                                    </form>
                                                @endif

                                                {{-- <a
                                                    href="{{ route('student.notifications.open', $notification->id) }}"
                                                    class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-800"
                                                >
                                                    Open
                                                </a> --}}

                                            </div>

                                        </div>

                                    </div>

                                </div>

                            @empty

                                <div class="px-4 py-10 text-center">

                                    <div class="text-3xl">🔔</div>

                                    <p class="mt-3 text-sm font-medium text-slate-700">
                                        No notifications yet
                                    </p>

                                    <p class="mt-1 text-xs text-slate-400">
                                        Notifikasi aktivitas gamifikasi akan muncul di sini.
                                    </p>

                                </div>

                            @endforelse

                        </div>

                        <a
                            href="{{ route('student.notifications.index') }}"
                            class="block border-t border-slate-100 px-4 py-3 text-center text-sm font-semibold text-indigo-600 transition hover:bg-indigo-50"
                        >
                            View All Notifications
                        </a>

                    </div>

                </details>

            </div>

            {{-- User Information --}}
            <div class="hidden text-right sm:block">

                <p class="text-sm font-semibold text-slate-800">
                    {{ $currentUser->name }}
                </p>

                <p class="text-xs text-slate-500">
                    Student
                </p>

            </div>

            {{-- User Avatar --}}
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-semibold text-slate-700">
                {{ strtoupper(substr($currentUser->name, 0, 1)) }}
            </div>

            {{-- Logout --}}
            <form
                method="POST"
                action="{{ route('logout') }}"
                class="hidden sm:block"
            >
                @csrf

                <button
                    type="submit"
                    class="rounded-lg px-3 py-2 text-sm font-medium text-red-500 transition hover:bg-red-50 hover:text-red-700"
                >
                    Logout
                </button>
            </form>

        </div>

    </div>

</header>
