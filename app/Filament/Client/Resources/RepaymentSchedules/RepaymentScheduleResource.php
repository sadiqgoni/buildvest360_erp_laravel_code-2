<?php

namespace App\Filament\Client\Resources\RepaymentSchedules;

use App\Filament\Client\Resources\RepaymentSchedules\Pages\ManageRepaymentSchedules;
use App\Models\RepaymentSchedule;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class RepaymentScheduleResource extends Resource
{
    protected static ?string $model = RepaymentSchedule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'My Repayment Plan';

    protected static string|\UnitEnum|null $navigationGroup = 'Finance & Approvals';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('investment.project', fn (Builder $query): Builder => $query->where('client_id', Auth::user()?->client_id));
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

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('investment.project.project_id')->label('Project'),
                TextColumn::make('installment_number')->label('Installment'),
                TextColumn::make('due_date')->date()->sortable(),
                TextColumn::make('amount_due')->money('NGN'),
                TextColumn::make('amount_paid')->money('NGN'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'Paid' => 'success',
                    'Overdue' => 'danger',
                    'Partly Paid' => 'info',
                    default => 'warning',
                }),
                TextColumn::make('paid_at')->date()->placeholder('-'),
            ])
            ->defaultSort('due_date');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRepaymentSchedules::route('/'),
        ];
    }
}
