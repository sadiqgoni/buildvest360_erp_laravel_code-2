<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;

class Delivery extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'delivery_number',
        'purchase_order_id',
        'delivered_at',
        'received_by',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'delivered_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Delivery $delivery): void {
            if (blank($delivery->delivery_number)) {
                $delivery->delivery_number = 'DLV-' . now()->year . '-' . str_pad((string) (static::count() + 1), 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
}
