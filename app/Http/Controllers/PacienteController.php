<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavePacienteRequest;
use App\Models\Medico;
use App\Models\Paciente;
use App\Services\PatientPhotoService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Throwable;

class PacienteController extends Controller
{
    public function index(Request $request)
    {
        $busqueda = $this->searchTerm($request);
        $pacientes = Paciente::with('medicos')->buscar($busqueda)->latest('id')->paginate(15)->withQueryString();

        return view('lista', compact('pacientes', 'busqueda'));
    }

    // Exporta el listado (con la búsqueda activa) a CSV compatible con Excel en español.
    public function export(Request $request)
    {
        $busqueda = $this->searchTerm($request);
        $encabezados = ['Código', 'Nombre', 'Apellido', 'Fecha de nacimiento', 'Edad', 'Teléfono', 'Grupo sanguíneo', 'Alergias', 'Enfermedades', 'Médicos'];

        return response()->streamDownload(function () use ($busqueda, $encabezados) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, $encabezados, ';');
            Paciente::with('medicos')->buscar($busqueda)->orderBy('id')->chunk(200, function ($pacientes) use ($salida) {
                foreach ($pacientes as $paciente) {
                    fputcsv($salida, array_map([$this, 'csvCell'], [
                        $paciente->id, $paciente->nombre, $paciente->apellido,
                        $paciente->fecha_nacimiento->format('d/m/Y'), $paciente->edad,
                        $paciente->telefono, $paciente->grupo_sanguineo, $paciente->alergias, $paciente->enfermedades,
                        $paciente->medicos->map(fn ($medico) => $medico->nombre.' ('.$medico->especialidad.')')->implode(', '),
                    ]), ';');
                }
            });
            fclose($salida);
        }, 'pacientes_'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Evita que una hoja de cálculo interprete un dato como fórmula.
    private function csvCell(mixed $valor): string
    {
        $texto = (string) $valor;

        return preg_match('/^[=+\-@\t\r]/', $texto) ? "'".$texto : $texto;
    }

    public function show(Paciente $paciente)
    {
        return view('pacienteFicha', ['paciente' => $paciente->load(['medicos', 'citas' => fn ($query) => $query->with('medico')->latest('fecha_hora')])]);
    }

    public function create()
    {
        return view('form', ['datos' => Medico::orderBy('nombre')->get()]);
    }

    public function store(SavePacienteRequest $request, PatientPhotoService $photos)
    {
        $newPhoto = $request->hasFile('url') ? $photos->store($request->file('url')) : null;
        try {
            DB::transaction(function () use ($request, $newPhoto) {
                $paciente = Paciente::create($this->attributes($request) + ['url' => $newPhoto]);
                $paciente->medicos()->sync($request->validated('medico_id'));
            });
        } catch (Throwable $exception) {
            $photos->delete($newPhoto);
            throw $exception;
        }

        return redirect()->route('paciente.index')->with('success', 'Paciente registrado correctamente.');
    }

    public function edit(Paciente $paciente)
    {
        return view('form', [
            'paciente' => $paciente->load('medicos'),
            'datos' => Medico::orderBy('nombre')->get(),
        ]);
    }

    public function update(SavePacienteRequest $request, Paciente $paciente, PatientPhotoService $photos)
    {
        $previousPhoto = $paciente->url;
        $newPhoto = $request->hasFile('url') ? $photos->store($request->file('url')) : null;
        try {
            DB::transaction(function () use ($request, $paciente, $newPhoto) {
                $paciente->update($this->attributes($request) + ($newPhoto ? ['url' => $newPhoto] : []));
                $paciente->medicos()->sync($request->validated('medico_id'));
            });
        } catch (Throwable $exception) {
            $photos->delete($newPhoto);
            throw $exception;
        }
        if ($newPhoto !== null) {
            $photos->delete($previousPhoto);
        }

        return redirect()->route('paciente.show', $paciente)->with('success', 'Paciente actualizado correctamente.');
    }

    public function destroy(Paciente $paciente, PatientPhotoService $photos)
    {
        $path = $paciente->url;
        DB::transaction(fn () => $paciente->delete());
        $photos->delete($path);

        return redirect()->route('paciente.index')->with('success', 'Paciente eliminado correctamente.');
    }

    public function photo(Paciente $paciente, PatientPhotoService $photos)
    {
        abort_unless($photos->exists($paciente->url), 404);

        return Storage::disk('patients')->response($paciente->url, 'fotografia.jpg', ['Content-Type' => 'image/jpeg']);
    }

    public function pdf(Paciente $paciente, PatientPhotoService $photos)
    {
        $paciente->load('medicos');
        $photoDataUri = $photos->dataUri($paciente->url);

        return Pdf::loadView('pdfPaciente', compact('paciente', 'photoDataUri'))
            ->setOptions(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'defaultFont' => 'DejaVu Sans'])
            ->download('Paciente_'.$paciente->id.'.pdf');
    }

    public function qr(Paciente $paciente)
    {
        // The QR contains a protected URL, never clinical details or a bypass token.
        $qr = QrCode::format('svg')->size(200)->generate(route('paciente.pdf', $paciente));

        return response($qr)->header('Content-Type', 'image/svg+xml');
    }

    private function attributes(SavePacienteRequest $request): array
    {
        return Arr::only($request->validated(), ['nombre', 'apellido', 'fecha_nacimiento', 'enfermedades', 'telefono', 'grupo_sanguineo']) + [
            'alergias' => collect($request->validated('alergia', []))->filter()->map(fn ($item) => trim($item))->filter()->implode(', ') ?: null,
        ];
    }
}
