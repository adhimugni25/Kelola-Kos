<?php

namespace App\Models;

use App\Enums\PaymentChannelType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PaymentChannel extends Model
{
    protected $fillable = [
        'kost_id',
        'type',
        'label',
        'provider',
        'account_name',
        'account_number',
        'instructions',
        'qr_path',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'type' => PaymentChannelType::class,
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForPlatform(Builder $query): Builder
    {
        return $query->whereNull('kost_id');
    }

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class);
    }

    public function qrDataUri(): ?string
    {
        if (! $this->qr_path) {
            return null;
        }

        if (! Storage::disk('local')->exists($this->qr_path)) {
            return null;
        }

        $mime = Storage::disk('local')->mimeType($this->qr_path);
        $content = Storage::disk('local')->get($this->qr_path);

        return 'data:'.$mime.';base64,'.base64_encode($content);
    }
}
