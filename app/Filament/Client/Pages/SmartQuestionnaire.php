<?php

namespace App\Filament\Client\Pages;

use App\Models\QuestionnaireQuestion;
use App\Models\QuestionnaireResponse;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class SmartQuestionnaire extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Project Application';

    protected static string|\UnitEnum|null $navigationGroup = 'My Workspace';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Smart Project Application';

    protected string $view = 'filament.client.pages.smart-questionnaire';

    public ?array $data = [];

    public ?string $applicationStatus = null;

    public ?string $applicationId = null;

    public function mount(): void
    {
        $response = $this->currentDraft();

        $this->applicationStatus = $response?->status;
        $this->applicationId = $response?->application_id;

        $this->form->fill($response?->answers ?? []);
    }

    public function form(Schema $schema): Schema
    {
        $sections = $this->questions()
            ->groupBy('section')
            ->map(fn (Collection $questions, string $section) => Section::make($section)
                ->columns(2)
                ->schema($questions->map(fn (QuestionnaireQuestion $question) => $this->makeField($question))->all()))
            ->values()
            ->all();

        return $schema
            ->components($sections)
            ->statePath('data');
    }

    protected function makeField(QuestionnaireQuestion $question): mixed
    {
        $field = match ($question->field_type) {
            'number' => TextInput::make($question->code)->numeric(),
            'select' => Select::make($question->code)
                ->options(array_combine($question->options ?? [], $question->options ?? []))
                ->native(false),
            'textarea' => Textarea::make($question->code),
            'date' => DatePicker::make($question->code),
            default => TextInput::make($question->code),
        };

        $field = $field
            ->label($question->label)
            ->helperText($question->helper_text)
            ->live();

        if (filled($question->depends_on_code)) {
            $field = $field->visible(function (Get $get) use ($question): bool {
                return $question->isVisible([
                    $question->depends_on_code => $get($question->depends_on_code),
                ]);
            });
        }

        return $field;
    }

    protected function questions(): Collection
    {
        return QuestionnaireQuestion::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    protected function currentDraft(): ?QuestionnaireResponse
    {
        return QuestionnaireResponse::query()
            ->where('client_id', Auth::user()?->client_id)
            ->whereIn('status', ['Draft', 'Submitted'])
            ->latest()
            ->first();
    }

    public function saveDraft(): void
    {
        $this->persist('Draft');

        Notification::make()
            ->title('Progress saved — you can continue any time.')
            ->success()
            ->send();
    }

    public function submitApplication(): void
    {
        $response = $this->persist('Submitted', submittedNow: true);

        Notification::make()
            ->title("Application {$response->application_id} submitted!")
            ->body('Our team will verify your measurements and prepare your cost estimate.')
            ->success()
            ->send();

        $this->applicationStatus = 'Submitted';
        $this->applicationId = $response->application_id;
    }

    protected function persist(string $status, bool $submittedNow = false): QuestionnaireResponse
    {
        $answers = collect($this->form->getState())
            ->filter(fn ($value): bool => $value !== null && $value !== '')
            ->all();

        $visibleQuestions = $this->questions()->filter(fn (QuestionnaireQuestion $q): bool => $q->isVisible($answers));
        $answered = $visibleQuestions->filter(fn (QuestionnaireQuestion $q): bool => filled($answers[$q->code] ?? null));
        $progress = $visibleQuestions->count() > 0
            ? (int) round($answered->count() / $visibleQuestions->count() * 100)
            : 0;

        $response = $this->currentDraft() ?? new QuestionnaireResponse([
            'client_id' => Auth::user()?->client_id,
        ]);

        $response->fill([
            'answers' => $answers,
            'progress_percent' => $progress,
            'status' => $response->status === 'Submitted' ? 'Submitted' : $status,
        ]);

        if ($submittedNow) {
            $response->status = 'Submitted';
            $response->submitted_at = now();
        }

        $response->client_id ??= Auth::user()?->client_id;
        $response->save();

        return $response;
    }
}
