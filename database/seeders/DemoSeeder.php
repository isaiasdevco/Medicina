<?php

namespace Database\Seeders;

use App\Models\Cita;
use App\Models\Medico;
use App\Models\Paciente;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Datos ficticios para demostraciones. No crea cuentas ni fotografías.
// Uso: php artisan db:seed --class=DemoSeeder
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $medicos = collect([
                ['Dra. Laura Vega', 'Cardiología'],
                ['Dr. Andrés Mora', 'Pediatría'],
                ['Dra. Sofía Ruiz', 'Medicina general'],
                ['Dr. Martín Salas', 'Neumología'],
                ['Dra. Elena Paredes', 'Dermatología'],
                ['Dr. Tomás Ibarra', 'Medicina general'],
            ])->mapWithKeys(fn ($medico) => [
                $medico[0] => Medico::firstOrCreate(['nombre' => $medico[0]], ['especialidad' => $medico[1]]),
            ]);

            // Teléfonos con prefijo 555: números ficticios.
            $pacientes = [
                ['Carlos', 'Ficticio', '1978-03-12', 'Hipertensión arterial', 'Penicilina', 'O+', '555-0101', ['Dra. Laura Vega', 'Dra. Sofía Ruiz']],
                ['Ana', 'Demo', '2016-07-01', 'Asma leve', 'Polen, Ácaros', 'A+', '555-0102', ['Dr. Andrés Mora', 'Dr. Martín Salas']],
                ['Lucía', 'Prueba', '1992-11-23', 'Dermatitis atópica', null, 'B-', '555-0103', ['Dra. Elena Paredes']],
                ['Jorge', 'Ejemplo', '1955-05-30', 'Diabetes tipo 2', 'Sulfas', 'AB+', '555-0104', ['Dr. Tomás Ibarra', 'Dra. Laura Vega']],
                ['Valeria', 'Muestra', '2010-02-14', 'Control pediátrico', null, 'O-', null, ['Dr. Andrés Mora']],
                ['Miguel', 'Sintético', '1987-09-08', 'Bronquitis crónica', 'Ibuprofeno', 'A-', '555-0106', ['Dr. Martín Salas']],
            ];

            $creados = [];
            foreach ($pacientes as [$nombre, $apellido, $nacimiento, $enfermedades, $alergias, $grupo, $telefono, $asignados]) {
                $paciente = Paciente::firstOrCreate(
                    ['nombre' => $nombre, 'apellido' => $apellido],
                    ['fecha_nacimiento' => $nacimiento, 'enfermedades' => $enfermedades, 'alergias' => $alergias],
                );
                $paciente->fill(array_filter(['grupo_sanguineo' => $paciente->grupo_sanguineo ?: $grupo, 'telefono' => $paciente->telefono ?: $telefono]))->save();
                $paciente->medicos()->syncWithoutDetaching($medicos->only($asignados)->pluck('id'));
                $creados[$nombre] = $paciente;
            }

            // Citas relativas a hoy: historial atendido, agenda del día y próximas semanas.
            $citas = [
                ['Carlos', 'Dra. Laura Vega', -150, '09:00', 'Control de presión arterial', 'atendida', 'Presión 150/95. Se ajusta la dosis de enalapril y se indica dieta baja en sodio.'],
                ['Jorge', 'Dr. Tomás Ibarra', -120, '10:30', 'Revisión de glucosa', 'atendida', 'Hemoglobina glicosilada 7,8 %. Se refuerza el plan alimentario.'],
                ['Ana', 'Dr. Andrés Mora', -95, '15:00', 'Crisis de asma leve', 'atendida', 'Responde bien al salbutamol. Control en un mes.'],
                ['Miguel', 'Dr. Martín Salas', -70, '11:00', 'Tos persistente', 'atendida', 'Espirometría con obstrucción leve. Se indica inhalador.'],
                ['Lucía', 'Dra. Elena Paredes', -45, '16:00', 'Brote de dermatitis', 'atendida', 'Corticoide tópico durante siete días.'],
                ['Valeria', 'Dr. Andrés Mora', -30, '08:30', 'Control de crecimiento', 'atendida', 'Peso y talla adecuados para la edad.'],
                ['Carlos', 'Dra. Sofía Ruiz', -12, '12:00', 'Chequeo general', 'cancelada', null],
                ['Jorge', 'Dra. Laura Vega', -6, '09:30', 'Electrocardiograma de control', 'atendida', 'Ritmo sinusal sin alteraciones.'],
                ['Carlos', 'Dra. Laura Vega', 0, '09:00', 'Control de presión arterial', 'programada', null],
                ['Ana', 'Dr. Andrés Mora', 0, '11:30', 'Control de asma', 'programada', null],
                ['Lucía', 'Dra. Elena Paredes', 0, '16:00', 'Revisión de tratamiento', 'programada', null],
                ['Miguel', 'Dr. Martín Salas', 2, '10:00', 'Resultados de espirometría', 'programada', null],
                ['Jorge', 'Dr. Tomás Ibarra', 4, '08:00', 'Revisión de glucosa', 'programada', null],
                ['Valeria', 'Dr. Andrés Mora', 9, '15:30', 'Vacunación', 'programada', null],
            ];
            foreach ($citas as [$nombre, $medico, $dias, $hora, $motivo, $estado, $notas]) {
                $paciente = $creados[$nombre];
                $fecha = today()->addDays($dias)->setTimeFromTimeString($hora);
                Cita::firstOrCreate(
                    ['paciente_id' => $paciente->id, 'medico_id' => $medicos[$medico]->id, 'fecha_hora' => $fecha],
                    ['motivo' => $motivo, 'estado' => $estado, 'notas' => $notas],
                );
            }
        });
    }
}
