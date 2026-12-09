<?php

namespace App\Filament\Resources\QuestionnaireQuestions\Pages;

use App\Filament\Resources\QuestionnaireQuestions\QuestionnaireQuestionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageQuestionnaireQuestions extends ManageRecords
{
    protected static string $resource = QuestionnaireQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
