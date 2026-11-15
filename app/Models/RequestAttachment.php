<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestAttachment extends Model
{
    protected $fillable = [
        'payment_request_id',
        'uploaded_by',
        'original_name',
        'file_path',
        'mime_type',
        'file_size',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    // Pengajuan yang memiliki dokumen ini
    public function paymentRequest(): BelongsTo
    {
        return $this->belongsTo('App\\Models\\PaymentRequest');
    }

    // Pengguna yang mengunggah dokumen
    public function uploader(): BelongsTo
    {
        return $this->belongsTo('App\\Models\\User', 'uploaded_by');
    }
}
