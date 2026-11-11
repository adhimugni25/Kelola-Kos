<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResidentFieldValue extends Model
{
    protected $fillable = [
        'resident_id',
        'field_definition_id',
        'value',
    ];

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(ResidentFieldDefinition::class, 'field_definition_id');
    }
}
