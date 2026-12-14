<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Paciente extends Model
{
    use HasFactory;

    public const GRUPOS_SANGUINEOS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    protected $fillable = [
        'nombre',
        'apellido',
        'fecha_nacimiento',
        'url',
        'alergias',
        'enfermedades',
        'telefono',
        'grupo_sanguineo',
    ];

    protected function casts(): array
    {
        return ['fecha_nacimiento' => 'date'];
    }

    public function medicos()
    {
        return $this->belongsToMany(Medico::class);
    }

    public function citas()
    {
        return $this->hasMany(Cita::class);
    }

    // Edad en años cumplidos a partir de la fecha de nacimiento.
    protected function edad(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->fecha_nacimiento?->age);
    }

    protected function nombreCompleto(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->nombre.' '.$this->apellido));
    }

    // Busca por nombre, apellido, enfermedades, alergias o médico asignado.
    public function scopeBuscar(Builder $query, ?string $termino): Builder
    {
        $termino = trim((string) $termino);
        if ($termino === '') {
            return $query;
        }
        $like = '%'.$termino.'%';

        return $query->where(function (Builder $query) use ($like) {
            $query->where('nombre', 'like', $like)
                ->orWhere('apellido', 'like', $like)
                ->orWhere('enfermedades', 'like', $like)
                ->orWhere('alergias', 'like', $like)
                ->orWhereHas('medicos', fn (Builder $medico) => $medico
                    ->where('nombre', 'like', $like)
                    ->orWhere('especialidad', 'like', $like));
        });
    }
}
