<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Medico extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'especialidad',
    ];

    // Relación con la tabla de pacientes
    public function pacientes()
    {
        return $this->belongsToMany(Paciente::class);
    }

    public function citas()
    {
        return $this->hasMany(Cita::class);
    }

    // Busca por nombre o especialidad.
    public function scopeBuscar(Builder $query, ?string $termino): Builder
    {
        $termino = trim((string) $termino);
        if ($termino === '') {
            return $query;
        }
        $like = '%'.$termino.'%';

        return $query->where(fn (Builder $query) => $query
            ->where('nombre', 'like', $like)
            ->orWhere('especialidad', 'like', $like));
    }
}
