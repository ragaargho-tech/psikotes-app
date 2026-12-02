<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InterestResult extends Model
{
    protected $fillable = [
        'test_participant_id',
        'minat_1',
        'minat_2',
        'minat_3',
        'konsistensi',
        'gambaran_profil',
        'contoh_profesi',
    ];

    public function testParticipant(): BelongsTo
    {
        return $this->belongsTo(TestParticipant::class);
    }
}
