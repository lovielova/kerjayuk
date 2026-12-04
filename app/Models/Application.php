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
     * Map optional English workflow aliases to stored status values.
     *
     * @var array<string, string>
     */
    public const STATUS_ALIASES = [
        'sent' => self::STATUS_DIKIRIM,
        'reviewed' => self::STATUS_DITINJAU,
        'accepted' => self::STATUS_DITERIMA,
        'rejected' => self::STATUS_DITOLAK,
    ];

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
     * Normalize either canonical Indonesian status or English alias.
     */
    public static function normalizeStatus(string $status): string
    {
        $lower = strtolower(trim($status));

        return self::STATUS_ALIASES[$lower] ?? strtoupper(trim($status));
    }

    /**
     * Check whether the application can move to the target status.
     */
    public function canTransitionTo(string $nextStatus): bool
    {
        $normalized = self::normalizeStatus($nextStatus);

        return in_array($normalized, self::ALLOWED_TRANSITIONS[$this->status] ?? [], true);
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
