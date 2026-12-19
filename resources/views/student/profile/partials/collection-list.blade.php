<div class="rounded-xl bg-white p-6 shadow-sm space-y-6">

    <div>
        <h2 class="text-xl font-bold text-gray-800">
            Collection Sets
        </h2>
        <p class="mt-1 text-sm text-gray-500">
            Kumpulkan item dan selesaikan koleksi untuk memperoleh hadiah.
        </p>
    </div>

    @if ($collections->isEmpty())
        <div class="rounded-xl border border-gray-200 p-8 text-center">
            <p class="font-semibold text-gray-700">
                Belum ada Collection Set.
            </p>
            <p class="mt-2 text-sm text-gray-500">
                Collection Set akan muncul di sini ketika tersedia.
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">

            @foreach ($collections as $item)
                @php
                    $set = $item['collection_set'];
                @endphp

                <a
                    href="{{ route('student.profile.index', [
                        'tab' => 'collections',
                        'collection' => $set->id,
                    ]) }}"
                    class="group overflow-hidden rounded-xl border border-gray-200 transition hover:shadow-md"
                >

                    <div class="aspect-video bg-gray-100">
                        @if ($set->image_path)
                            <img
                                src="{{ Storage::disk('public')->url($set->image_path) }}"
                                alt="{{ $set->name }}"
                                class="h-full w-full object-cover"
                            >
                        @else
                            <div class="flex h-full items-center justify-center text-gray-400">
                                No Image
                            </div>
                        @endif
                    </div>

                    <div class="space-y-4 p-5">

                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-gray-800 group-hover:text-indigo-600">
                                    {{ $set->name }}
                                </h3>

                                <p class="mt-1 text-xs capitalize text-gray-500">
                                    {{ $set->rarity }}
                                </p>
                            </div>

                            @if ($item['is_completed'])
                                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                    Completed
                                </span>
                            @endif
                        </div>

                        <p class="text-sm text-gray-500 line-clamp-2">
                            {{ $set->description ?: 'Tidak ada deskripsi.' }}
                        </p>

                        <div>
                            <div class="mb-2 flex justify-between text-xs">
                                <span class="text-gray-500">Progress</span>
                                <span class="font-semibold text-gray-700">
                                    {{ $item['owned_count'] }}/{{ $item['total_items'] }}
                                </span>
                            </div>

                            <div class="h-2 overflow-hidden rounded-full bg-gray-100">
                                <div
                                    class="h-full rounded-full bg-indigo-600"
                                    style="width: {{ $item['percentage'] }}%"
                                ></div>
                            </div>
                        </div>

                        <div class="border-t border-gray-100 pt-3 text-sm font-semibold text-indigo-600">
                            View Collection →
                        </div>

                    </div>
                </a>
            @endforeach

        </div>
    @endif

</div>
