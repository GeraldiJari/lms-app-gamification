@extends('student.layouts.app')

@section('content')
<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-900">
            Collection Sets
        </h1>
        <p class="mt-1 text-sm text-gray-500">
            Kumpulkan berbagai item dan selesaikan koleksi untuk memperoleh hadiah.
        </p>
    </div>

    @if ($collections->isEmpty())
        <div class="rounded-xl border border-gray-200 bg-white p-8 text-center">
            <h2 class="font-semibold text-gray-800">
                Belum ada Collection Set
            </h2>
            <p class="mt-2 text-sm text-gray-500">
                Collection Set baru akan muncul di sini ketika tersedia.
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">

            @foreach ($collections as $progress)
                @php
                    $set = $progress['collection_set'];
                @endphp

                <a href="{{ route('student.collections.show', $set) }}"
                   class="group overflow-hidden rounded-xl border border-gray-200 bg-white transition hover:-translate-y-1 hover:shadow-lg">

                    <div class="aspect-video bg-gray-100">
                        @if ($set->image_path)
                            <img
                                src="{{ Storage::disk('public')->url($set->image_path) }}"
                                alt="{{ $set->name }}"
                                class="h-full w-full object-cover"
                            >
                        @else
                            <div class="flex h-full items-center justify-center text-gray-400">
                                <span class="text-sm">No Image</span>
                            </div>
                        @endif
                    </div>

                    <div class="space-y-4 p-5">

                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="font-semibold text-gray-900 group-hover:text-primary-600">
                                    {{ $set->name }}
                                </h2>
                                <p class="mt-1 text-xs capitalize text-gray-500">
                                    {{ $set->rarity }}
                                </p>
                            </div>

                            @if ($progress['is_completed'])
                                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                    Completed
                                </span>
                            @endif
                        </div>

                        <p class="line-clamp-2 text-sm text-gray-500">
                            {{ $set->description ?: 'Tidak ada deskripsi.' }}
                        </p>

                        <div>
                            <div class="mb-2 flex justify-between text-xs">
                                <span class="font-medium text-gray-600">
                                    Progress
                                </span>
                                <span class="font-semibold text-gray-900">
                                    {{ $progress['owned_count'] }}/{{ $progress['total_items'] }}
                                </span>
                            </div>

                            <div class="h-2 overflow-hidden rounded-full bg-gray-100">
                                <div
                                    class="h-full rounded-full bg-primary-600 transition-all"
                                    style="width: {{ $progress['percentage'] }}%"
                                ></div>
                            </div>

                            <p class="mt-2 text-right text-xs text-gray-500">
                                {{ $progress['percentage'] }}%
                            </p>
                        </div>

                        <div class="border-t border-gray-100 pt-3 text-sm font-medium text-primary-600">
                            Lihat Collection
                            <span aria-hidden="true">→</span>
                        </div>

                    </div>
                </a>
            @endforeach

        </div>
    @endif

</div>
@endsection
