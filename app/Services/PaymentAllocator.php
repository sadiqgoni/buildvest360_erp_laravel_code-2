<?php

namespace App\Services;

use App\Models\Payment;

class PaymentAllocator
{
    /**
     * Apply a confirmed payment to the oldest unpaid installments,
     * so outstanding balances update automatically (critical business rule).
     */
    public function allocate(Payment $payment): void
    {
        $investment = $payment->project?->investment;

        if (! $investment) {
            return;
        }

        $remaining = (float) $payment->amount_paid;

        $installments = $investment->repaymentSchedules()
            ->where('status', '!=', 'Paid')
            ->orderBy('installment_number')
            ->get();

        foreach ($installments as $installment) {
            if ($remaining <= 0) {
                break;
            }

            $due = $installment->balance();
            $applied = min($due, $remaining);
            $remaining -= $applied;

            $newPaid = (float) $installment->amount_paid + $applied;
            $isSettled = $newPaid >= (float) $installment->amount_due - 0.01;

            $installment->forceFill([
                'amount_paid' => $newPaid,
                'status' => $isSettled ? 'Paid' : 'Partly Paid',
                'paid_at' => $isSettled ? $payment->payment_date : $installment->paid_at,
            ])->saveQuietly();
        }

        if ($investment->outstandingBalance() <= 0.01) {
            $investment->forceFill(['payment_plan_status' => 'completed'])->saveQuietly();
        }
    }
}
