<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BoqItem extends Model
{
    protected $fillable = [
        'boq_id',
        'category',
        'description',
        'unit',
        'quantity',
        'rate',
        'amount',
        'cost_type',
        'responsibility',
    ];

    protected static function booted(): void
    {
        static::saving(function (BoqItem $item): void {
            $item->amount = (float) $item->quantity * (float) $item->rate;
        });

        static::saved(fn (BoqItem $item) => $item->boq?->recalculateTotals());
        static::deleted(fn (BoqItem $item) => $item->boq?->recalculateTotals());
    }

    public function boq()
    {
        return $this->belongsTo(Boq::class);
    }
}
