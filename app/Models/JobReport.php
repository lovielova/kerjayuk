<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobReport extends Model
{
    public const STATUS_BARU = 'baru';
    public const STATUS_DITINJAU = 'ditinjau';
    public const STATUS_SELESAI = 'selesai';

    public const REASONS = [
        'penipuan' => 'Indikasi penipuan / pungutan biaya',
        'informasi_palsu' => 'Informasi lowongan tidak akurat / palsu',
        'spam' => 'Spam atau duplikasi lowongan',
        'tidak_pantas' => 'Konten tidak pantas / diskriminatif',
        'lainnya' => 'Pelanggaran lainnya',
    ];

    protected $table = 'job_reports';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'job_id',
        'user_id',
        'reason',
        'description',
        'status',
        'admin_notes',
        'resolved_by',
        'resolved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function reasonLabel(): string
    {
        return self::REASONS[$this->reason] ?? ucfirst(str_replace('_', ' ', $this->reason));
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DITINJAU => 'Ditinjau',
            self::STATUS_SELESAI => 'Selesai',
            default => 'Baru',
        };
    }
}
