<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['nombre', 'cantante_id', 'duracion', 'activo'])]
class Cancion extends Model
{
    protected $table = 'canciones';

    protected function casts(): array
    {
        return [
            'duracion' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function cantante(): BelongsTo
    {
        return $this->belongsTo(Cantante::class, 'cantante_id');
    }
}