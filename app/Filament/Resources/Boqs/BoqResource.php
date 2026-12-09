<?php

namespace App\Filament\Resources\Boqs;

use App\Filament\Concerns\RoleScopedResource;
use App\Filament\Resources\Boqs\Pages\ManageBoqs;
use App\Models\Boq;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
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
use Illuminate\Support\Facades\Auth;

class BoqResource extends Resource
{
    use RoleScopedResource;

    protected static ?string $model = Boq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $navigationLabel = 'BOQ & Costing';

    protected static ?string $modelLabel = 'Bill of Quantities';

    protected static string|\UnitEnum|null $navigationGroup = 'Finance & Contracts';

    protected static ?int $navigationSort = 1;

    protected static function managedByRoles(): ?array
    {
        return [Roles::QUANTITY_SURVEYOR];
    }

    protected static function alsoViewableByRoles(): array
    {
        return [Roles::SITE_ENGINEER, Roles::FINANCE_OFFICER, Roles::PROCUREMENT_OFFICER];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('BOQ Details')->schema([
                Grid::make(2)->schema([
                    Select::make('project_id')
                        ->relationship('project', 'project_id')
                        ->getOptionLabelFromRecordUsing(fn ($record): string => $record->project_id . ' — ' . ($record->client?->full_name ?? ''))
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('prepared_by')
                        ->default(fn (): string => Auth::user()?->name ?? '')
                        ->required(),
                    TextInput::make('overhead_percent')
                        ->label('Overhead & Preliminaries (%)')
                        ->numeric()
                        ->default(0)
                        ->suffix('%'),
                    Select::make('status')
                        ->options([
                            'Draft' => 'Draft',
                            'Submitted for Approval' => 'Submitted for Approval',
                            'Approved' => 'Approved',
                            'Revision Required' => 'Revision Required',
                        ])
                        ->default('Draft')
                        ->required(),
                ]),
                Textarea::make('remarks')->columnSpanFull(),
            ]),
            Section::make('BOQ Items')
                ->description('Client-supplied materials are automatically excluded from the contractor investment cost.')
                ->schema([
                    Repeater::make('items')
                        ->relationship()
                        ->hiddenLabel()
                        ->schema([
                            Grid::make(4)->schema([
                                Select::make('category')
                                    ->options([
                                        'Substructure' => 'Substructure',
                                        'Blockwork' => 'Blockwork',
                                        'Concrete & Reinforcement' => 'Concrete & Reinforcement',
                                        'Roofing' => 'Roofing',
                                        'Doors & Windows' => 'Doors & Windows',
                                        'Electrical' => 'Electrical',
                                        'Plumbing' => 'Plumbing',
                                        'Plastering & Finishes' => 'Plastering & Finishes',
                                        'Painting' => 'Painting',
                                        'Tiling' => 'Tiling',
                                        'Labour' => 'Labour',
                                        'Other' => 'Other',
                                    ])
                                    ->required(),
                                TextInput::make('description')->required()->columnSpan(3),
                            ]),
                            Grid::make(5)->schema([
                                TextInput::make('unit')->placeholder('bags, m², trips'),
                                TextInput::make('quantity')->numeric()->default(1)->required(),
                                TextInput::make('rate')->numeric()->prefix('₦')->required(),
                                Select::make('cost_type')
                                    ->options(['Material' => 'Material', 'Labour' => 'Labour'])
                                    ->default('Material')
                                    ->required(),
                                Select::make('responsibility')
                                    ->options([
                                        'Contractor Supplies' => 'Contractor Supplies',
                                        'Client Supplies' => 'Client Supplies',
                                        'Shared Supply' => 'Shared Supply',
                                    ])
                                    ->default('Contractor Supplies')
                                    ->required(),
                            ]),
                        ])
                        ->defaultItems(1)
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => $state['description'] ?? null),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Summary')->schema([
                Grid::make(3)->schema([
                    TextEntry::make('boq_number')->label('BOQ Ref'),
                    TextEntry::make('project.project_id')->label('Project'),
                    TextEntry::make('project.client.full_name')->label('Client'),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('prepared_by'),
                    TextEntry::make('approved_by')->placeholder('-'),
                    TextEntry::make('material_cost')->money('NGN'),
                    TextEntry::make('labour_cost')->money('NGN'),
                    TextEntry::make('overhead_amount')->money('NGN'),
                    TextEntry::make('total_cost')->money('NGN')->weight('bold'),
                    TextEntry::make('client_material_value')
                        ->label('Client-Supplied Value (excluded)')
                        ->money('NGN'),
                    TextEntry::make('contractor_investment_cost')
                        ->label('Contractor Investment Cost')
                        ->money('NGN')
                        ->weight('bold')
                        ->color('primary'),
                ]),
            ]),
            Section::make('Items')->schema([
                RepeatableEntry::make('items')->hiddenLabel()->schema([
                    Grid::make(6)->schema([
                        TextEntry::make('category'),
                        TextEntry::make('description')->columnSpan(2),
                        TextEntry::make('quantity')->suffix(fn ($record): string => ' ' . ($record->unit ?? '')),
                        TextEntry::make('rate')->money('NGN'),
                        TextEntry::make('amount')->money('NGN'),
                    ]),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('boq_number')->label('BOQ Ref')->searchable(),
                TextColumn::make('project.project_id')->label('Project')->searchable(),
                TextColumn::make('project.client.full_name')->label('Client')->searchable(),
                TextColumn::make('total_cost')->money('NGN')->sortable(),
                TextColumn::make('client_material_value')->label('Client Materials')->money('NGN'),
                TextColumn::make('contractor_investment_cost')->label('Contractor Investment')->money('NGN')->sortable(),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'Approved' => 'success',
                    'Submitted for Approval' => 'warning',
                    'Revision Required' => 'danger',
                    default => 'gray',
                }),
                TextColumn::make('prepared_by')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'Draft' => 'Draft',
                    'Submitted for Approval' => 'Submitted for Approval',
                    'Approved' => 'Approved',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('approveBoq')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record): bool => $record->status !== 'Approved' && Auth::user()?->isExecutive())
                    ->requiresConfirmation()
                    ->action(function ($record): void {
                        $record->update([
                            'status' => 'Approved',
                            'approved_by' => Auth::user()?->name,
                            'approved_at' => now(),
                        ]);

                        $record->project?->update([
                            'estimated_completion_cost' => $record->total_cost,
                            'cost_per_sqm' => (float) ($record->project->approved_area_sqm ?? 0) > 0
                                ? (float) $record->total_cost / (float) $record->project->approved_area_sqm
                                : null,
                        ]);

                        $investment = $record->project?->investment;
                        $investment?->update([
                            'estimated_cost' => $record->total_cost,
                            'contractor_investment' => $record->contractor_investment_cost,
                        ]);

                        Notification::make()
                            ->title('BOQ approved — project costing and investment updated.')
                            ->success()
                            ->send();
                    }),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBoqs::route('/'),
        ];
    }
}
