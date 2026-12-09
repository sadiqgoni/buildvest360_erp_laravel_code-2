<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'inventory_item_id',
        'project_id',
        'movement_type',
        'quantity',
        'reference',
        'moved_by',
        'moved_at',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'moved_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (StockMovement $movement): void {
            $item = $movement->inventoryItem;

            if (! $item) {
                return;
            }

            $delta = match ($movement->movement_type) {
                'Stock In' => (float) $movement->quantity,
                'Site Issue' => -(float) $movement->quantity,
                default => (float) $movement->quantity,
            };

            $item->forceFill([
                'quantity_on_hand' => max((float) $item->quantity_on_hand + $delta, 0),
            ])->saveQuietly();
        });
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
