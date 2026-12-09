<?php

namespace App\Filament\Resources\VariationOrders\Pages;

use App\Filament\Resources\VariationOrders\VariationOrderResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageVariationOrders extends ManageRecords
{
    protected static string $resource = VariationOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
