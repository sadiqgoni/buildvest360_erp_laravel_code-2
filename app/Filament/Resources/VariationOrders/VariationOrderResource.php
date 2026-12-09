<?php

namespace App\Filament\Resources\VariationOrders;

use App\Filament\Concerns\RoleScopedResource;
use App\Filament\Resources\VariationOrders\Pages\ManageVariationOrders;
use App\Models\VariationOrder;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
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

class VariationOrderResource extends Resource
{
    use RoleScopedResource;

    protected static ?string $model = VariationOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?string $navigationLabel = 'Variation Orders';

    protected static string|\UnitEnum|null $navigationGroup = 'Project Delivery';

    protected static ?int $navigationSort = 4;

    protected static function managedByRoles(): ?array
    {
        return [Roles::QUANTITY_SURVEYOR, Roles::SITE_ENGINEER];
    }

    protected static function alsoViewableByRoles(): array
    {
        return [Roles::FINANCE_OFFICER, Roles::LEGAL_OFFICER];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                Select::make('project_id')
                    ->relationship('project', 'project_id')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('title')->required(),
                TextInput::make('cost_change')
                    ->label('Cost Change (₦, negative for savings)')
                    ->numeric()
                    ->required(),
                TextInput::make('requested_by')
                    ->default(fn (): string => Auth::user()?->name ?? ''),
            ]),
            Textarea::make('description')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('variation_number')->label('VO Ref')->searchable(),
                TextColumn::make('project.project_id')->label('Project')->searchable(),
                TextColumn::make('title')->wrap(),
                TextColumn::make('cost_change')->money('NGN')
                    ->color(fn ($record): string => (float) $record->cost_change >= 0 ? 'danger' : 'success'),
                TextColumn::make('requested_by')->placeholder('-'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'Approved' => 'success',
                    'Rejected' => 'danger',
                    default => 'warning',
                }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'Pending' => 'Pending',
                    'Approved' => 'Approved',
                    'Rejected' => 'Rejected',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (VariationOrder $record): bool => $record->status === 'Pending' && Auth::user()?->isExecutive())
                    ->requiresConfirmation()
                    ->modalDescription('Approving adjusts the investment and repayment plan — any cost change after approval must go through a variation order.')
                    ->action(function (VariationOrder $record): void {
                        $record->update([
                            'status' => 'Approved',
                            'approved_by' => Auth::user()?->name,
                            'approved_at' => now(),
                        ]);

                        $investment = $record->project?->investment;

                        if ($investment) {
                            $investment->update([
                                'contractor_investment' => (float) $investment->contractor_investment + (float) $record->cost_change,
                            ]);
                        }

                        Notification::make()
                            ->title('Variation approved and investment adjusted.')
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (VariationOrder $record): bool => $record->status === 'Pending' && Auth::user()?->isExecutive())
                    ->requiresConfirmation()
                    ->action(fn (VariationOrder $record) => $record->update(['status' => 'Rejected'])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageVariationOrders::route('/'),
        ];
    }
}
