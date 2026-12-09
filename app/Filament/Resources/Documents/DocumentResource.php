<?php

namespace App\Filament\Resources\Documents;

use App\Filament\Concerns\RoleScopedResource;
use App\Filament\Resources\Documents\Pages\ManageDocuments;
use App\Models\Client;
use App\Models\Document;
use App\Models\Project;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class DocumentResource extends Resource
{
    use RoleScopedResource;

    protected static ?string $model = Document::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolderOpen;

    protected static ?string $navigationLabel = 'Document Vault';

    protected static string|\UnitEnum|null $navigationGroup = 'CRM & Projects';

    protected static ?int $navigationSort = 6;

    protected static function managedByRoles(): ?array
    {
        return [
            Roles::SITE_ENGINEER,
            Roles::QUANTITY_SURVEYOR,
            Roles::PROCUREMENT_OFFICER,
            Roles::FINANCE_OFFICER,
            Roles::LEGAL_OFFICER,
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            MorphToSelect::make('documentable')
                ->label('Belongs to')
                ->types([
                    MorphToSelect\Type::make(Client::class)->titleAttribute('full_name'),
                    MorphToSelect\Type::make(Project::class)->titleAttribute('project_id'),
                ])
                ->searchable()
                ->required()
                ->columnSpanFull(),
            Grid::make(2)->schema([
                Select::make('document_type')
                    ->options(array_combine(Document::TYPES, Document::TYPES))
                    ->required(),
                TextInput::make('title')->required(),
            ]),
            FileUpload::make('file_path')
                ->label('File')
                ->disk('public')
                ->directory('documents')
                ->required()
                ->columnSpanFull(),
            Toggle::make('client_visible')->default(true),
            Textarea::make('remarks')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->wrap(),
                TextColumn::make('document_type')->badge()->searchable(),
                TextColumn::make('documentable.full_name')
                    ->label('Owner')
                    ->state(fn (Document $record): string => $record->documentable?->full_name
                        ?? $record->documentable?->project_id
                        ?? '-'),
                IconColumn::make('client_visible')->boolean(),
                TextColumn::make('uploaded_by')->placeholder('-'),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('document_type')->options(array_combine(Document::TYPES, Document::TYPES)),
            ])
            ->recordActions([
                Action::make('download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (Document $record): string => Storage::disk('public')->url($record->file_path))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageDocuments::route('/'),
        ];
    }
}
