<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = ['supplier_code','supplier_name','contact_person','phone','email','address','category','bank_name','bank_account_number','bank_account_name','status'];

    protected static function booted(): void
    {
        static::creating(function (Supplier $supplier): void {
            if (blank($supplier->supplier_code)) {
                $supplier->supplier_code = 'SUP-' . now()->year . '-' . str_pad((string) (static::count() + 1), 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function portalUsers()
    {
        return $this->hasMany(User::class);
    }

    public function rfqs()
    {
        return $this->belongsToMany(Rfq::class, 'rfq_supplier')->withPivot('invited_at');
    }

    public function quotations()
    {
        return $this->hasMany(Quotation::class);
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function invoices()
    {
        return $this->hasMany(SupplierInvoice::class);
    }
}
