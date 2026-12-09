<?php

namespace App\Filament\Resources\Quotations;

use App\Filament\Concerns\RoleScopedResource;
use App\Filament\Resources\Quotations\Pages\ManageQuotations;
use App\Models\Quotation;
use App\Services\ProcurementService;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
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
use Illuminate\Support\Facades\Auth;

class QuotationResource extends Resource
{
    use RoleScopedResource;

    protected static ?string $model = Quotation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?string $navigationLabel = 'Quotation Comparison';

    protected static string|\UnitEnum|null $navigationGroup = 'Procurement';

    protected static ?int $navigationSort = 2;

    protected static function managedByRoles(): ?array
    {
        return [Roles::PROCUREMENT_OFFICER];
    }

    protected static function alsoViewableByRoles(): array
    {
        return [Roles::FINANCE_OFFICER, Roles::QUANTITY_SURVEYOR];
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Quotation')->schema([
                Grid::make(3)->schema([
                    TextEntry::make('quotation_number')->label('Quotation Ref'),
                    TextEntry::make('rfq.rfq_number')->label('RFQ'),
                    TextEntry::make('supplier.supplier_name')->label('Supplier'),
                    TextEntry::make('total_amount')->money('NGN')->weight('bold'),
                    TextEntry::make('delivery_days')->suffix(' days')->placeholder('-'),
                    TextEntry::make('valid_until')->date()->placeholder('-'),
                    TextEntry::make('status')->badge(),
                ]),
                TextEntry::make('notes')->placeholder('-')->columnSpanFull(),
            ]),
            Section::make('Priced Items')->schema([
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
                TextColumn::make('rfq.rfq_number')->label('RFQ')->sortable()->searchable(),
                TextColumn::make('quotation_number')->label('Quote Ref')->searchable(),
                TextColumn::make('supplier.supplier_name')->label('Supplier')->searchable(),
                TextColumn::make('total_amount')->money('NGN')->sortable(),
                TextColumn::make('delivery_days')->label('Delivery')->suffix(' days')->sortable(),
                TextColumn::make('valid_until')->date(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'Awarded' => 'success',
                    'Rejected' => 'danger',
                    default => 'warning',
                }),
            ])
            ->defaultSort('rfq_id', 'desc')
            ->defaultGroup('rfq.rfq_number')
            ->filters([
                SelectFilter::make('rfq_id')
                    ->label('RFQ')
                    ->relationship('rfq', 'rfq_number'),
                SelectFilter::make('status')->options([
                    'Submitted' => 'Submitted',
                    'Awarded' => 'Awarded',
                    'Rejected' => 'Rejected',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('award')
                    ->label('Award & Issue PO')
                    ->icon('heroicon-o-trophy')
                    ->color('success')
                    ->visible(fn (Quotation $record): bool => $record->status === 'Submitted')
                    ->requiresConfirmation()
                    ->modalDescription('Awards this quotation, rejects competing quotes on the same RFQ and issues a Purchase Order automatically.')
                    ->action(function (Quotation $record): void {
                        $po = app(ProcurementService::class)->awardQuotation($record, Auth::user()?->name);

                        Notification::make()
                            ->title("Quotation awarded — Purchase Order {$po->po_number} issued.")
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageQuotations::route('/'),
        ];
    }
}
