@extends('student.layouts.app')

@section('content')

@php
    $customizationSlots = [
        'avatar' => [
            'label' => 'Avatar',
            'description' => 'Pilih gambar profil yang mewakili dirimu.',
            'icon' => '👤',
            'column' => 'equipped_avatar_id',
            'relation' => 'avatar',
        ],
        'frame' => [
            'label' => 'Frame',
            'description' => 'Pilih bingkai untuk memperindah profilmu.',
            'icon' => '🖼️',
            'column' => 'equipped_frame_id',
            'relation' => 'frame',
        ],
        'title' => [
            'label' => 'Title',
            'description' => 'Tampilkan gelar atau title milikmu.',
            'icon' => '🏷️',
            'column' => 'equipped_title_id',
            'relation' => 'title',
        ],
        'decoration' => [
            'label' => 'Decoration',
            'description' => 'Tambahkan dekorasi pada profilmu.',
            'icon' => '✨',
            'column' => 'equipped_decoration_id',
            'relation' => 'decoration',
        ],
    ];
@endphp

<div class="space-y-6">

    {{-- Profile Header --}}
    <div class="rounded-xl bg-white p-6 shadow-sm">

        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">

            {{-- Avatar Preview --}}
            <div class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-2xl border-4 border-indigo-100 bg-indigo-50">

                @if ($settings->avatar?->image_path)
                    <img
                        src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($settings->avatar->image_path) }}"
                        alt="Profile Avatar"
                        class="h-full w-full object-cover"
                    >
                @else
                    <span class="text-5xl">👤</span>
                @endif

            </div>

            <div class="min-w-0 flex-1">

                <h1 class="text-2xl font-bold text-gray-800">
                    {{ $user->name }}
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    {{ $user->email }}
                </p>

                <div class="mt-3 flex flex-wrap gap-2">

                    @if ($settings->title)
                        <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">
                            {{ $settings->title->metadata['text'] ?? $settings->title->name }}
                        </span>
                    @else
                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-500">
                            No Title Equipped
                        </span>
                    @endif

                    <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">
                        Student
                    </span>

                </div>

            </div>

        </div>

    </div>


    {{-- Profile Navigation --}}
    <div class="rounded-xl bg-white p-2 shadow-sm">
        <div class="flex flex-wrap gap-2">

            <a
                href="{{ route('student.profile.index', ['tab' => 'profile']) }}"
                class="rounded-lg px-5 py-3 text-sm font-semibold transition
                    {{ $tab === 'profile'
                        ? 'bg-indigo-600 text-white'
                        : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
            >
                <span class="mr-1">👤</span>
                Profile
            </a>

            <a
                href="{{ route('student.profile.index', ['tab' => 'collections']) }}"
                class="rounded-lg px-5 py-3 text-sm font-semibold transition
                    {{ $tab === 'collections'
                        ? 'bg-indigo-600 text-white'
                        : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}"
            >
                <span class="mr-1">🏆</span>
                Collection Sets
            </a>

        </div>
    </div>


    {{-- Success Notification --}}
    @if (session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- Error Notification --}}
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-semibold">Pengaturan profil gagal diperbarui.</p>

            <ul class="mt-2 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Profile Customization --}}
    @if ($tab === 'profile')
    <div class="rounded-xl bg-white p-6 shadow-sm">

        <div>
            <h2 class="text-xl font-bold text-gray-800">
                Customize Your Profile
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Atur tampilan profil menggunakan Reward yang telah kamu miliki.
            </p>
        </div>

        <div class="mt-6 space-y-6">

            @foreach ($customizationSlots as $slot => $config)

                @php
                    $equippedReward = $settings->{$config['relation']};
                    $ownedRewards = $rewards[$slot];
                @endphp

                <div class="rounded-xl border border-gray-200 p-5">

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">

                        {{-- Slot Information --}}
                        <div class="flex flex-1 items-start gap-3">

                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-2xl">
                                {{ $config['icon'] }}
                            </div>

                            <div>
                                <h3 class="font-semibold text-gray-800">
                                    {{ $config['label'] }}
                                </h3>

                                <p class="mt-1 text-sm text-gray-500">
                                    {{ $config['description'] }}
                                </p>
                            </div>

                        </div>

                        {{-- Current Equipped Item --}}
                        <div class="flex items-center gap-3 rounded-lg bg-gray-50 p-3 sm:min-w-52">

                            @if ($equippedReward?->image_path)
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($equippedReward->image_path) }}"
                                    alt="{{ $equippedReward->name }}"
                                    class="h-12 w-12 rounded-lg object-cover"
                                >
                            @else
                                <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-white text-xl">
                                    {{ $config['icon'] }}
                                </div>
                            @endif

                            <div class="min-w-0">
                                <p class="text-xs text-gray-400">
                                    Currently Equipped
                                </p>

                                <p class="truncate text-sm font-semibold text-gray-700">
                                    {{ $equippedReward?->name ?? 'None' }}
                                </p>
                            </div>

                        </div>

                    </div>

                    {{-- Customization Form --}}
                    <form
                        action="{{ route('student.profile.customization.update') }}"
                        method="POST"
                        class="mt-5 flex flex-col gap-3 sm:flex-row"
                    >
                        @csrf
                        @method('PATCH')

                        <input
                            type="hidden"
                            name="slot"
                            value="{{ $slot }}"
                        >

                        <select
                            name="reward_id"
                            class="w-full rounded-xl border border-gray-300 px-4 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">
                                No {{ $config['label'] }} (Unequip)
                            </option>

                            @foreach ($ownedRewards as $reward)
                                <option
                                    value="{{ $reward->id }}"
                                    @selected($equippedReward?->id === $reward->id)
                                >
                                    {{ $reward->name }}
                                    ({{ ucfirst($reward->rarity) }})
                                </option>
                            @endforeach

                        </select>

                        <button
                            type="submit"
                            class="shrink-0 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700"
                        >
                            Save Changes
                        </button>

                    </form>

                    {{-- Empty Inventory --}}
                    @if ($ownedRewards->isEmpty())
                        <p class="mt-3 text-xs text-gray-400">
                            Kamu belum memiliki {{ strtolower($config['label']) }}.
                            Selesaikan Achievement untuk mendapatkan Reward.
                        </p>
                    @else
                        <p class="mt-3 text-xs text-gray-400">
                            {{ $ownedRewards->count() }} item tersedia.
                        </p>
                    @endif

                </div>

            @endforeach

        </div>

    </div>
    {{-- Collection Sets --}}
    @elseif ($tab === 'collections')

    @if ($selectedCollectionSet)
        @include('student.profile.partials.collection-detail')
    @else 
        @include('student.profile.partials.collection-list')
    @endif

    @endif

</div>

@endsection
