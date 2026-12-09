<?php

namespace App\Filament\Client\Resources\Investments\Tables;

use App\Models\Investment;
use App\Services\AgreementGenerator;
use App\Services\RepaymentScheduleService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InvestmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('project.project_id')
                    ->label('Project Ref')
                    ->sortable(),
                TextColumn::make('financing_mode'),
                TextColumn::make('client_initial_contribution')
                    ->money('NGN')
                    ->sortable(),
                TextColumn::make('client_proposed_profit_margin')
                    ->label('Your Proposed %')
                    ->suffix('%')
                    ->placeholder('-'),
                TextColumn::make('admin_approved_profit_margin')
                    ->label('Company Offer %')
                    ->suffix('%')
                    ->placeholder('-'),
                TextColumn::make('total_amount_payable')
                    ->money('NGN')
                    ->sortable(),
                TextColumn::make('monthly_contribution')
                    ->money('NGN')
                    ->sortable(),
                TextColumn::make('payment_plan_status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved', 'completed' => 'success',
                        'countered' => 'warning',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->label('Update Preference')
                    ->visible(fn ($record): bool => in_array($record->payment_plan_status, ['proposed', 'countered'], true)),
                Action::make('acceptCounter')
                    ->label('Accept Company Offer')
                    ->icon('heroicon-o-hand-thumb-up')
                    ->color('success')
                    ->visible(fn (Investment $record): bool => $record->profit_margin_status === 'countered')
                    ->requiresConfirmation()
                    ->modalHeading('Accept Counter-Offer')
                    ->modalDescription(fn (Investment $record): string => 'You are accepting a profit margin of '
                        . $record->admin_approved_profit_margin
                        . '%. Your repayment schedule and agreement will be generated from this offer.')
                    ->action(function (Investment $record): void {
                        $record->update([
                            'profit_margin_status' => 'approved',
                            'payment_plan_status' => 'approved',
                            'client_accepted_at' => now(),
                        ]);

                        app(RepaymentScheduleService::class)->generate($record->fresh());

                        if ($record->project && $record->project->legalDocuments()->count() === 0) {
                            app(AgreementGenerator::class)->generateForProject($record->project);
                        }

                        Notification::make()
                            ->title('Offer accepted — your repayment plan and agreement draft are ready.')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                //
            ]);
    }
}
