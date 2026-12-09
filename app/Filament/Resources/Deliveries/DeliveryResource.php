<?php

namespace App\Filament\Resources\Deliveries;

use App\Filament\Concerns\RoleScopedResource;
use App\Filament\Resources\Deliveries\Pages\ManageDeliveries;
use App\Models\Delivery;
use App\Services\ProcurementService;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class DeliveryResource extends Resource
{
    use RoleScopedResource;

    protected static ?string $model = Delivery::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $navigationLabel = 'Deliveries';

    protected static string|\UnitEnum|null $navigationGroup = 'Procurement';

    protected static ?int $navigationSort = 4;

    protected static function managedByRoles(): ?array
    {
        return [Roles::PROCUREMENT_OFFICER, Roles::SITE_ENGINEER];
    }

    protected static function alsoViewableByRoles(): array
    {
        return [Roles::FINANCE_OFFICER];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                Select::make('purchase_order_id')
                    ->relationship('purchaseOrder', 'po_number')
                    ->searchable()
                    ->preload()
                    ->required(),
                DatePicker::make('delivered_at'),
                TextInput::make('received_by'),
                Select::make('status')
                    ->options([
                        'Pending' => 'Pending',
                        'Received' => 'Received',
                        'Verified' => 'Verified',
                        'Rejected' => 'Rejected',
                    ])
                    ->default('Pending')
                    ->required(),
            ]),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('delivery_number')->label('Delivery Ref')->searchable(),
                TextColumn::make('purchaseOrder.po_number')->label('PO')->searchable(),
                TextColumn::make('purchaseOrder.supplier.supplier_name')->label('Supplier'),
                TextColumn::make('delivered_at')->date()->sortable(),
                TextColumn::make('received_by')->placeholder('-'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'Verified' => 'success',
                    'Rejected' => 'danger',
                    'Received' => 'info',
                    default => 'warning',
                }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'Pending' => 'Pending',
                    'Received' => 'Received',
                    'Verified' => 'Verified',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('verify')
                    ->label('Store Verify & Stock In')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Delivery $record): bool => $record->status !== 'Verified')
                    ->requiresConfirmation()
                    ->modalDescription('Confirms goods received: every PO item is added to inventory and the purchase order is marked Delivered.')
                    ->action(function (Delivery $record): void {
                        app(ProcurementService::class)->verifyDelivery($record, Auth::user()?->name);

                        Notification::make()
                            ->title('Delivery verified — inventory updated.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDeliveries::route('/'),
        ];
    }
}
