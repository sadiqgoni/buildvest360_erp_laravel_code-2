<?php

namespace App\Filament\Resources\Applications\Pages;

use App\Filament\Resources\Applications\QuestionnaireResponseResource;
use Filament\Resources\Pages\ManageRecords;

class ManageQuestionnaireResponses extends ManageRecords
{
    protected static string $resource = QuestionnaireResponseResource::class;
}
