<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KostManager extends Model
{
    protected $fillable = ['kost_id', 'user_id'];

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
