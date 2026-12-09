<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'po_number',
        'project_id',
        'supplier_id',
        'quotation_id',
        'total_amount',
        'expected_delivery_date',
        'status',
        'issued_by',
        'terms',
    ];

    protected function casts(): array
    {
        return [
            'expected_delivery_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PurchaseOrder $po): void {
            if (blank($po->po_number)) {
                $po->po_number = 'PO-' . now()->year . '-' . str_pad((string) (static::count() + 1), 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function quotation()
    {
        return $this->belongsTo(Quotation::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function deliveries()
    {
        return $this->hasMany(Delivery::class);
    }

    public function invoices()
    {
        return $this->hasMany(SupplierInvoice::class);
    }
}
