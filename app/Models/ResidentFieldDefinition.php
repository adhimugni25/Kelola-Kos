<?php

namespace App\Models;

use App\Enums\FieldType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResidentFieldDefinition extends Model
{
    protected $fillable = [
        'kost_id',
        'key',
        'label',
        'type',
        'is_required',
    ];

    protected function casts(): array
    {
        return [
            'type' => FieldType::class,
            'is_required' => 'boolean',
        ];
    }

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class);
    }

    public function values(): HasMany
    {
        return $this->hasMany(ResidentFieldValue::class, 'field_definition_id');
    }
}
