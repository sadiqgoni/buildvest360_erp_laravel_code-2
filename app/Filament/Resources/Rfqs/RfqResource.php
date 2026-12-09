<?php

namespace App\Filament\Resources\Rfqs;

use App\Filament\Concerns\RoleScopedResource;
use App\Filament\Resources\Rfqs\Pages\ManageRfqs;
use App\Models\Rfq;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class RfqResource extends Resource
{
    use RoleScopedResource;

    protected static ?string $model = Rfq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'RFQs';

    protected static ?string $modelLabel = 'Request for Quotation';

    protected static string|\UnitEnum|null $navigationGroup = 'Procurement';

    protected static ?int $navigationSort = 1;

    protected static function managedByRoles(): ?array
    {
        return [Roles::PROCUREMENT_OFFICER];
    }

    protected static function alsoViewableByRoles(): array
    {
        return [Roles::FINANCE_OFFICER, Roles::QUANTITY_SURVEYOR];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('RFQ Details')->schema([
                Grid::make(2)->schema([
                    TextInput::make('title')->required(),
                    Select::make('project_id')
                        ->relationship('project', 'project_id')
                        ->searchable()
                        ->preload()
                        ->placeholder('General purchase'),
                    DatePicker::make('quotation_deadline'),
                    Select::make('status')
                        ->options([
                            'Open' => 'Open',
                            'Closed' => 'Closed',
                            'Awarded' => 'Awarded',
                            'Cancelled' => 'Cancelled',
                        ])
                        ->default('Open')
                        ->required(),
                ]),
                Textarea::make('description')->columnSpanFull(),
                Select::make('suppliers')
                    ->label('Invite suppliers')
                    ->relationship('suppliers', 'supplier_name')
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->helperText('Only invited suppliers see this RFQ in their portal.')
                    ->columnSpanFull(),
            ]),
            Section::make('Items Required')->schema([
                Repeater::make('items')
                    ->relationship()
                    ->hiddenLabel()
                    ->schema([
                        Grid::make(4)->schema([
                            TextInput::make('item_name')->required()->columnSpan(2),
                            TextInput::make('quantity')->numeric()->default(1)->required(),
                            TextInput::make('unit')->placeholder('bags, m³, pcs'),
                        ]),
                        TextInput::make('specification')->columnSpanFull(),
                    ])
                    ->defaultItems(1)
                    ->itemLabel(fn (array $state): ?string => $state['item_name'] ?? null),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('RFQ')->schema([
                Grid::make(3)->schema([
                    TextEntry::make('rfq_number')->label('RFQ Ref'),
                    TextEntry::make('title'),
                    TextEntry::make('project.project_id')->label('Project')->placeholder('General'),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('quotation_deadline')->date()->placeholder('-'),
                    TextEntry::make('quotations_count')
                        ->label('Quotations Received')
                        ->state(fn (Rfq $record): int => $record->quotations()->count()),
                ]),
                TextEntry::make('suppliers.supplier_name')->label('Invited Suppliers')->badge(),
            ]),
            Section::make('Items')->schema([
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
                TextColumn::make('title')->searchable()->wrap(),
                TextColumn::make('project.project_id')->label('Project')->placeholder('General'),
                TextColumn::make('suppliers_count')->counts('suppliers')->label('Invited'),
                TextColumn::make('quotations_count')->counts('quotations')->label('Quotes'),
                TextColumn::make('quotation_deadline')->date()->sortable(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'Open' => 'warning',
                    'Awarded' => 'success',
                    'Cancelled' => 'danger',
                    default => 'gray',
                }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'Open' => 'Open',
                    'Closed' => 'Closed',
                    'Awarded' => 'Awarded',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()->mutateRecordDataUsing(function (array $data, Rfq $record): array {
                    $data['created_by'] ??= Auth::user()?->name;

                    return $data;
                }),
                Action::make('closeRfq')
                    ->label('Close')
                    ->icon('heroicon-o-lock-closed')
                    ->color('gray')
                    ->visible(fn (Rfq $record): bool => $record->status === 'Open')
                    ->requiresConfirmation()
                    ->action(fn (Rfq $record) => $record->update(['status' => 'Closed'])),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRfqs::route('/'),
        ];
    }
}
