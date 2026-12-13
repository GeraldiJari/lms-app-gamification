<?php

namespace App\Filament\Admin\Resources\SubmissionResource\Pages;

use App\Filament\Admin\Resources\SubmissionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSubmission extends EditRecord
{
    protected static string $resource = SubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function authorizeAccess(): void
    {
        parent::authorizeAccess();

        abort_unless(
            SubmissionResource::canEdit($this->record),
            403
        );
    }
}