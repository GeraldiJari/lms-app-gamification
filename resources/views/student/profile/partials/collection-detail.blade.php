<div class="space-y-6">

    <a
        href="{{ route('student.profile.index', ['tab' => 'collections']) }}"
        class="inline-flex items-center gap-2 text-sm font-medium text-indigo-600 hover:underline"
    >
        ← Back to Collection Sets
    </a>

    <div class="rounded-xl bg-white p-6 shadow-sm space-y-5">

        @if ($selectedCollectionSet->image_path)
            <img
                src="{{ Storage::disk('public')->url($selectedCollectionSet->image_path) }}"
                alt="{{ $selectedCollectionSet->name }}"
                class="h-48 w-full rounded-xl object-cover"
            >
        @endif

        <div>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-2xl font-bold text-gray-800">
                    {{ $selectedCollectionSet->name }}
                </h2>

                @if ($progress['is_completed'])
                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                        Completed
                    </span>
                @endif
            </div>

            <p class="mt-2 text-sm text-gray-500">
                {{ $selectedCollectionSet->description ?: 'Tidak ada deskripsi.' }}
            </p>
        </div>

        <div class="space-y-2">
            <div class="flex justify-between text-sm">
                <span class="font-medium text-gray-600">Progress</span>
                <span class="font-semibold text-gray-800">
                    {{ $progress['owned_count'] }}/{{ $progress['total_items'] }}
                    Items
                </span>
            </div>

            <div class="h-3 overflow-hidden rounded-full bg-gray-100">
                <div
                    class="h-full rounded-full bg-indigo-600"
                    style="width: {{ $progress['percentage'] }}%"
                ></div>
            </div>

            <p class="text-right text-xs text-gray-500">
                {{ $progress['percentage'] }}%
            </p>
        </div>

    </div>

    {{-- Collection Items --}}
    <div class="rounded-xl bg-white p-6 shadow-sm space-y-5">

        <div>
            <h3 class="text-lg font-bold text-gray-800">
                Collection Items
            </h3>
            <p class="text-sm text-gray-500">
                Kumpulkan seluruh item berikut.
            </p>
        </div>

        <div class="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">

            @foreach ($progress['items'] as $item)
                @php
                    $owned = $progress['owned_items']->contains('id', $item->id);
                    $reward = $item->reward;
                @endphp

                <div class="overflow-hidden rounded-xl border {{ $owned ? 'border-green-200 bg-green-50' : 'border-gray-200' }}">

                    <div class="aspect-square bg-gray-100">
                        @if ($reward?->image_path)
                            <img
                                src="{{ Storage::disk('public')->url($reward->image_path) }}"
                                alt="{{ $reward->name }}"
                                class="h-full w-full object-cover"
                            >
                        @else
                            <div class="flex h-full items-center justify-center text-xs text-gray-400">
                                No Image
                            </div>
                        @endif
                    </div>

                    <div class="space-y-2 p-3">
                        <h4 class="truncate text-sm font-semibold text-gray-800">
                            {{ $reward?->name ?? 'Reward tidak tersedia' }}
                        </h4>

                        <p class="text-xs capitalize text-gray-500">
                            {{ $reward?->type ?? '-' }}
                        </p>

                        @if ($owned)
                            <span class="inline-block rounded-full bg-green-100 px-2 py-1 text-xs font-semibold text-green-700">
                                ✓ Owned
                            </span>
                        @else
                            <span class="inline-block rounded-full bg-gray-100 px-2 py-1 text-xs text-gray-600">
                                Not Owned
                            </span>
                        @endif
                    </div>

                </div>
            @endforeach

        </div>
    </div>

    {{-- Completion Rewards --}}
    <div class="rounded-xl bg-white p-6 shadow-sm space-y-5">

        <div>
            <h3 class="text-lg font-bold text-gray-800">
                Completion Rewards
            </h3>
            <p class="text-sm text-gray-500">
                Hadiah setelah seluruh item berhasil dikumpulkan.
            </p>
        </div>

        <div class="grid gap-3 md:grid-cols-2">

            @forelse ($selectedCollectionSet->completionRewards as $reward)
                <div class="flex items-center gap-4 rounded-xl border border-gray-200 p-4">

                    @if ($reward->type === 'points')
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-100 font-bold text-amber-700">
                            XP
                        </div>

                        <div>
                            <h4 class="font-semibold text-gray-800">
                                {{ number_format(data_get($reward->reward_data, 'amount', 0)) }} Points
                            </h4>
                            <p class="text-xs text-gray-500">Points Reward</p>
                        </div>
                    @else
                        @if ($reward->reward?->image_path)
                            <img
                                src="{{ Storage::disk('public')->url($reward->reward->image_path) }}"
                                alt="{{ $reward->reward->name }}"
                                class="h-12 w-12 rounded-lg object-cover"
                            >
                        @else
                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                ★
                            </div>
                        @endif

                        <div>
                            <h4 class="font-semibold text-gray-800">
                                {{ $reward->reward?->name ?? 'Item tidak tersedia' }}
                            </h4>
                            <p class="text-xs text-gray-500">Item Reward</p>
                        </div>
                    @endif

                </div>
            @empty
                <p class="text-sm text-gray-500">
                    Belum ada Completion Rewards.
                </p>
            @endforelse

        </div>

    </div>

</div>
