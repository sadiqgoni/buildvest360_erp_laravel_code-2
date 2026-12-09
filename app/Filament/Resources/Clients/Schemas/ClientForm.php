<?php

namespace App\Filament\Resources\Clients\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ClientForm
{
    public const NIGERIAN_STATES = [
        'Kano', 'Kaduna', 'Katsina', 'Jigawa', 'Bauchi', 'Gombe', 'Borno', 'Yobe',
        'Sokoto', 'Zamfara', 'Kebbi', 'Adamawa', 'Taraba', 'Plateau', 'Nasarawa',
        'Niger', 'Benue', 'Kogi', 'Kwara', 'Abuja FCT',
        'Lagos', 'Ogun', 'Oyo', 'Osun', 'Ondo', 'Ekiti', 'Edo', 'Delta', 'Anambra',
        'Enugu', 'Ebonyi', 'Imo', 'Abia', 'Rivers', 'Bayelsa', 'Cross River',
        'Akwa Ibom',
    ];

    public static function configure(Schema $schema): Schema
    {
        $states = array_combine(self::NIGERIAN_STATES, self::NIGERIAN_STATES);

        return $schema
            ->components([
                Hidden::make('client_id'),
                Section::make('Client Biodata')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('full_name')
                                ->label('Client Name')
                                ->required(),
                            Select::make('gender')
                                ->options(['Male' => 'Male', 'Female' => 'Female']),
                            DatePicker::make('date_of_birth'),
                            TextInput::make('email')
                                ->label('Email Address')
                                ->email()
                                ->required(),
                            TextInput::make('phone')
                                ->tel()
                                ->required(),
                            TextInput::make('alternative_phone')->tel(),
                        ]),
                    ]),
                Section::make('Employment')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('occupation'),
                            TextInput::make('employer'),
                            TextInput::make('job_title'),
                            TextInput::make('monthly_income')->prefix('₦'),
                        ]),
                        Textarea::make('office_address')->columnSpanFull(),
                    ]),
                Section::make('Residence')
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('state')
                                ->options($states)
                                ->searchable()
                                ->required(),
                            TextInput::make('lga')
                                ->label('LGA')
                                ->required(),
                            TextInput::make('ward'),
                            Select::make('house_ownership')
                                ->options([
                                    'Owned' => 'Owned',
                                    'Rented' => 'Rented',
                                    'Family House' => 'Family House',
                                ]),
                        ]),
                        Textarea::make('residential_address')
                            ->required()
                            ->columnSpanFull(),
                        Textarea::make('landmark')
                            ->columnSpanFull(),
                    ]),
                Section::make('KYC & Identification')
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('id_type')
                                ->options([
                                    'NIN' => 'NIN',
                                    'National ID Card' => 'National ID Card',
                                    'Driver\'s Licence' => 'Driver\'s Licence',
                                    'International Passport' => 'International Passport',
                                    'Voter\'s Card' => 'Voter\'s Card',
                                ]),
                            TextInput::make('id_number'),
                            Select::make('title_document_type')
                                ->label('Land Title Document')
                                ->options([
                                    'C of O' => 'Certificate of Occupancy (C of O)',
                                    'R of O' => 'Right of Occupancy (R of O)',
                                    'Deed of Assignment' => 'Deed of Assignment',
                                    'Allocation Letter' => 'Allocation Letter',
                                    'None' => 'None yet',
                                ]),
                            Select::make('kyc_status')
                                ->options([
                                    'Pending' => 'Pending',
                                    'Verified' => 'Verified',
                                    'Rejected' => 'Rejected',
                                ])
                                ->default('Pending'),
                            Select::make('status')
                                ->options([
                                    'Active' => 'Active',
                                    'Prospect' => 'Prospect',
                                    'Inactive' => 'Inactive',
                                ])
                                ->default('Active')
                                ->required(),
                        ]),
                    ]),
                Section::make('Guarantors / Next of Kin')
                    ->schema([
                        Repeater::make('guarantors')
                            ->relationship()
                            ->hiddenLabel()
                            ->schema([
                                Grid::make(3)->schema([
                                    TextInput::make('full_name')->required(),
                                    TextInput::make('relationship'),
                                    TextInput::make('phone')->tel(),
                                    TextInput::make('occupation'),
                                    TextInput::make('employer'),
                                    Toggle::make('is_next_of_kin')->inline(false),
                                ]),
                                Textarea::make('address')->columnSpanFull(),
                            ])
                            ->defaultItems(0)
                            ->itemLabel(fn (array $state): ?string => $state['full_name'] ?? null),
                    ]),
            ]);
    }
}
