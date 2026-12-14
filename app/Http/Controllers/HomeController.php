<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Medico;
use App\Models\Paciente;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    // Panel principal: resumen del sistema para el personal autorizado.
    public function index(): Renderable
    {
        if (Gate::denies('access-clinic')) {
            return view('home');
        }

        $hoy = today();

        return view('home', [
            'resumen' => [
                'pacientes' => Paciente::count(),
                'citasHoy' => Cita::programadas()->delDia($hoy->format('Y-m-d'))->count(),
                'proximaSemana' => Cita::programadas()->whereBetween('fecha_hora', [now(), $hoy->copy()->addDays(8)])->count(),
                'medicos' => Medico::count(),
            ],
            'agendaHoy' => Cita::with(['paciente', 'medico'])->delDia($hoy->format('Y-m-d'))->orderBy('fecha_hora')->get(),
            'recientes' => Paciente::latest('id')->take(5)->get(),
            'actividad' => $this->actividadMensual(),
            'edades' => $this->distribucionEdades(),
            'especialidades' => Medico::query()
                ->selectRaw('especialidad, count(*) as medicos')
                ->groupBy('especialidad')->orderByDesc('medicos')->orderBy('especialidad')
                ->take(6)->get(),
            'conAlergias' => Paciente::whereNotNull('alergias')->where('alergias', '!=', '')->count(),
            'sinMedico' => Paciente::doesntHave('medicos')->count(),
        ]);
    }

    // Citas atendidas y totales de los últimos seis meses (agrupadas en PHP para no depender del motor SQL).
    private function actividadMensual(): Collection
    {
        $inicio = today()->startOfMonth()->subMonths(5);
        $citas = Cita::where('fecha_hora', '>=', $inicio)->where('fecha_hora', '<', today()->startOfMonth()->addMonth())
            ->get(['fecha_hora', 'estado']);

        return collect(range(0, 5))->map(function (int $i) use ($inicio, $citas) {
            $mes = $inicio->copy()->addMonths($i);
            $delMes = $citas->filter(fn (Cita $cita) => $cita->fecha_hora->isSameMonth($mes));

            return [
                'etiqueta' => ucfirst($mes->translatedFormat('M')),
                'total' => $delMes->count(),
                'atendidas' => $delMes->where('estado', 'atendida')->count(),
            ];
        });
    }

    private function distribucionEdades(): Collection
    {
        $grupos = ['0–17' => [0, 17], '18–39' => [18, 39], '40–64' => [40, 64], '65 o más' => [65, 200]];
        $edades = Paciente::pluck('fecha_nacimiento')->map(fn ($fecha) => Carbon::parse($fecha)->age);

        return collect($grupos)->map(fn ($rango) => $edades->filter(fn ($edad) => $edad >= $rango[0] && $edad <= $rango[1])->count());
    }
}
