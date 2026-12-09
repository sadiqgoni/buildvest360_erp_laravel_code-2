<?php

namespace App\Filament\Supplier\Resources\PurchaseOrders;

use App\Filament\Supplier\Resources\PurchaseOrders\Pages\ManagePurchaseOrders;
use App\Models\PurchaseOrder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PurchaseOrderResource extends Resource
{
    protected static ?string $model = PurchaseOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static ?string $navigationLabel = 'My Purchase Orders';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('supplier_id', Auth::user()?->supplier_id);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Purchase Order')->schema([
                Grid::make(3)->schema([
                    TextEntry::make('po_number')->label('PO Ref'),
                    TextEntry::make('total_amount')->money('NGN')->weight('bold'),
                    TextEntry::make('expected_delivery_date')->date()->placeholder('-'),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('issued_by')->placeholder('-'),
                ]),
                TextEntry::make('terms')->placeholder('-')->columnSpanFull(),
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
                TextColumn::make('project.project_id')->label('Project')->placeholder('General'),
                TextColumn::make('total_amount')->money('NGN')->sortable(),
                TextColumn::make('expected_delivery_date')->date(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'Delivered', 'Closed' => 'success',
                    'Issued' => 'warning',
                    'Cancelled' => 'danger',
                    default => 'info',
                }),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ViewAction::make(),
                Action::make('acknowledge')
                    ->label('Acknowledge')
                    ->icon('heroicon-o-hand-thumb-up')
                    ->color('success')
                    ->visible(fn (PurchaseOrder $record): bool => $record->status === 'Issued')
                    ->requiresConfirmation()
                    ->action(fn (PurchaseOrder $record) => $record->update(['status' => 'Acknowledged'])),
                Action::make('dispatch')
                    ->label('Dispatch Goods')
                    ->icon('heroicon-o-truck')
                    ->color('info')
                    ->visible(fn (PurchaseOrder $record): bool => $record->status === 'Acknowledged')
                    ->form([
                        DatePicker::make('delivered_at')
                            ->label('Expected arrival at site/store')
                            ->default(now())
                            ->required(),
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
                            ->title('Dispatch recorded — the store will verify on arrival.')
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
