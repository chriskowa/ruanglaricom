<?php

namespace App\Enums;

enum PacerStatus: string
{
    case DRAFT = 'draft';
    case PENDING_REVIEW = 'pending_review';
    case ACTIVE = 'active';
    case SUSPENDED = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::PENDING_REVIEW => 'Menunggu Verifikasi',
            self::ACTIVE => 'Aktif & Terverifikasi',
            self::SUSPENDED => 'Dinonaktifkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::ACTIVE => 'bg-lime-950 text-lime-300 border-lime-800',
            self::PENDING_REVIEW => 'bg-amber-950 text-amber-300 border-amber-800',
            self::SUSPENDED => 'bg-rose-950 text-rose-300 border-rose-800',
            self::DRAFT => 'bg-slate-800 text-slate-300 border-slate-700',
        };
    }
}
