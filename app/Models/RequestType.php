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

    // Satu jenis pengajuan dapat digunakan oleh banyak pengajuan
    public function paymentRequests(): HasMany
    {
        return $this->hasMany('App\\Models\\PaymentRequest', 'request_type_id');
    }
}
