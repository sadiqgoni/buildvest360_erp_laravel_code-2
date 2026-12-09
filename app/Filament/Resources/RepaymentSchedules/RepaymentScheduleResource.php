<?php

namespace App\Filament\Resources\RepaymentSchedules;

use App\Filament\Concerns\RoleScopedResource;
use App\Filament\Resources\RepaymentSchedules\Pages\ManageRepaymentSchedules;
use App\Models\Payment;
use App\Models\RepaymentSchedule;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class RepaymentScheduleResource extends Resource
{
    use RoleScopedResource;

    protected static ?string $model = RepaymentSchedule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Repayment Schedules';

    protected static string|\UnitEnum|null $navigationGroup = 'Finance & Contracts';

    protected static ?int $navigationSort = 3;

    protected static function managedByRoles(): ?array
    {
        return [Roles::FINANCE_OFFICER];
    }

    protected static function alsoViewableByRoles(): array
    {
        return [Roles::LEGAL_OFFICER];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('investment.project.project_id')->label('Project')->searchable(),
                TextColumn::make('investment.project.client.full_name')->label('Client')->searchable(),
                TextColumn::make('installment_number')->label('#')->sortable(),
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
            ->defaultSort('due_date')
            ->filters([
                SelectFilter::make('status')->options([
                    'Pending' => 'Pending',
                    'Partly Paid' => 'Partly Paid',
                    'Paid' => 'Paid',
                    'Overdue' => 'Overdue',
                ]),
                SelectFilter::make('investment_id')
                    ->label('Project')
                    ->relationship('investment.project', 'project_id'),
            ])
            ->recordActions([
                Action::make('recordPayment')
                    ->label('Record Payment')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (RepaymentSchedule $record): bool => $record->status !== 'Paid')
                    ->form(fn (RepaymentSchedule $record): array => [
                        TextInput::make('amount_paid')
                            ->numeric()
                            ->prefix('₦')
                            ->default($record->balance())
                            ->required(),
                        DatePicker::make('payment_date')->default(now())->required(),
                        Select::make('payment_method')
                            ->options([
                                'Bank Transfer' => 'Bank Transfer',
                                'Paystack' => 'Paystack',
                                'Cash Deposit' => 'Cash Deposit',
                                'POS' => 'POS',
                            ])
                            ->required(),
                        TextInput::make('reference_number'),
                    ])
                    ->action(function (RepaymentSchedule $record, array $data): void {
                        Payment::query()->create([
                            'project_id' => $record->investment->project_id,
                            'amount_paid' => $data['amount_paid'],
                            'payment_date' => $data['payment_date'],
                            'payment_method' => $data['payment_method'],
                            'reference_number' => $data['reference_number'] ?? null,
                            'payment_type' => 'Monthly Contribution',
                            'recorded_by' => Auth::user()?->name,
                            'status' => 'Confirmed',
                        ]);

                        Notification::make()
                            ->title('Payment recorded and allocated to the schedule; receipt generated.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRepaymentSchedules::route('/'),
        ];
    }
}
