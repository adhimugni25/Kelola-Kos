<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SharedFacility extends Model
{
    protected $fillable = ['kost_id', 'name', 'note'];

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class);
    }
}
