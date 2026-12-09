<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Model;

class QuestionnaireResponse extends Model
{
    use RecordsAudit;

    protected $fillable = [
        'application_id',
        'client_id',
        'project_id',
        'answers',
        'current_section',
        'progress_percent',
        'status',
        'submitted_at',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'submitted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (QuestionnaireResponse $response): void {
            if (blank($response->application_id)) {
                $response->application_id = 'APP-' . now()->year . '-' . str_pad((string) (static::count() + 1), 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function answer(string $code): mixed
    {
        return $this->answers[$code] ?? null;
    }
}
