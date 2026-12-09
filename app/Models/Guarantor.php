<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Guarantor extends Model
{
    protected $fillable = [
        'client_id',
        'full_name',
        'relationship',
        'phone',
        'occupation',
        'employer',
        'address',
        'is_next_of_kin',
    ];

    protected function casts(): array
    {
        return [
            'is_next_of_kin' => 'boolean',
        ];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
