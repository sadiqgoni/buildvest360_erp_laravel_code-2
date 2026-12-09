<?php

namespace App\Filament\Supplier\Resources\SupplierInvoices\Pages;

use App\Filament\Supplier\Resources\SupplierInvoices\SupplierInvoiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Auth;

class ManageSupplierInvoices extends ManageRecords
{
    protected static string $resource = SupplierInvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Submit Invoice')
                ->mutateDataUsing(function (array $data): array {
                    $data['supplier_id'] = Auth::user()?->supplier_id;
                    $data['status'] = 'Submitted';

                    return $data;
                }),
        ];
    }
}
