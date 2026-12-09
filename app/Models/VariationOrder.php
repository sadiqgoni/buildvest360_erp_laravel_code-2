<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;

class VariationOrder extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'variation_number',
        'project_id',
        'title',
        'description',
        'cost_change',
        'requested_by',
        'status',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (VariationOrder $variation): void {
            if (blank($variation->variation_number)) {
                $variation->variation_number = 'VO-' . now()->year . '-' . str_pad((string) (static::count() + 1), 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
