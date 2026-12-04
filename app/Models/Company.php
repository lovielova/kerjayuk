<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Company extends Model
{
    /** @use HasFactory<\Database\Factories\CompanyFactory> */
    use HasFactory;

    public const VERIFICATION_PENDING = 'pending';
    public const VERIFICATION_VERIFIED = 'verified';
    public const VERIFICATION_REJECTED = 'rejected';
    public const VERIFICATION_REVISION = 'revision';

    protected $table = 'companies';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'nama',
        'nib',
        'deskripsi',
        'lokasi',
        'alamat',
        'industri',
        'website',
        'linkedin_url',
        'ukuran',
        'kontak',
        'pic_nama',
        'pic_jabatan',
        'pic_phone',
        'verification_status',
        'rejection_reason',
        'admin_internal_notes',
        'verified_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    public function isVerified(): bool
    {
        return $this->verification_status === self::VERIFICATION_VERIFIED;
    }

    public function canResubmit(): bool
    {
        return in_array($this->verification_status, [self::VERIFICATION_REVISION, self::VERIFICATION_REJECTED], true);
    }

    public function verificationLabel(): string
    {
        return match ($this->verification_status) {
            self::VERIFICATION_VERIFIED => 'Terverifikasi',
            self::VERIFICATION_REJECTED => 'Verifikasi Ditolak',
            self::VERIFICATION_REVISION => 'Perlu Perbaikan',
            default => 'Menunggu Verifikasi',
        };
    }

    public static function safeUrl(?string $url): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $trimmed = trim($url);
        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        return filter_var($trimmed, FILTER_VALIDATE_URL) ? $trimmed : null;
    }

    public function profileCompletenessPercentage(): int
    {
        $fields = [
            $this->nama,
            $this->nib,
            $this->industri,
            $this->lokasi,
            $this->alamat,
            $this->website,
            $this->pic_nama ?: $this->user?->name,
            $this->pic_jabatan,
            $this->pic_phone,
            $this->deskripsi,
        ];

        $filled = collect($fields)->filter(fn ($value) => is_string($value) && trim($value) !== '' && trim($value) !== '-')->count();
        $total = count($fields) + 1; // +1 for legal document

        if ($this->relationLoaded('documents') ? $this->documents->isNotEmpty() : $this->documents()->exists()) {
            $filled++;
        }

        return (int) round(($filled / $total) * 100);
    }

    /**
     * Get the user that owns the company.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the jobs posted by the company.
     */
    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CompanyDocument::class)->latest('uploaded_at')->latest('id');
    }

    public function latestDocument(): HasOne
    {
        return $this->hasOne(CompanyDocument::class)->latestOfMany('id');
    }

    public function verificationEvents(): HasMany
    {
        return $this->hasMany(CompanyVerificationEvent::class)->latest('id');
    }
}
