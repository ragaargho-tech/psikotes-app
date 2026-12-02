<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    // Log hanya dibuat sekali, jadi tidak ada updated_at.
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'aksi', 'tabel', 'record_id', 'data_lama', 'data_baru'];

    protected function casts(): array
    {
        return [
            'data_lama' => 'array',
            'data_baru' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
