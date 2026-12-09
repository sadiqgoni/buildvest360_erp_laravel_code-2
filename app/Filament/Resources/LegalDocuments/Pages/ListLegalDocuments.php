<?php

namespace App\Filament\Resources\LegalDocuments\Pages;

use App\Filament\Resources\LegalDocuments\LegalDocumentResource;
use App\Models\Project;
use App\Services\AgreementGenerator;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListLegalDocuments extends ListRecords
{
    protected static string $resource = LegalDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateAgreement')
                ->label('Generate Agreement from Project')
                ->icon('heroicon-o-sparkles')
                ->color('primary')
                ->form([
                    Select::make('project_id')
                        ->label('Project')
                        ->options(fn (): array => Project::query()
                            ->with('client')
                            ->get()
                            ->mapWithKeys(fn (Project $project): array => [
                                $project->id => $project->project_id . ' — ' . ($project->client?->full_name ?? ''),
                            ])
                            ->all())
                        ->searchable()
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $project = Project::query()->findOrFail($data['project_id']);
                    $document = app(AgreementGenerator::class)->generateForProject($project);

                    Notification::make()
                        ->title("Agreement {$document->document_number} drafted from project and investment data.")
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
