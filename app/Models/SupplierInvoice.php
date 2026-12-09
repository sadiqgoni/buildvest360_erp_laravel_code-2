<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;

class SupplierInvoice extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'invoice_number',
        'supplier_id',
        'purchase_order_id',
        'amount',
        'invoice_date',
        'status',
        'paid_at',
        'payment_reference',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'paid_at' => 'date',
        ];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
}
