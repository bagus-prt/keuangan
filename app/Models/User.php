<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'role_id',
    'name',
    'email',
    'password',
    'is_active',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // Relasi ke Role
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    // Pengajuan yang dibuat pengguna
    public function paymentRequests(): HasMany
    {
        return $this->hasMany('App\\Models\\PaymentRequest');
    }

    // Riwayat persetujuan yang dilakukan pengguna
    public function approvalHistories(): HasMany
    {
        return $this->hasMany('App\\Models\\ApprovalHistory', 'approver_id');
    }

    // Dokumen yang diunggah pengguna
    public function requestAttachments(): HasMany
    {
        return $this->hasMany('App\\Models\\RequestAttachment', 'uploaded_by');
    }

    // Pencairan yang dicatat pengguna
    public function disbursements(): HasMany
    {
        return $this->hasMany('App\\Models\\Disbursement', 'recorded_by');
    }

    // Aktivitas yang dilakukan pengguna
    public function activityLogs(): HasMany
    {
        return $this->hasMany('App\\Models\\ActivityLog', 'user_id');
    }
}
