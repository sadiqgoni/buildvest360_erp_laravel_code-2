<?php

namespace App\Filament\Resources\PurchaseOrders;

use App\Filament\Concerns\RoleScopedResource;
use App\Filament\Resources\PurchaseOrders\Pages\ManagePurchaseOrders;
use App\Models\PurchaseOrder;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PurchaseOrderResource extends Resource
{
    use RoleScopedResource;

    protected static ?string $model = PurchaseOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?string $navigationLabel = 'Purchase Orders';

    protected static string|\UnitEnum|null $navigationGroup = 'Procurement';

    protected static ?int $navigationSort = 3;

    protected static function managedByRoles(): ?array
    {
        return [Roles::PROCUREMENT_OFFICER];
    }

    protected static function alsoViewableByRoles(): array
    {
        return [Roles::FINANCE_OFFICER, Roles::SITE_ENGINEER];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Purchase Order')->schema([
                Grid::make(2)->schema([
                    Select::make('supplier_id')
                        ->relationship('supplier', 'supplier_name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('project_id')
                        ->relationship('project', 'project_id')
                        ->searchable()
                        ->preload()
                        ->placeholder('General purchase'),
                    DatePicker::make('expected_delivery_date'),
                    Select::make('status')
                        ->options([
                            'Issued' => 'Issued',
                            'Acknowledged' => 'Acknowledged',
                            'In Delivery' => 'In Delivery',
                            'Delivered' => 'Delivered',
                            'Closed' => 'Closed',
                            'Cancelled' => 'Cancelled',
                        ])
                        ->default('Issued')
                        ->required(),
                ]),
                Textarea::make('terms')->columnSpanFull(),
            ]),
            Section::make('Items')->schema([
                Repeater::make('items')
                    ->relationship()
                    ->hiddenLabel()
                    ->schema([
                        Grid::make(5)->schema([
                            TextInput::make('item_name')->required()->columnSpan(2),
                            TextInput::make('quantity')->numeric()->default(1)->required(),
                            TextInput::make('unit'),
                            TextInput::make('unit_price')->numeric()->prefix('₦')->required(),
                        ]),
                    ])
                    ->defaultItems(1)
                    ->itemLabel(fn (array $state): ?string => $state['item_name'] ?? null),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Purchase Order')->schema([
                Grid::make(3)->schema([
                    TextEntry::make('po_number')->label('PO Ref'),
                    TextEntry::make('supplier.supplier_name')->label('Supplier'),
                    TextEntry::make('project.project_id')->label('Project')->placeholder('General'),
                    TextEntry::make('total_amount')->money('NGN')->weight('bold'),
                    TextEntry::make('expected_delivery_date')->date()->placeholder('-'),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('quotation.quotation_number')->label('From Quotation')->placeholder('Direct'),
                    TextEntry::make('issued_by')->placeholder('-'),
                ]),
            ]),
            Section::make('Items')->schema([
                RepeatableEntry::make('items')->hiddenLabel()->schema([
                    Grid::make(5)->schema([
                        TextEntry::make('item_name')->columnSpan(2),
                        TextEntry::make('quantity'),
                        TextEntry::make('unit_price')->money('NGN'),
                        TextEntry::make('total_price')->money('NGN'),
                    ]),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('po_number')->label('PO Ref')->searchable(),
                TextColumn::make('supplier.supplier_name')->label('Supplier')->searchable(),
                TextColumn::make('project.project_id')->label('Project')->placeholder('General'),
                TextColumn::make('total_amount')->money('NGN')->sortable(),
                TextColumn::make('expected_delivery_date')->date()->sortable(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'Delivered', 'Closed' => 'success',
                    'Cancelled' => 'danger',
                    'Issued' => 'warning',
                    default => 'info',
                }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'Issued' => 'Issued',
                    'Acknowledged' => 'Acknowledged',
                    'In Delivery' => 'In Delivery',
                    'Delivered' => 'Delivered',
                    'Closed' => 'Closed',
                ]),
                SelectFilter::make('supplier_id')->relationship('supplier', 'supplier_name')->label('Supplier'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('recordDelivery')
                    ->label('Record Delivery')
                    ->icon('heroicon-o-truck')
                    ->color('info')
                    ->visible(fn (PurchaseOrder $record): bool => ! in_array($record->status, ['Delivered', 'Closed', 'Cancelled'], true))
                    ->form([
                        DatePicker::make('delivered_at')->default(now())->required(),
                        Textarea::make('notes'),
                    ])
                    ->action(function (PurchaseOrder $record, array $data): void {
                        $record->deliveries()->create([
                            'delivered_at' => $data['delivered_at'],
                            'notes' => $data['notes'] ?? null,
                            'status' => 'Pending',
                        ]);

                        $record->update(['status' => 'In Delivery']);

                        Notification::make()
                            ->title('Delivery recorded — awaiting store verification.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePurchaseOrders::route('/'),
        ];
    }
}
