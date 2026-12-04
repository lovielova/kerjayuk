<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    /** @use HasFactory<\Database\Factories\CompanyFactory> */
    use HasFactory;

    protected $table = 'companies';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'nama',
        'deskripsi',
        'lokasi',
        'industri',
        'website',
        'ukuran',
        'kontak',
    ];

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
}
