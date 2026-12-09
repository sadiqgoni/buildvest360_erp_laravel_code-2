<?php

namespace App\Filament\Resources\LegalNotices\Pages;

use App\Filament\Resources\LegalNotices\LegalNoticeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageLegalNotices extends ManageRecords
{
    protected static string $resource = LegalNoticeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
