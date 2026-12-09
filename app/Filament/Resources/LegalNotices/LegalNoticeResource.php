<?php

namespace App\Filament\Resources\LegalNotices;

use App\Filament\Concerns\RoleScopedResource;
use App\Filament\Resources\LegalNotices\Pages\ManageLegalNotices;
use App\Models\LegalNotice;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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
use Illuminate\Support\Facades\Auth;

class LegalNoticeResource extends Resource
{
    use RoleScopedResource;

    protected static ?string $model = LegalNotice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?string $navigationLabel = 'Default Notices';

    protected static string|\UnitEnum|null $navigationGroup = 'Legal & Compliance';

    protected static ?int $navigationSort = 2;

    protected static function managedByRoles(): ?array
    {
        return [Roles::LEGAL_OFFICER];
    }

    protected static function alsoViewableByRoles(): array
    {
        return [Roles::FINANCE_OFFICER];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                Select::make('project_id')
                    ->relationship('project', 'project_id')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('notice_type')
                    ->options([
                        'Notice of Default' => 'Notice of Default',
                        'Final Demand' => 'Final Demand',
                        'Legal Action' => 'Legal Action',
                        'Dispute' => 'Dispute',
                    ])
                    ->default('Notice of Default')
                    ->required(),
                TextInput::make('outstanding_amount')->numeric()->prefix('₦'),
                TextInput::make('missed_installments')->numeric()->default(0),
            ]),
            RichEditor::make('body')->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Notice')->schema([
                Grid::make(3)->schema([
                    TextEntry::make('notice_number')->label('Notice Ref'),
                    TextEntry::make('project.project_id')->label('Project'),
                    TextEntry::make('project.client.full_name')->label('Client'),
                    TextEntry::make('notice_type')->badge(),
                    TextEntry::make('outstanding_amount')->money('NGN'),
                    TextEntry::make('missed_installments'),
                    TextEntry::make('status')->badge(),
                    TextEntry::make('sent_at')->dateTime()->placeholder('-'),
                    TextEntry::make('issued_by')->placeholder('-'),
                ]),
                TextEntry::make('body')->html()->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('notice_number')->label('Ref')->searchable(),
                TextColumn::make('project.project_id')->label('Project')->searchable(),
                TextColumn::make('project.client.full_name')->label('Client')->searchable(),
                TextColumn::make('notice_type')->badge()->color(fn (string $state): string => match ($state) {
                    'Final Demand' => 'danger',
                    'Legal Action' => 'danger',
                    default => 'warning',
                }),
                TextColumn::make('outstanding_amount')->money('NGN'),
                TextColumn::make('missed_installments')->label('Missed'),
                TextColumn::make('status')->badge()->color(fn (string $state): string => match ($state) {
                    'Sent' => 'info',
                    'Resolved' => 'success',
                    default => 'gray',
                }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'Draft' => 'Draft',
                    'Sent' => 'Sent',
                    'Resolved' => 'Resolved',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('send')
                    ->label('Send to Client')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->visible(fn (LegalNotice $record): bool => $record->status === 'Draft')
                    ->requiresConfirmation()
                    ->action(function (LegalNotice $record): void {
                        $record->update([
                            'status' => 'Sent',
                            'sent_at' => now(),
                            'issued_by' => Auth::user()?->name,
                        ]);

                        Notification::make()
                            ->title('Notice issued — visible on the client portal.')
                            ->success()
                            ->send();
                    }),
                Action::make('escalate')
                    ->label('Escalate to Final Demand')
                    ->icon('heroicon-o-fire')
                    ->color('danger')
                    ->visible(fn (LegalNotice $record): bool => $record->notice_type === 'Notice of Default' && $record->status === 'Sent')
                    ->requiresConfirmation()
                    ->action(function (LegalNotice $record): void {
                        LegalNotice::query()->create([
                            'project_id' => $record->project_id,
                            'notice_type' => 'Final Demand',
                            'body' => $record->body,
                            'outstanding_amount' => $record->outstanding_amount,
                            'missed_installments' => $record->missed_installments,
                            'status' => 'Draft',
                            'issued_by' => Auth::user()?->name,
                        ]);

                        Notification::make()
                            ->title('Final Demand drafted from this notice.')
                            ->warning()
                            ->send();
                    }),
                Action::make('resolve')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (LegalNotice $record): bool => $record->status === 'Sent')
                    ->requiresConfirmation()
                    ->action(fn (LegalNotice $record) => $record->update(['status' => 'Resolved'])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLegalNotices::route('/'),
        ];
    }
}
