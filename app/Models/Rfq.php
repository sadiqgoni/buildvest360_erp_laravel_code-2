<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;

class Rfq extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'rfq_number',
        'project_id',
        'title',
        'description',
        'quotation_deadline',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'quotation_deadline' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Rfq $rfq): void {
            if (blank($rfq->rfq_number)) {
                $rfq->rfq_number = 'RFQ-' . now()->year . '-' . str_pad((string) (static::count() + 1), 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function items()
    {
        return $this->hasMany(RfqItem::class);
    }

    public function suppliers()
    {
        return $this->belongsToMany(Supplier::class, 'rfq_supplier')->withPivot('invited_at');
    }

    public function quotations()
    {
        return $this->hasMany(Quotation::class);
    }
}
