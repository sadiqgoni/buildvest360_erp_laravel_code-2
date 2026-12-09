<?php

namespace App\Filament\Resources\Investments\Tables;

use App\Models\Investment;
use App\Services\AgreementGenerator;
use App\Services\RepaymentScheduleService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class InvestmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('project.project_id')
                    ->label('Project Ref')
                    ->sortable(),
                TextColumn::make('project.client.full_name')
                    ->label('Client')
                    ->searchable(),
                TextColumn::make('estimated_cost')
                    ->money('NGN')
                    ->sortable(),
                TextColumn::make('client_initial_contribution')
                    ->money('NGN')
                    ->sortable(),
                TextColumn::make('contractor_investment')
                    ->money('NGN')
                    ->sortable(),
                TextColumn::make('client_proposed_profit_margin')
                    ->label('Client %')
                    ->suffix('%'),
                TextColumn::make('admin_approved_profit_margin')
                    ->label('Approved %')
                    ->suffix('%')
                    ->placeholder('-'),
                TextColumn::make('profit_margin_status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'countered' => 'warning',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('total_amount_payable')
                    ->money('NGN')
                    ->sortable(),
                TextColumn::make('monthly_contribution')
                    ->money('NGN')
                    ->sortable(),
                TextColumn::make('payment_plan_status')
                    ->badge(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('approvePlan')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record): bool => in_array($record->profit_margin_status, ['pending', 'countered'], true))
                    ->form(fn (Investment $record): array => [
                        TextInput::make('approved_margin')
                            ->label('Approved Profit Margin (%)')
                            ->numeric()
                            ->default($record->admin_approved_profit_margin ?? $record->client_proposed_profit_margin)
                            ->required(),
                        Textarea::make('note')->label('Approval note'),
                    ])
                    ->modalDescription('Approving locks the profit margin, recalculates the amount payable and generates the monthly repayment schedule and agreement draft.')
                    ->action(function (Investment $record, array $data): void {
                        $record->update([
                            'admin_approved_profit_margin' => $data['approved_margin'],
                            'admin_profit_note' => $data['note'] ?? $record->admin_profit_note,
                            'profit_margin_status' => 'approved',
                            'payment_plan_status' => 'approved',
                            'approved_by' => Auth::user()?->name,
                            'approved_at' => now(),
                        ]);

                        app(RepaymentScheduleService::class)->generate($record->fresh());

                        if ($record->project && $record->project->legalDocuments()->count() === 0) {
                            app(AgreementGenerator::class)->generateForProject($record->project);
                        }

                        Notification::make()
                            ->title('Investment approved — repayment schedule and agreement draft generated.')
                            ->success()
                            ->send();
                    }),
                Action::make('counterPlan')
                    ->label('Counter')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn ($record): bool => in_array($record->profit_margin_status, ['pending'], true))
                    ->form([
                        TextInput::make('counter_margin')
                            ->label('Counter Profit Margin (%)')
                            ->numeric()
                            ->required(),
                        Textarea::make('note')->label('Reason for counter-offer')->required(),
                    ])
                    ->action(function (Investment $record, array $data): void {
                        $record->update([
                            'admin_approved_profit_margin' => $data['counter_margin'],
                            'admin_profit_note' => $data['note'],
                            'profit_margin_status' => 'countered',
                            'payment_plan_status' => 'countered',
                        ]);

                        Notification::make()
                            ->title('Counter-offer sent — the client will see it on their portal.')
                            ->warning()
                            ->send();
                    }),
                Action::make('rejectPlan')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record): bool => $record->profit_margin_status !== 'rejected')
                    ->form([
                        Textarea::make('note')->label('Reason for rejection')->required(),
                    ])
                    ->action(fn (Investment $record, array $data) => $record->update([
                        'admin_profit_note' => $data['note'],
                        'payment_plan_status' => 'rejected',
                        'profit_margin_status' => 'rejected',
                    ])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
