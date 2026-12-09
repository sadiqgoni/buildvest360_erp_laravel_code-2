<?php

namespace App\Filament\Resources\Rfqs\Pages;

use App\Filament\Resources\Rfqs\RfqResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Auth;

class ManageRfqs extends ManageRecords
{
    protected static string $resource = RfqResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->mutateDataUsing(function (array $data): array {
                    $data['created_by'] = Auth::user()?->name;

                    return $data;
                }),
        ];
    }
}
