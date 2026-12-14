<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cita extends Model
{
    use HasFactory;

    public const ESTADOS = [
        'programada' => 'Programada',
        'atendida' => 'Atendida',
        'cancelada' => 'Cancelada',
    ];

    protected $fillable = [
        'paciente_id',
        'medico_id',
        'fecha_hora',
        'motivo',
        'estado',
        'notas',
    ];

    protected $attributes = ['estado' => 'programada'];

    protected function casts(): array
    {
        return ['fecha_hora' => 'datetime'];
    }

    public function paciente()
    {
        return $this->belongsTo(Paciente::class);
    }

    public function medico()
    {
        return $this->belongsTo(Medico::class);
    }

    public function estadoTexto(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function scopeProgramadas(Builder $query): Builder
    {
        return $query->where('estado', 'programada');
    }

    // Citas de un día concreto (fecha en formato Y-m-d).
    public function scopeDelDia(Builder $query, string $fecha): Builder
    {
        return $query->whereBetween('fecha_hora', [$fecha.' 00:00:00', $fecha.' 23:59:59']);
    }
}
