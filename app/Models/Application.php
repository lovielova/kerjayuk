<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends Model
{
    /** @use HasFactory<\Database\Factories\ApplicationFactory> */
    use HasFactory;

    public const STATUS_DIKIRIM = 'DIKIRIM';
    public const STATUS_DITINJAU = 'DITINJAU';
    public const STATUS_DITERIMA = 'DITERIMA';
    public const STATUS_DITOLAK = 'DITOLAK';

    /**
     * Valid single-step status transitions.
     *
     * @var array<string, list<string>>
     */
    public const ALLOWED_TRANSITIONS = [
        self::STATUS_DIKIRIM => [self::STATUS_DITINJAU],
        self::STATUS_DITINJAU => [self::STATUS_DITERIMA, self::STATUS_DITOLAK],
        self::STATUS_DITERIMA => [],
        self::STATUS_DITOLAK => [],
    ];

    protected $table = 'applications';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'job_id',
        'user_id',
        'path_cv',
        'pesan',
        'status',
    ];

    /**
     * Check whether the application can move to the target status.
     */
    public function canTransitionTo(string $nextStatus): bool
    {
        return in_array($nextStatus, self::ALLOWED_TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * Return valid next statuses from the current status.
     *
     * @return list<string>
     */
    public function validNextStatuses(): array
    {
        return self::ALLOWED_TRANSITIONS[$this->status] ?? [];
    }

    /**
     * Get the job associated with the application.
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    /**
     * Get the applicant user associated with the application.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
