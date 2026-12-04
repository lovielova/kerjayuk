<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyVerificationEvent extends Model
{
    public const ACTION_SUBMITTED = 'submitted';
    public const ACTION_RESUBMITTED = 'resubmitted';
    public const ACTION_APPROVED = 'approved';
    public const ACTION_REJECTED = 'rejected';
    public const ACTION_REVISION_REQUESTED = 'revision_requested';
    public const ACTION_REVOKED = 'revoked';

    protected $table = 'company_verification_events';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'admin_id',
        'action',
        'notes',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            self::ACTION_SUBMITTED => 'Pendaftaran Dikirim',
            self::ACTION_RESUBMITTED => 'Pengajuan Ulang',
            self::ACTION_APPROVED => 'Disetujui & Terverifikasi',
            self::ACTION_REJECTED => 'Verifikasi Ditolak',
            self::ACTION_REVISION_REQUESTED => 'Diminta Perbaikan',
            self::ACTION_REVOKED => 'Verifikasi Dicabut',
            default => ucfirst(str_replace('_', ' ', $this->action)),
        };
    }
}
