<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EppsResult extends Model
{
    protected $fillable = ['test_participant_id', 'kode_norma', 'skor_match', 'konsistensi_kategori'];

    public function testParticipant(): BelongsTo
    {
        return $this->belongsTo(TestParticipant::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(EppsScore::class);
    }
}
