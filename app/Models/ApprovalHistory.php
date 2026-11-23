<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalHistory extends Model
{
    protected $hidden = [
        'signature_path',
    ];

    protected $appends = [
        'signature_url',
    ];

    protected $fillable = [
        'payment_request_id',
        'approver_id',
        'stage',
        'action',
        'notes',
        'signature_path',
        'cycle_number',
        'acted_at',
    ];

    protected function casts(): array
    {
        return [
            'cycle_number' => 'integer',
            'acted_at' => 'datetime',
        ];
    }

    public function getSignatureUrlAttribute(): ?string
    {
        if (! $this->signature_path) {
            return null;
        }

        return route('payment-requests.approval-histories.signature', [
            $this->payment_request_id,
            $this->getKey(),
        ]);
    }

    // Pengajuan yang diproses
    public function paymentRequest(): BelongsTo
    {
        return $this->belongsTo('App\\Models\\PaymentRequest');
    }

    // Pengguna yang memberikan keputusan
    public function approver(): BelongsTo
    {
        return $this->belongsTo('App\\Models\\User', 'approver_id');
    }
}
