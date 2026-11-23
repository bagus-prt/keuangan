<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RequestType extends Model
{
    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Satu jenis pengajuan dapat digunakan
     * oleh banyak pengajuan pembayaran.
     */
    public function paymentRequests(): HasMany
    {
        return $this->hasMany(
            PaymentRequest::class,
            'request_type_id'
        );
    }
}
