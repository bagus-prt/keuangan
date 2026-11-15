<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    protected $fillable = [
        'name',
        'is_active',
    ];

    // Satu regional dapat memiliki banyak pengajuan
    public function paymentRequests(): HasMany
    {
        return $this->hasMany('App\\Models\\PaymentRequest');
    }
}
