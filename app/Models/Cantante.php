<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre_artistico', 'fecha_nacimiento', 'activo'])]
class Cantante extends Model
{
    protected $table = 'cantantes';

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function canciones(): HasMany
    {
        return $this->hasMany(Cancion::class, 'cantante_id');
    }
}