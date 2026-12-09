<?php

namespace App\Filament\Resources\InventoryItems;

use App\Filament\Concerns\RoleScopedResource;
use App\Filament\Resources\InventoryItems\Pages\ManageInventoryItems;
use App\Models\InventoryItem;
use App\Models\Project;
use App\Models\StockMovement;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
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
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class InventoryItemResource extends Resource
{
    use RoleScopedResource;

    protected static ?string $model = InventoryItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $navigationLabel = 'Inventory & Store';

    protected static string|\UnitEnum|null $navigationGroup = 'Procurement';

    protected static ?int $navigationSort = 5;

    protected static function managedByRoles(): ?array
    {
        return [Roles::PROCUREMENT_OFFICER];
    }

    protected static function alsoViewableByRoles(): array
    {
        return [Roles::SITE_ENGINEER, Roles::FINANCE_OFFICER, Roles::QUANTITY_SURVEYOR];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                TextInput::make('item_name')->required(),
                TextInput::make('unit')->placeholder('bags, m³, pcs'),
                TextInput::make('quantity_on_hand')->numeric()->default(0),
                TextInput::make('reorder_level')->numeric()->default(0),
                TextInput::make('location')->default('Main Store'),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Stock')->schema([
                Grid::make(4)->schema([
                    TextEntry::make('item_name'),
                    TextEntry::make('quantity_on_hand')->suffix(fn ($record): string => ' ' . ($record->unit ?? '')),
                    TextEntry::make('reorder_level'),
                    TextEntry::make('location'),
                ]),
            ]),
            Section::make('Recent Movements')->schema([
                RepeatableEntry::make('movements')->hiddenLabel()->schema([
                    Grid::make(5)->schema([
                        TextEntry::make('moved_at')->date(),
                        TextEntry::make('movement_type')->badge()->color(fn (string $state): string => $state === 'Stock In' ? 'success' : 'warning'),
                        TextEntry::make('quantity'),
                        TextEntry::make('project.project_id')->placeholder('-'),
                        TextEntry::make('reference')->placeholder('-'),
                    ]),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('item_name')->searchable()->sortable(),
                TextColumn::make('quantity_on_hand')
                    ->label('On Hand')
                    ->sortable()
                    ->suffix(fn ($record): string => ' ' . ($record->unit ?? ''))
                    ->color(fn ($record): string => $record->isBelowReorderLevel() ? 'danger' : 'success')
                    ->weight('bold'),
                TextColumn::make('reorder_level'),
                TextColumn::make('location'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('issueToSite')
                    ->label('Issue to Site')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('warning')
                    ->form([
                        Select::make('project_id')
                            ->label('Project')
                            ->options(fn (): array => Project::query()->pluck('project_id', 'id')->all())
                            ->searchable()
                            ->required(),
                        TextInput::make('quantity')->numeric()->required(),
                        DatePicker::make('moved_at')->default(now())->required(),
                        Textarea::make('remarks'),
                    ])
                    ->action(function (InventoryItem $record, array $data): void {
                        if ((float) $data['quantity'] > (float) $record->quantity_on_hand) {
                            Notification::make()
                                ->title('Not enough stock on hand.')
                                ->danger()
                                ->send();

                            return;
                        }

                        StockMovement::query()->create([
                            'inventory_item_id' => $record->id,
                            'project_id' => $data['project_id'],
                            'movement_type' => 'Site Issue',
                            'quantity' => $data['quantity'],
                            'moved_by' => Auth::user()?->name,
                            'moved_at' => $data['moved_at'],
                            'remarks' => $data['remarks'] ?? null,
                        ]);

                        Notification::make()
                            ->title('Material issued to site.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageInventoryItems::route('/'),
        ];
    }
}
