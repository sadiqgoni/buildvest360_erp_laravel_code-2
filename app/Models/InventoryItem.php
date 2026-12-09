<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    protected $fillable = [
        'item_name',
        'unit',
        'quantity_on_hand',
        'reorder_level',
        'location',
    ];

    public function movements()
    {
        return $this->hasMany(StockMovement::class)->latest('moved_at');
    }

    public function isBelowReorderLevel(): bool
    {
        return (float) $this->quantity_on_hand <= (float) $this->reorder_level;
    }
}
