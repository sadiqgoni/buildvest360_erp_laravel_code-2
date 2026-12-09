<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use App\Services\PaymentAllocator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory, RecordsAudit;

    protected $fillable = [
        'project_id',
        'amount_paid',
        'payment_date',
        'payment_method',
        'reference_number',
        'receipt_number',
        'payment_type',
        'recorded_by',
        'status',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'payment_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Payment $payment): void {
            if (blank($payment->receipt_number)) {
                $payment->receipt_number = 'RCP-' . now()->year . '-' . str_pad((string) (static::count() + 1), 5, '0', STR_PAD_LEFT);
            }
        });

        static::created(function (Payment $payment): void {
            if ($payment->status === 'Confirmed') {
                app(PaymentAllocator::class)->allocate($payment);
            }
        });
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
