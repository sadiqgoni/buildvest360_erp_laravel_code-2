<?php

namespace App\Filament\Resources\Applications;

use App\Filament\Concerns\RoleScopedResource;
use App\Filament\Resources\Applications\Pages\ManageQuestionnaireResponses;
use App\Models\QuestionnaireQuestion;
use App\Models\QuestionnaireResponse;
use App\Services\ApplicationConverter;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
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

class QuestionnaireResponseResource extends Resource
{
    use RoleScopedResource;

    protected static ?string $model = QuestionnaireResponse::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Client Applications';

    protected static ?string $modelLabel = 'Client Application';

    protected static string|\UnitEnum|null $navigationGroup = 'CRM & Projects';

    protected static ?int $navigationSort = 2;

    protected static function managedByRoles(): ?array
    {
        return [Roles::SITE_ENGINEER, Roles::QUANTITY_SURVEYOR];
    }

    protected static function alsoViewableByRoles(): array
    {
        return Roles::STAFF;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Application')->schema([
                Grid::make(3)->schema([
                    TextEntry::make('application_id')->label('Application Ref'),
                    TextEntry::make('client.full_name')->label('Client'),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('progress_percent')->suffix('%'),
                    TextEntry::make('submitted_at')->dateTime()->placeholder('Not yet submitted'),
                    TextEntry::make('project.project_id')->label('Linked Project')->placeholder('-'),
                ]),
            ]),
            Section::make('Smart Questionnaire Answers')->schema([
                TextEntry::make('answers')
                    ->hiddenLabel()
                    ->state(function (QuestionnaireResponse $record): string {
                        $questions = QuestionnaireQuestion::query()
                            ->orderBy('sort_order')
                            ->get()
                            ->keyBy('code');

                        return collect($record->answers ?? [])
                            ->map(function ($value, $code) use ($questions): string {
                                $label = $questions[$code]->label ?? $code;
                                $value = is_array($value) ? implode(', ', $value) : (string) $value;

                                return "• {$label}: {$value}";
                            })
                            ->implode("\n");
                    })
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('application_id')->label('Application Ref')->searchable(),
                TextColumn::make('client.full_name')->label('Client')->searchable(),
                TextColumn::make('progress_percent')->label('Progress')->suffix('%'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'Submitted' => 'warning',
                    'Converted to Project' => 'success',
                    default => 'gray',
                }),
                TextColumn::make('submitted_at')->dateTime()->sortable()->placeholder('-'),
                TextColumn::make('project.project_id')->label('Project')->placeholder('-'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'Draft' => 'Draft',
                    'Submitted' => 'Submitted',
                    'Converted to Project' => 'Converted to Project',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('convertToProject')
                    ->label('Convert to Project')
                    ->icon('heroicon-o-arrow-right-circle')
                    ->color('success')
                    ->visible(fn (QuestionnaireResponse $record): bool => $record->status === 'Submitted')
                    ->requiresConfirmation()
                    ->modalDescription('This registers a project with the client\'s measurements, material responsibilities and investment proposal from the questionnaire.')
                    ->action(function (QuestionnaireResponse $record): void {
                        $project = app(ApplicationConverter::class)->convert($record);

                        Notification::make()
                            ->title("Project {$project->project_id} registered from application.")
                            ->success()
                            ->send();
                    }),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageQuestionnaireResponses::route('/'),
        ];
    }
}
