<?php

namespace App\Services;

use App\Models\Investment;
use App\Models\RepaymentSchedule;
use Illuminate\Support\Carbon;

class RepaymentScheduleService
{
    /**
     * Generate (or regenerate) the monthly installment plan for an approved investment.
     * Existing installments with payments recorded are preserved.
     */
    public function generate(Investment $investment, ?Carbon $firstDueDate = null): void
    {
        $months = max((int) $investment->repayment_duration_months, 1);
        $monthly = round((float) $investment->total_amount_payable / $months, 2);
        $firstDueDate ??= now()->addMonth()->startOfMonth()->addDays(
            max((int) $investment->payment_day - 1, 0)
        );

        $investment->repaymentSchedules()
            ->where('amount_paid', 0)
            ->delete();

        $existing = $investment->repaymentSchedules()->pluck('installment_number')->all();

        for ($i = 1; $i <= $months; $i++) {
            if (in_array($i, $existing, true)) {
                continue;
            }

            $amount = $i === $months
                ? round((float) $investment->total_amount_payable - $monthly * ($months - 1), 2)
                : $monthly;

            RepaymentSchedule::query()->create([
                'investment_id' => $investment->id,
                'installment_number' => $i,
                'due_date' => $firstDueDate->copy()->addMonthsNoOverflow($i - 1),
                'amount_due' => $amount,
                'status' => 'Pending',
            ]);
        }
    }
}
