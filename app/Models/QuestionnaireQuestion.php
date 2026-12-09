<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionnaireQuestion extends Model
{
    protected $fillable = [
        'code',
        'section',
        'label',
        'field_type',
        'options',
        'depends_on_code',
        'depends_on_operator',
        'depends_on_value',
        'is_required',
        'sort_order',
        'is_active',
        'helper_text',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_required' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Evaluate whether this question should be shown given the answers so far.
     */
    public function isVisible(array $answers): bool
    {
        if (blank($this->depends_on_code)) {
            return true;
        }

        $actual = $answers[$this->depends_on_code] ?? null;
        $expected = $this->depends_on_value;

        return match ($this->depends_on_operator ?? 'equals') {
            'not_equals' => (string) $actual !== (string) $expected,
            'in' => in_array((string) $actual, array_map('trim', explode('|', (string) $expected)), true),
            'filled' => filled($actual),
            default => (string) $actual === (string) $expected,
        };
    }
}
