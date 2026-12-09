<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;

class Boq extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'boq_number',
        'project_id',
        'prepared_by',
        'material_cost',
        'labour_cost',
        'overhead_percent',
        'overhead_amount',
        'client_material_value',
        'total_cost',
        'contractor_investment_cost',
        'status',
        'approved_by',
        'approved_at',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Boq $boq): void {
            if (blank($boq->boq_number)) {
                $boq->boq_number = 'BOQ-' . now()->year . '-' . str_pad((string) (static::count() + 1), 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function items()
    {
        return $this->hasMany(BoqItem::class);
    }

    /**
     * Recalculate totals from items. Client-supplied materials are excluded
     * from the contractor investment cost (critical business rule).
     */
    public function recalculateTotals(): void
    {
        $items = $this->items()->get();

        $materialCost = $items->where('cost_type', 'Material')->sum('amount');
        $labourCost = $items->where('cost_type', 'Labour')->sum('amount');
        $clientMaterialValue = $items
            ->where('responsibility', 'Client Supplies')
            ->sum('amount');
        $sharedValue = $items->where('responsibility', 'Shared Supply')->sum('amount') / 2;

        $subTotal = $materialCost + $labourCost;
        $overheadAmount = $subTotal * ((float) $this->overhead_percent / 100);

        $this->forceFill([
            'material_cost' => $materialCost,
            'labour_cost' => $labourCost,
            'overhead_amount' => $overheadAmount,
            'client_material_value' => $clientMaterialValue + $sharedValue,
            'total_cost' => $subTotal + $overheadAmount,
            'contractor_investment_cost' => max($subTotal + $overheadAmount - $clientMaterialValue - $sharedValue, 0),
        ])->saveQuietly();
    }
}
