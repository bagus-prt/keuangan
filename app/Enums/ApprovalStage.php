<?php

namespace App\Enums;

enum ApprovalStage: string
{
    case AdminFinance = 'admin_finance';
    case PMOffice = 'pm_office';
    case HeadAdminFinance = 'head_admin_finance';
    case Owner = 'owner';

    public function roleName(): string
    {
        return match ($this) {
            self::AdminFinance => 'Admin Finance',
            self::PMOffice => 'PM Office',
            self::HeadAdminFinance => 'Head Admin Finance',
            self::Owner => 'Owner',
        };
    }

    public function next(): ?self
    {
        return match ($this) {
            self::AdminFinance => self::PMOffice,
            self::PMOffice => self::HeadAdminFinance,
            self::HeadAdminFinance => self::Owner,
            self::Owner => null,
        };
    }

    public static function forRoleName(string $roleName): ?self
    {
        return match ($roleName) {
            'Admin Finance' => self::AdminFinance,
            'PM Office' => self::PMOffice,
            'Head Admin Finance' => self::HeadAdminFinance,
            'Owner' => self::Owner,
            default => null,
        };
    }
}
