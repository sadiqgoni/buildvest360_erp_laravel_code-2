<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;

class LegalNotice extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'notice_number',
        'project_id',
        'notice_type',
        'body',
        'outstanding_amount',
        'missed_installments',
        'status',
        'sent_at',
        'issued_by',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (LegalNotice $notice): void {
            if (blank($notice->notice_number)) {
                $notice->notice_number = 'LN-' . now()->year . '-' . str_pad((string) (static::count() + 1), 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
