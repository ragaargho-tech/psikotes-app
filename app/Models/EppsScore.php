<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EppsScore extends Model
{
    protected $fillable = ['epps_result_id', 'epps_variable_id', 'kategori_kode', 'skala'];

    public function eppsResult(): BelongsTo
    {
        return $this->belongsTo(EppsResult::class);
    }

    public function variable(): BelongsTo
    {
        return $this->belongsTo(EppsVariable::class, 'epps_variable_id');
    }
}
