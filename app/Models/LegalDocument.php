<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LegalDocument extends Model
{
    use HasFactory, RecordsAudit;

    protected $fillable = [
        'project_id',
        'document_type',
        'document_number',
        'document_title',
        'document_body',
        'legal_status',
        'legal_officer',
        'legal_reviewed_at',
        'admin_approved',
        'client_signed',
        'client_signature_name',
        'client_signature_ip',
        'client_signed_at',
        'company_signatory',
        'company_signed_at',
        'activated_at',
        'legal_remarks',
    ];

    protected function casts(): array
    {
        return [
            'admin_approved' => 'boolean',
            'client_signed' => 'boolean',
            'legal_reviewed_at' => 'datetime',
            'client_signed_at' => 'datetime',
            'company_signed_at' => 'datetime',
            'activated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (LegalDocument $document): void {
            if (blank($document->document_number)) {
                $document->document_number = 'AGR-' . now()->year . '-' . str_pad((string) (static::count() + 1), 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Business rule: an agreement can only activate after legal review,
     * admin approval and both signatures are complete.
     */
    public function canActivate(): bool
    {
        return $this->legal_reviewed_at !== null
            && $this->admin_approved
            && $this->client_signed
            && $this->company_signed_at !== null;
    }

    public function isActive(): bool
    {
        return $this->activated_at !== null;
    }
}
