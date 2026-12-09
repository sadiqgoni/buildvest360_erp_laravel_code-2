<?php

namespace App\Filament\Resources\SupplierInvoices;

use App\Filament\Concerns\RoleScopedResource;
use App\Filament\Resources\SupplierInvoices\Pages\ManageSupplierInvoices;
use App\Models\SupplierInvoice;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SupplierInvoiceResource extends Resource
{
    use RoleScopedResource;

    protected static ?string $model = SupplierInvoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?string $navigationLabel = 'Supplier Invoices';

    protected static string|\UnitEnum|null $navigationGroup = 'Procurement';

    protected static ?int $navigationSort = 6;

    protected static function managedByRoles(): ?array
    {
        return [Roles::PROCUREMENT_OFFICER, Roles::FINANCE_OFFICER];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                TextInput::make('invoice_number')->required(),
                Select::make('supplier_id')
                    ->relationship('supplier', 'supplier_name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('purchase_order_id')
                    ->relationship('purchaseOrder', 'po_number')
                    ->searchable()
                    ->preload(),
                TextInput::make('amount')->numeric()->prefix('₦')->required(),
                DatePicker::make('invoice_date')->default(now())->required(),
                Select::make('status')
                    ->options([
                        'Submitted' => 'Submitted',
                        'Approved' => 'Approved',
                        'Paid' => 'Paid',
                        'Disputed' => 'Disputed',
                    ])
                    ->default('Submitted')
                    ->required(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')->searchable(),
                TextColumn::make('supplier.supplier_name')->label('Supplier')->searchable(),
                TextColumn::make('purchaseOrder.po_number')->label('PO')->placeholder('-'),
                TextColumn::make('amount')->money('NGN')->sortable(),
                TextColumn::make('invoice_date')->date()->sortable(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'Paid' => 'success',
                    'Disputed' => 'danger',
                    'Approved' => 'info',
                    default => 'warning',
                }),
                TextColumn::make('paid_at')->date()->placeholder('-'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'Submitted' => 'Submitted',
                    'Approved' => 'Approved',
                    'Paid' => 'Paid',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('markPaid')
                    ->label('Mark Paid')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (SupplierInvoice $record): bool => $record->status !== 'Paid')
                    ->form([
                        TextInput::make('payment_reference')->required(),
                        DatePicker::make('paid_at')->default(now())->required(),
                    ])
                    ->action(function (SupplierInvoice $record, array $data): void {
                        $record->update([
                            'status' => 'Paid',
                            'paid_at' => $data['paid_at'],
                            'payment_reference' => $data['payment_reference'],
                        ]);

                        Notification::make()
                            ->title('Supplier invoice settled.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSupplierInvoices::route('/'),
        ];
    }
}
