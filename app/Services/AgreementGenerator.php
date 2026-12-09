<?php

namespace App\Services;

use App\Models\LegalDocument;
use App\Models\Project;

class AgreementGenerator
{
    /**
     * Generate a Construction Finance Agreement draft from project + investment data.
     */
    public function generateForProject(Project $project): LegalDocument
    {
        $client = $project->client;
        $investment = $project->investment;

        $naira = fn ($amount): string => '₦' . number_format((float) $amount, 2);
        $margin = $investment?->admin_approved_profit_margin ?? $investment?->client_proposed_profit_margin ?? 0;

        $body = view('legal.agreement-template', [
            'project' => $project,
            'client' => $client,
            'investment' => $investment,
            'naira' => $naira,
            'margin' => $margin,
            'generatedOn' => now(),
        ])->render();

        return LegalDocument::query()->create([
            'project_id' => $project->id,
            'document_type' => 'Construction Finance Agreement',
            'document_title' => 'Construction Finance Agreement — ' . $project->project_id . ' (' . ($client?->full_name ?? 'Client') . ')',
            'document_body' => $body,
            'legal_status' => 'Draft',
        ]);
    }

    /**
     * Generate a default notice body for a project in arrears.
     */
    public function generateDefaultNoticeBody(Project $project, int $missedInstallments, float $outstanding): string
    {
        return view('legal.default-notice-template', [
            'project' => $project,
            'client' => $project->client,
            'missedInstallments' => $missedInstallments,
            'outstanding' => $outstanding,
            'generatedOn' => now(),
        ])->render();
    }
}
