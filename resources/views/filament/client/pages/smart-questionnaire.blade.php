<x-filament-panels::page>
    @if ($applicationStatus === 'Submitted')
        <div class="rounded-xl border border-success-300 bg-success-50 p-4 text-success-800">
            <strong>Application {{ $applicationId }} submitted.</strong>
            Our team is reviewing it — you can still update your answers below and re-submit if anything changes.
        </div>
    @elseif ($applicationId)
        <div class="rounded-xl border border-warning-300 bg-warning-50 p-4 text-warning-800">
            <strong>Draft {{ $applicationId }} in progress.</strong>
            Your answers are saved — continue where you stopped.
        </div>
    @endif

    <form wire:submit="submitApplication" class="space-y-6">
        {{ $this->form }}

        <div class="flex flex-wrap gap-3">
            <x-filament::button type="button" color="gray" wire:click="saveDraft">
                Save &amp; Continue Later
            </x-filament::button>

            <x-filament::button type="submit" color="primary">
                Submit Application
            </x-filament::button>
        </div>
    </form>

    <x-filament-actions::modals />
</x-filament-panels::page>
