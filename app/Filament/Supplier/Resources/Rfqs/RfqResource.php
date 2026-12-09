<?php

namespace App\Filament\Supplier\Resources\Rfqs;

use App\Filament\Supplier\Resources\Rfqs\Pages\ManageRfqs;
use App\Models\Quotation;
use App\Models\Rfq;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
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
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class RfqResource extends Resource
{
    protected static ?string $model = Rfq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'RFQ Invitations';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('suppliers', fn (Builder $query): Builder => $query->where('suppliers.id', Auth::user()?->supplier_id));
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
            Section::make('Request for Quotation')->schema([
                Grid::make(3)->schema([
                    TextEntry::make('rfq_number')->label('RFQ Ref'),
                    TextEntry::make('title'),
                    TextEntry::make('quotation_deadline')->date()->placeholder('-'),
                ]),
                TextEntry::make('description')->placeholder('-')->columnSpanFull(),
            ]),
            Section::make('Items Required')->schema([
                RepeatableEntry::make('items')->hiddenLabel()->schema([
                    Grid::make(4)->schema([
                        TextEntry::make('item_name')->columnSpan(2),
                        TextEntry::make('quantity'),
                        TextEntry::make('unit')->placeholder('-'),
                    ]),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('rfq_number')->label('RFQ Ref')->searchable(),
                TextColumn::make('title')->wrap()->searchable(),
                TextColumn::make('items_count')->counts('items')->label('Items'),
                TextColumn::make('quotation_deadline')->date(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'Open' => 'success',
                    'Awarded' => 'info',
                    default => 'gray',
                }),
                TextColumn::make('my_quote')
                    ->label('My Quotation')
                    ->state(fn (Rfq $record): string => $record->quotations()
                        ->where('supplier_id', Auth::user()?->supplier_id)
                        ->value('status') ?? 'Not submitted')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Awarded' => 'success',
                        'Submitted' => 'info',
                        'Rejected' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ViewAction::make(),
                Action::make('submitQuotation')
                    ->label('Submit Quotation')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->visible(fn (Rfq $record): bool => $record->status === 'Open'
                        && ! $record->quotations()->where('supplier_id', Auth::user()?->supplier_id)->exists())
                    ->form(fn (Rfq $record): array => [
                        Repeater::make('items')
                            ->label('Price each item')
                            ->schema([
                                TextInput::make('item_name')->disabled()->dehydrated(),
                                TextInput::make('quantity')->disabled()->dehydrated()->numeric(),
                                TextInput::make('unit')->disabled()->dehydrated(),
                                TextInput::make('unit_price')->numeric()->prefix('₦')->required(),
                                TextInput::make('rfq_item_id')->hidden()->dehydrated(),
                            ])
                            ->columns(4)
                            ->default($record->items->map(fn ($item): array => [
                                'rfq_item_id' => $item->id,
                                'item_name' => $item->item_name,
                                'quantity' => $item->quantity,
                                'unit' => $item->unit,
                                'unit_price' => null,
                            ])->all())
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false),
                        Grid::make(2)->schema([
                            TextInput::make('delivery_days')
                                ->label('Delivery time (days)')
                                ->numeric()
                                ->required(),
                            DatePicker::make('valid_until')->label('Quotation valid until'),
                        ]),
                        Textarea::make('notes'),
                    ])
                    ->modalHeading(fn (Rfq $record): string => 'Quotation for ' . $record->rfq_number)
                    ->action(function (Rfq $record, array $data): void {
                        $quotation = Quotation::query()->create([
                            'rfq_id' => $record->id,
                            'supplier_id' => Auth::user()?->supplier_id,
                            'delivery_days' => $data['delivery_days'],
                            'valid_until' => $data['valid_until'] ?? null,
                            'notes' => $data['notes'] ?? null,
                            'status' => 'Submitted',
                        ]);

                        foreach ($data['items'] as $item) {
                            $quotation->items()->create([
                                'rfq_item_id' => $item['rfq_item_id'] ?? null,
                                'item_name' => $item['item_name'],
                                'quantity' => $item['quantity'],
                                'unit' => $item['unit'] ?? null,
                                'unit_price' => $item['unit_price'],
                            ]);
                        }

                        Notification::make()
                            ->title("Quotation {$quotation->quotation_number} submitted.")
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRfqs::route('/'),
        ];
    }
}
