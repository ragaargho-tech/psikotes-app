<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Revision extends Model
{
    // Riwayat revisi hanya ditambah, tidak pernah diubah (hanya created_at).
    public const UPDATED_AT = null;

    protected $fillable = ['test_participant_id', 'user_id', 'kelompok', 'kode', 'nilai_lama', 'nilai_baru', 'alasan'];

    public function testParticipant(): BelongsTo
    {
        return $this->belongsTo(TestParticipant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
