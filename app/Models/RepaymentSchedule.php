<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RepaymentSchedule extends Model
{
    protected $fillable = [
        'investment_id',
        'installment_number',
        'due_date',
        'amount_due',
        'amount_paid',
        'status',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'paid_at' => 'date',
        ];
    }

    public function investment()
    {
        return $this->belongsTo(Investment::class);
    }

    public function balance(): float
    {
        return max((float) $this->amount_due - (float) $this->amount_paid, 0);
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'Paid' && $this->due_date->isPast();
    }
}
