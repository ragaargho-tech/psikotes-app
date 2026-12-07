<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Projek milik sebuah institusi. Setiap projek memilih satu atau lebih alat tes. */
class Project extends Model
{
    public const ALAT_TES = [
        'cfit' => 'CFIT',
        'ist' => 'IST',
        'epps' => 'EPPS',
        'papi_kostick' => 'PAPI Kostick',
        'kraepelin' => 'Kraepelin',
    ];

    protected $fillable = ['school_id', 'nama', 'alat_tes'];

    protected function casts(): array
    {
        return ['alat_tes' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /** Label alat tes yang dipilih projek ini, mis. ["CFIT", "EPPS"]. */
    public function labelAlatTes(): array
    {
        return array_values(array_filter(array_map(fn ($kode) => self::ALAT_TES[$kode] ?? null, $this->alat_tes ?? [])));
    }
}
