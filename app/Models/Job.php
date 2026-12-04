<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Job extends Model
{
    /** @use HasFactory<\Database\Factories\JobFactory> */
    use HasFactory;

    protected $table = 'jobs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'judul',
        'deskripsi',
        'lokasi',
        'tipe',
        'deadline',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deadline' => 'datetime',
        ];
    }

    /**
     * Automatically treat jobs past their deadline as closed ('tutup').
     */
    protected function status(): Attribute
    {
        return Attribute::get(function (?string $value): ?string {
            if ($value === 'tutup') {
                return 'tutup';
            }

            if ($this->deadline !== null && $this->deadline->isPast()) {
                return 'tutup';
            }

            return $value;
        });
    }

    /**
     * Determine whether the job is closed manually or past its deadline.
     */
    public function isClosed(): bool
    {
        return $this->status === 'tutup';
    }

    /**
     * Determine whether an open job will close within the next 3 days.
     */
    public function isClosingSoon(): bool
    {
        return ! $this->isClosed()
            && $this->deadline !== null
            && $this->deadline->lte(now()->addDays(3));
    }

    /**
     * Filter jobs by location, type, and keyword in title or description.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['lokasi'])) {
            $lokasi = trim((string) $filters['lokasi']);
            $query->where('lokasi', 'like', '%'.$lokasi.'%');
        }

        if (! empty($filters['tipe'])) {
            $query->where('tipe', (string) $filters['tipe']);
        }

        if (! empty($filters['q'])) {
            $keyword = trim((string) $filters['q']);
            $query->where(function (Builder $subQuery) use ($keyword) {
                $subQuery->where('judul', 'like', '%'.$keyword.'%')
                    ->orWhere('deskripsi', 'like', '%'.$keyword.'%');
            });
        }

        return $query;
    }

    /**
     * Get the company that posted the job.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the applications submitted for the job.
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }
}
