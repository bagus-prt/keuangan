<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Disbursement extends Model
{
    protected $hidden = [
        'proof_file',
    ];

    protected $appends = [
        'proof_url',
    ];

    protected $fillable = [
        'payment_request_id',
        'recorded_by',
        'transferred_amount',
        'transferred_at',
        'proof_file',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'transferred_amount' => 'decimal:2',
            'transferred_at' => 'datetime',
        ];
    }

    public function getProofUrlAttribute(): string
    {
        return route('payment-requests.disbursements.proof', [
            $this->payment_request_id,
            $this->getKey(),
        ]);
    }

    // Pengajuan yang dicairkan
    public function paymentRequest(): BelongsTo
    {
        return $this->belongsTo('App\\Models\\PaymentRequest');
    }

    // Pengguna yang mencatat pencairan
    public function recorder(): BelongsTo
    {
        return $this->belongsTo('App\\Models\\User', 'recorded_by');
    }
}
