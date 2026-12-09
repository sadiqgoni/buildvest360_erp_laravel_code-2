<?php

namespace App\Filament\Resources\LegalDocuments\Tables;

use App\Models\LegalDocument;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class LegalDocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('document_number')
                    ->label('Ref')
                    ->searchable(),
                TextColumn::make('project.project_id')
                    ->label('Project')
                    ->sortable(),
                TextColumn::make('project.client.full_name')
                    ->label('Client')
                    ->searchable(),
                TextColumn::make('document_type')
                    ->searchable(),
                TextColumn::make('legal_status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Active' => 'success',
                        'Under Review' => 'warning',
                        'Reviewed' => 'info',
                        default => 'gray',
                    }),
                IconColumn::make('legal_reviewed')
                    ->label('Reviewed')
                    ->boolean()
                    ->state(fn (LegalDocument $record): bool => $record->legal_reviewed_at !== null),
                IconColumn::make('admin_approved')
                    ->boolean(),
                IconColumn::make('client_signed')
                    ->boolean(),
                IconColumn::make('company_signed')
                    ->label('Company Signed')
                    ->boolean()
                    ->state(fn (LegalDocument $record): bool => $record->company_signed_at !== null),
                TextColumn::make('activated_at')
                    ->dateTime()
                    ->placeholder('Not active')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('download')
                    ->label('PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (LegalDocument $record): string => route('pdf.agreement', $record))
                    ->openUrlInNewTab(),
                Action::make('legalReview')
                    ->label('Legal Review')
                    ->icon('heroicon-o-magnifying-glass')
                    ->color('info')
                    ->visible(fn (LegalDocument $record): bool => $record->legal_reviewed_at === null)
                    ->form([
                        Textarea::make('legal_remarks')->label('Review remarks'),
                    ])
                    ->action(function (LegalDocument $record, array $data): void {
                        $record->update([
                            'legal_reviewed_at' => now(),
                            'legal_officer' => Auth::user()?->name,
                            'legal_status' => 'Reviewed',
                            'legal_remarks' => $data['legal_remarks'] ?? $record->legal_remarks,
                        ]);

                        Notification::make()->title('Legal review recorded.')->success()->send();
                    }),
                Action::make('adminApprove')
                    ->label('Admin Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (LegalDocument $record): bool => ! $record->admin_approved
                        && $record->legal_reviewed_at !== null
                        && Auth::user()?->isExecutive())
                    ->requiresConfirmation()
                    ->action(fn (LegalDocument $record) => $record->update(['admin_approved' => true])),
                Action::make('companySign')
                    ->label('Company Sign')
                    ->icon('heroicon-o-pencil-square')
                    ->color('primary')
                    ->visible(fn (LegalDocument $record): bool => $record->company_signed_at === null
                        && $record->admin_approved
                        && Auth::user()?->isExecutive())
                    ->requiresConfirmation()
                    ->modalDescription('Signs this agreement on behalf of Nurussalam Dynamic Services Limited.')
                    ->action(fn (LegalDocument $record) => $record->update([
                        'company_signatory' => Auth::user()?->name,
                        'company_signed_at' => now(),
                    ])),
                Action::make('activate')
                    ->label('Activate Contract')
                    ->icon('heroicon-o-bolt')
                    ->color('success')
                    ->visible(fn (LegalDocument $record): bool => ! $record->isActive())
                    ->requiresConfirmation()
                    ->action(function (LegalDocument $record): void {
                        if (! $record->canActivate()) {
                            Notification::make()
                                ->title('Cannot activate yet')
                                ->body('Legal review, admin approval and both signatures are required before activation.')
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->update([
                            'legal_status' => 'Active',
                            'activated_at' => now(),
                        ]);

                        $record->project?->update(['project_status' => 'Active']);

                        Notification::make()
                            ->title('Contract activated — project is now live and procurement can begin.')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
