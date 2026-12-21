<?php

namespace App\Observers;

use App\Models\UserCollectionSet;
use App\Services\NotificationService;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

class UserCollectionSetObserver implements ShouldHandleEventsAfterCommit
{
    public function created(UserCollectionSet $completion): void
    {
        $completion->loadMissing([
            'user',
            'collectionSet',
        ]);

        if (
            ! $completion->user ||
            ! $completion->collectionSet
        ) {
            return;
        }

        app(NotificationService::class)->collectionCompleted(
            $completion->user,
            $completion->collectionSet->name
        );
    }
}
