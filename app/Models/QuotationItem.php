<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuotationItem extends Model
{
    protected $fillable = [
        'quotation_id',
        'rfq_item_id',
        'item_name',
        'quantity',
        'unit',
        'unit_price',
        'total_price',
    ];

    protected static function booted(): void
    {
        static::saving(function (QuotationItem $item): void {
            $item->total_price = (float) $item->quantity * (float) $item->unit_price;
        });

        static::saved(fn (QuotationItem $item) => $item->quotation?->recalculateTotal());
        static::deleted(fn (QuotationItem $item) => $item->quotation?->recalculateTotal());
    }

    public function quotation()
    {
        return $this->belongsTo(Quotation::class);
    }

    public function rfqItem()
    {
        return $this->belongsTo(RfqItem::class);
    }
}
