<?php

namespace App\Http\Requests;

use App\Models\Cita;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveCitaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('access-clinic') ?? false;
    }

    public function rules(): array
    {
        return [
            'paciente_id' => ['required', 'integer', 'exists:pacientes,id'],
            'medico_id' => ['required', 'integer', 'exists:medicos,id'],
            'fecha_hora' => ['required', 'date_format:Y-m-d\TH:i'],
            'motivo' => ['required', 'string', 'max:255'],
            'estado' => ['sometimes', 'required', Rule::in(array_keys(Cita::ESTADOS))],
            'notas' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $estado = $this->input('estado', 'programada');
            $fecha = now()->createFromFormat('Y-m-d\TH:i', $this->input('fecha_hora'))->seconds(0);

            // Una cita nueva o reprogramada no puede quedar en el pasado.
            $cita = $this->route('cita');
            $cambioFecha = ! $cita || ! $cita->fecha_hora->equalTo($fecha);
            if ($estado === 'programada' && $cambioFecha && $fecha->isPast()) {
                $validator->errors()->add('fecha_hora', 'Una cita programada no puede tener una fecha pasada.');
            }

            // Evita dos citas programadas del mismo médico a la misma hora.
            $ocupado = Cita::programadas()
                ->where('medico_id', $this->input('medico_id'))
                ->where('fecha_hora', $fecha->format('Y-m-d H:i:s'))
                ->when($cita, fn ($query) => $query->whereKeyNot($cita->getKey()))
                ->exists();
            if ($estado === 'programada' && $ocupado) {
                $validator->errors()->add('fecha_hora', 'El médico ya tiene una cita programada a esa hora.');
            }
        }];
    }

    public function attributes(): array
    {
        return ['paciente_id' => 'paciente', 'medico_id' => 'médico', 'fecha_hora' => 'fecha y hora', 'motivo' => 'motivo', 'notas' => 'notas'];
    }
}
