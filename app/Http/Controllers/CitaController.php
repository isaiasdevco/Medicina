<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCitaRequest;
use App\Models\Cita;
use App\Models\Medico;
use App\Models\Paciente;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CitaController extends Controller
{
    // Agenda: por defecto, las citas desde hoy; se puede filtrar por día, estado y médico.
    public function index(Request $request)
    {
        $filtros = $request->validate([
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'estado' => ['nullable', Rule::in(array_keys(Cita::ESTADOS))],
            'medico' => ['nullable', 'integer'],
        ]);

        $citas = Cita::with(['paciente', 'medico'])
            ->when($filtros['fecha'] ?? null, fn ($query, $fecha) => $query->delDia($fecha),
                fn ($query) => $query->where('fecha_hora', '>=', today()))
            ->when($filtros['estado'] ?? null, fn ($query, $estado) => $query->where('estado', $estado))
            ->when($filtros['medico'] ?? null, fn ($query, $medico) => $query->where('medico_id', $medico))
            ->orderBy('fecha_hora')
            ->paginate(20)->withQueryString();

        return view('citas.index', [
            'citas' => $citas,
            'filtros' => $filtros,
            'medicos' => Medico::orderBy('nombre')->get(),
        ]);
    }

    public function create(Request $request)
    {
        $paciente = Paciente::find($request->integer('paciente'));

        return view('citas.form', $this->formData() + ['pacienteElegido' => $paciente]);
    }

    public function store(SaveCitaRequest $request)
    {
        $cita = Cita::create($this->attributes($request) + ['estado' => 'programada']);

        return redirect()->route('paciente.show', $cita->paciente_id)->with('success', 'Cita programada correctamente.');
    }

    public function edit(Cita $cita)
    {
        return view('citas.form', $this->formData() + ['cita' => $cita->load('paciente')]);
    }

    public function update(SaveCitaRequest $request, Cita $cita)
    {
        $cita->update($this->attributes($request) + ['estado' => $request->validated('estado', $cita->estado)]);

        return redirect()->route('cita.index')->with('success', 'Cita actualizada correctamente.');
    }

    // Cambio rápido de estado desde la agenda (atender o cancelar).
    public function estado(Request $request, Cita $cita)
    {
        $datos = $request->validate([
            'estado' => ['required', Rule::in(array_keys(Cita::ESTADOS))],
        ]);
        $cita->update($datos);

        return back()->with('success', 'Cita marcada como '.mb_strtolower($cita->estadoTexto()).'.');
    }

    public function destroy(Cita $cita)
    {
        $cita->delete();

        return redirect()->route('cita.index')->with('success', 'Cita eliminada correctamente.');
    }

    private function formData(): array
    {
        return [
            'pacientes' => Paciente::orderBy('apellido')->orderBy('nombre')->get(['id', 'nombre', 'apellido']),
            'medicos' => Medico::orderBy('nombre')->get(),
        ];
    }

    private function attributes(SaveCitaRequest $request): array
    {
        $datos = $request->safe()->only(['paciente_id', 'medico_id', 'motivo', 'notas']);
        $datos['fecha_hora'] = now()->createFromFormat('Y-m-d\TH:i', $request->validated('fecha_hora'))->seconds(0);

        return $datos;
    }
}
