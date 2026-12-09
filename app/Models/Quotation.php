<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;

class Quotation extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'quotation_number',
        'rfq_id',
        'supplier_id',
        'total_amount',
        'delivery_days',
        'valid_until',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'valid_until' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Quotation $quotation): void {
            if (blank($quotation->quotation_number)) {
                $quotation->quotation_number = 'QTN-' . now()->year . '-' . str_pad((string) (static::count() + 1), 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function rfq()
    {
        return $this->belongsTo(Rfq::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items()
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function recalculateTotal(): void
    {
        $this->forceFill(['total_amount' => $this->items()->sum('total_price')])->saveQuietly();
    }
}
