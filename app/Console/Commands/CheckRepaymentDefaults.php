<?php

namespace App\Console\Commands;

use App\Models\Investment;
use App\Models\LegalNotice;
use App\Services\AgreementGenerator;
use Illuminate\Console\Command;

class CheckRepaymentDefaults extends Command
{
    protected $signature = 'buildvest:check-defaults';

    protected $description = 'Mark overdue installments and draft default notices for projects with 2+ missed payments';

    public function handle(AgreementGenerator $generator): int
    {
        $flagged = 0;

        Investment::query()
            ->where('profit_margin_status', 'approved')
            ->with(['project.client', 'repaymentSchedules'])
            ->each(function (Investment $investment) use ($generator, &$flagged): void {
                $investment->repaymentSchedules()
                    ->where('status', 'Pending')
                    ->whereDate('due_date', '<', now()->toDateString())
                    ->update(['status' => 'Overdue']);

                $missed = $investment->missedInstallments();

                if ($missed < 2 || ! $investment->project) {
                    return;
                }

                $hasOpenNotice = $investment->project->legalNotices()
                    ->whereIn('status', ['Draft', 'Sent'])
                    ->exists();

                if ($hasOpenNotice) {
                    return;
                }

                LegalNotice::query()->create([
                    'project_id' => $investment->project_id,
                    'notice_type' => 'Notice of Default',
                    'body' => $generator->generateDefaultNoticeBody($investment->project, $missed, $investment->outstandingBalance()),
                    'outstanding_amount' => $investment->outstandingBalance(),
                    'missed_installments' => $missed,
                    'status' => 'Draft',
                    'issued_by' => 'System (automatic default monitoring)',
                ]);

                $flagged++;
            });

        $this->info("Default check complete. New notices drafted: {$flagged}.");

        return self::SUCCESS;
    }
}
