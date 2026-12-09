<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RfqItem extends Model
{
    protected $fillable = [
        'rfq_id',
        'item_name',
        'specification',
        'quantity',
        'unit',
    ];

    public function rfq()
    {
        return $this->belongsTo(Rfq::class);
    }
}
