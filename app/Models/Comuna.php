<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comuna extends Model
{
    protected $table = 'comunas';

    protected $fillable = [
        'nombre',
        'parroquia_id',
        'geom',
    ];

    public function parroquia(): BelongsTo
    {
        return $this->belongsTo(Parroquia::class);
    }

    public function geopuntos(): HasMany
    {
        return $this->hasMany(Geopunto::class);
    }
}
