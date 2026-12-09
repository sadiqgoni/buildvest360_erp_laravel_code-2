<?php

namespace App\Filament\Resources\QuestionnaireQuestions;

use App\Filament\Concerns\RoleScopedResource;
use App\Filament\Resources\QuestionnaireQuestions\Pages\ManageQuestionnaireQuestions;
use App\Models\QuestionnaireQuestion;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class QuestionnaireQuestionResource extends Resource
{
    use RoleScopedResource;

    protected static ?string $model = QuestionnaireQuestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?string $navigationLabel = 'Questionnaire Builder';

    protected static ?string $modelLabel = 'Question';

    protected static string|\UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Question')->schema([
                Grid::make(2)->schema([
                    TextInput::make('code')
                        ->helperText('Unique key, e.g. building_type')
                        ->required()
                        ->alphaDash(),
                    Select::make('section')
                        ->options([
                            'Project Basics' => 'Project Basics',
                            'Building Details' => 'Building Details',
                            'Measurements' => 'Measurements',
                            'Materials' => 'Materials',
                            'Investment & Repayment' => 'Investment & Repayment',
                            'Land & Documents' => 'Land & Documents',
                        ])
                        ->required(),
                    TextInput::make('label')->required()->columnSpanFull(),
                    Select::make('field_type')
                        ->options([
                            'text' => 'Text',
                            'number' => 'Number',
                            'select' => 'Select (options)',
                            'textarea' => 'Long Text',
                            'date' => 'Date',
                        ])
                        ->default('text')
                        ->required()
                        ->live(),
                    TagsInput::make('options')
                        ->helperText('Only for Select questions')
                        ->visible(fn ($get): bool => $get('field_type') === 'select'),
                    TextInput::make('helper_text'),
                    TextInput::make('sort_order')->numeric()->default(0),
                    Toggle::make('is_required'),
                    Toggle::make('is_active')->default(true),
                ]),
            ]),
            Section::make('Conditional Logic')
                ->description('Show this question only when a previous answer matches — the "smart" in Smart Questionnaire.')
                ->schema([
                    Grid::make(3)->schema([
                        Select::make('depends_on_code')
                            ->label('Depends on question')
                            ->options(fn (): array => QuestionnaireQuestion::query()->orderBy('sort_order')->pluck('label', 'code')->all())
                            ->searchable()
                            ->placeholder('Always visible'),
                        Select::make('depends_on_operator')
                            ->options([
                                'equals' => 'Equals',
                                'not_equals' => 'Not equals',
                                'in' => 'One of (separate with |)',
                                'filled' => 'Has any answer',
                            ])
                            ->default('equals'),
                        TextInput::make('depends_on_value')->label('Expected answer'),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')->label('#')->sortable(),
                TextColumn::make('section')->badge()->sortable(),
                TextColumn::make('label')->searchable()->wrap(),
                TextColumn::make('code')->searchable()->toggleable(),
                TextColumn::make('field_type')->badge()->color('gray'),
                TextColumn::make('depends_on_code')->label('Condition')->placeholder('Always')
                    ->formatStateUsing(fn ($record): string => $record->depends_on_code
                        ? "{$record->depends_on_code} {$record->depends_on_operator} {$record->depends_on_value}"
                        : 'Always'),
                IconColumn::make('is_required')->boolean(),
                IconColumn::make('is_active')->boolean(),
            ])
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('section')->options([
                    'Project Basics' => 'Project Basics',
                    'Building Details' => 'Building Details',
                    'Measurements' => 'Measurements',
                    'Materials' => 'Materials',
                    'Investment & Repayment' => 'Investment & Repayment',
                    'Land & Documents' => 'Land & Documents',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageQuestionnaireQuestions::route('/'),
        ];
    }
}
