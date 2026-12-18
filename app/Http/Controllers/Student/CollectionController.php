<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CollectionSet;
use App\Services\CollectionSetCompletionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CollectionController extends Controller
{
    public function __construct(
        protected CollectionSetCompletionService $completionService
    ) {}

    /**
     * Daftar Collection Set yang tersedia.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $collectionSets = CollectionSet::query()
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            })
            ->withCount('items')
            ->with('items.reward')
            ->orderBy('created_at', 'desc')
            ->get();

        $collections = $collectionSets->map(
            fn (CollectionSet $collectionSet) =>
                $this->completionService->getProgress(
                    $user,
                    $collectionSet
                )
        );

        return view('student.collections.index', [
            'collections' => $collections,
        ]);
    }

    /**
     * Detail satu Collection Set.
     */
    public function show(
        Request $request,
        CollectionSet $collectionSet
    ): View {
        abort_unless($collectionSet->is_active, 404);

        if (
            $collectionSet->starts_at !== null
            && $collectionSet->starts_at->isFuture()
        ) {
            abort(404);
        }

        if (
            $collectionSet->ends_at !== null
            && $collectionSet->ends_at->isPast()
        ) {
            abort(404);
        }

        $collectionSet->load([
            'items.reward',
            'completionRewards.reward',
        ]);

        $progress = $this->completionService->getProgress(
            $request->user(),
            $collectionSet
        );

        return view('student.collections.show', [
            'collectionSet' => $collectionSet,
            'progress' => $progress,
        ]);
    }
}
