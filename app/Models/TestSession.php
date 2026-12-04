<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TestSession extends Model
{
    protected $fillable = ['school_id', 'tanggal', 'ruang', 'sesi', 'tujuan', 'psychologist_id', 'tester', 'skorer'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    // Asesor (psikolog) yang menelaah sesi ini.
    public function psychologist(): BelongsTo
    {
        return $this->belongsTo(Psychologist::class);
    }

    public function testParticipants(): HasMany
    {
        return $this->hasMany(TestParticipant::class);
    }
}
