<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentRequest extends Model
{
    protected $fillable = [
        'request_number',
        'user_id',
        'region_id',
        'project_id',
        'request_type_id',
        'amount',
        'recipient_name',
        'bank_name',
        'account_number',
        'activity_description',
        'status',
        'current_stage',
        'submission_cycle',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'submission_cycle' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    // Pengguna yang membuat pengajuan
    public function user(): BelongsTo
    {
        return $this->belongsTo('App\\Models\\User');
    }

    // Regional pengajuan
    public function region(): BelongsTo
    {
        return $this->belongsTo('App\\Models\\Region');
    }

    // Proyek pengajuan
    public function project(): BelongsTo
    {
        return $this->belongsTo('App\\Models\\Project');
    }

    // Jenis pengajuan
    public function requestType(): BelongsTo
    {
        return $this->belongsTo('App\\Models\\RequestType', 'request_type_id');
    }

    // Dokumen pendukung pengajuan
    public function attachments(): HasMany
    {
        return $this->hasMany('App\\Models\\RequestAttachment');
    }

    // Riwayat persetujuan
    public function approvalHistories(): HasMany
    {
        return $this->hasMany('App\\Models\\ApprovalHistory');
    }

    // Riwayat pencairan dana
    public function disbursements(): HasMany
    {
        return $this->hasMany('App\\Models\\Disbursement');
    }
}
