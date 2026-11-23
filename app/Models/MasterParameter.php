<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterParameter extends Model
{
    use HasFactory;

    protected $fillable = [
        'category',
        'param_key',
        'param_value',
        'value_type',
        'label',
        'description',
        'updated_by',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function getVal(string $key, mixed $default = null): mixed
    {
        $param = static::where('param_key', $key)->first();
        if (!$param) {
            return $default;
        }

        return match ($param->value_type) {
            'integer' => (int) $param->param_value,
            'float' => (float) $param->param_value,
            'boolean' => filter_var($param->param_value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($param->param_value, true),
            default => $param->param_value,
        };
    }
}
