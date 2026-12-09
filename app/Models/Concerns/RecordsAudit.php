<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

trait RecordsAudit
{
    public static function bootRecordsAudit(): void
    {
        static::created(fn (Model $model) => static::writeAudit($model, 'Created'));
        static::updated(fn (Model $model) => static::writeAudit($model, 'Updated'));
        static::deleted(fn (Model $model) => static::writeAudit($model, 'Deleted'));
    }

    protected static function writeAudit(Model $model, string $action): void
    {
        $user = auth()->user();

        AuditLog::query()->create([
            'user_type' => $user?->role ?? 'system',
            'user_name' => $user?->name ?? 'System',
            'action' => $action,
            'module' => class_basename($model),
            'record_reference' => (string) $model->getKey(),
            'old_values' => $action === 'Updated' ? json_encode($model->getOriginal()) : null,
            'new_values' => $action === 'Deleted' ? null : json_encode($model->getAttributes()),
            'ip_address' => request()?->ip(),
        ]);
    }
}
