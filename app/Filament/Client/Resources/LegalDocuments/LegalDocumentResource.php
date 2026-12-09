<?php

namespace App\Filament\Client\Resources\LegalDocuments;

use App\Filament\Client\Resources\LegalDocuments\Pages\ManageLegalDocuments;
use App\Models\LegalDocument;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class LegalDocumentResource extends Resource
{
    protected static ?string $model = LegalDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?string $navigationLabel = 'My Agreements';

    protected static string|\UnitEnum|null $navigationGroup = 'Finance & Approvals';

    protected static ?int $navigationSort = 4;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('project', fn (Builder $query): Builder => $query->where('client_id', Auth::user()?->client_id));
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

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Agreement')->schema([
                Grid::make(3)->schema([
                    TextEntry::make('document_number')->label('Ref'),
                    TextEntry::make('document_type'),
                    TextEntry::make('legal_status')->badge(),
                    TextEntry::make('client_signed_at')->dateTime()->placeholder('Awaiting your signature'),
                    TextEntry::make('company_signed_at')->dateTime()->placeholder('Awaiting company signature'),
                    TextEntry::make('activated_at')->dateTime()->placeholder('Not yet active'),
                ]),
                TextEntry::make('document_body')->hiddenLabel()->html()->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('document_number')->label('Ref'),
                TextColumn::make('document_title')->wrap()->searchable(),
                TextColumn::make('legal_status')->badge()->color(fn (string $state): string => match ($state) {
                    'Active' => 'success',
                    default => 'warning',
                }),
                IconColumn::make('client_signed')->label('You Signed')->boolean(),
                TextColumn::make('activated_at')->dateTime()->placeholder('Not active'),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('download')
                    ->label('Download PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (LegalDocument $record): string => route('pdf.agreement', $record))
                    ->openUrlInNewTab(),
                Action::make('sign')
                    ->label('Sign Agreement')
                    ->icon('heroicon-o-pencil-square')
                    ->color('success')
                    ->visible(fn (LegalDocument $record): bool => ! $record->client_signed
                        && $record->legal_reviewed_at !== null)
                    ->form([
                        TextInput::make('signature_name')
                            ->label('Type your full legal name as your signature')
                            ->required(),
                        Checkbox::make('consent')
                            ->label('I have read and agree to the terms of this agreement, and I understand this constitutes my digital signature.')
                            ->accepted(),
                    ])
                    ->modalHeading('Digital Signature')
                    ->action(function (LegalDocument $record, array $data): void {
                        if (strcasecmp(trim($data['signature_name']), trim((string) $record->project?->client?->full_name)) !== 0) {
                            Notification::make()
                                ->title('Signature name must match your registered full name.')
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->update([
                            'client_signed' => true,
                            'client_signature_name' => $data['signature_name'],
                            'client_signature_ip' => request()->ip(),
                            'client_signed_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Agreement signed. The company will countersign and activate your contract.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLegalDocuments::route('/'),
        ];
    }
}
