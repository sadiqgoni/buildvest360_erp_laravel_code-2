<?php

namespace App\Filament\Supplier\Resources\SupplierInvoices;

use App\Filament\Supplier\Resources\SupplierInvoices\Pages\ManageSupplierInvoices;
use App\Models\SupplierInvoice;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class SupplierInvoiceResource extends Resource
{
    protected static ?string $model = SupplierInvoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?string $navigationLabel = 'My Invoices & Payments';

    protected static ?int $navigationSort = 3;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('supplier_id', Auth::user()?->supplier_id);
    }

    public static function canEdit($record): bool
    {
        return $record->status === 'Submitted';
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                TextInput::make('invoice_number')->required(),
                Select::make('purchase_order_id')
                    ->label('Purchase Order')
                    ->relationship(
                        'purchaseOrder',
                        'po_number',
                        fn (Builder $query): Builder => $query->where('supplier_id', Auth::user()?->supplier_id),
                    )
                    ->required(),
                TextInput::make('amount')->numeric()->prefix('₦')->required(),
                DatePicker::make('invoice_date')->default(now())->required(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')->searchable(),
                TextColumn::make('purchaseOrder.po_number')->label('PO'),
                TextColumn::make('amount')->money('NGN')->sortable(),
                TextColumn::make('invoice_date')->date()->sortable(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'Paid' => 'success',
                    'Disputed' => 'danger',
                    'Approved' => 'info',
                    default => 'warning',
                }),
                TextColumn::make('paid_at')->date()->placeholder('-'),
                TextColumn::make('payment_reference')->placeholder('-'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSupplierInvoices::route('/'),
        ];
    }
}
