<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use RecordsAudit;

    public const TYPES = [
        'Land Title (C of O)',
        'Land Title (R of O)',
        'Deed of Assignment',
        'Allocation Letter',
        'Identity Document',
        'Architectural Drawing',
        'Structural Drawing',
        'BOQ Document',
        'Signed Agreement',
        'Site Photo',
        'Invoice',
        'Receipt',
        'Certificate',
        'Other',
    ];

    protected $fillable = [
        'documentable_type',
        'documentable_id',
        'document_type',
        'title',
        'file_path',
        'uploaded_by',
        'client_visible',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'client_visible' => 'boolean',
        ];
    }

    public function documentable()
    {
        return $this->morphTo();
    }
}
