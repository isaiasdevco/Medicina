<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Medico;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CitasTest extends TestCase
{
    use RefreshDatabase;

    private Paciente $paciente;

    private Medico $medico;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-14 08:00:00');
        $this->medico = Medico::create(['nombre' => 'Dra. Ficticia', 'especialidad' => 'Cardiología']);
        $this->paciente = Paciente::create([
            'nombre' => 'Ana', 'apellido' => 'Ficticia', 'fecha_nacimiento' => '1990-05-20', 'enfermedades' => 'Control',
        ]);
        $this->paciente->medicos()->attach($this->medico);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function staff(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_staff' => true])->save();

        return $user;
    }

    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'paciente_id' => $this->paciente->id, 'medico_id' => $this->medico->id,
            'fecha_hora' => '2026-12-15T09:30', 'motivo' => 'Control de presión',
        ];
    }

    public static function rutasCitas(): array
    {
        return [['GET', '/citas'], ['GET', '/citas/crear'], ['POST', '/citas'], ['GET', '/citas/1/edit'],
            ['PUT', '/citas/1'], ['PATCH', '/citas/1/estado'], ['DELETE', '/citas/1'], ['GET', '/lista/exportar']];
    }

    #[DataProvider('rutasCitas')]
    public function test_appointment_routes_require_clinical_access(string $metodo, string $url): void
    {
        Cita::create($this->datos(['fecha_hora' => '2026-12-15 09:30:00']));
        $this->call($metodo, $url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->call($metodo, $url)->assertForbidden();
    }

    public function test_staff_can_schedule_an_appointment_and_see_it_in_agenda_and_patient_record(): void
    {
        $this->actingAs($this->staff())->post('/citas', $this->datos())
            ->assertSessionHasNoErrors()->assertRedirect(route('paciente.show', $this->paciente));

        $cita = Cita::firstOrFail();
        $this->assertSame('programada', $cita->estado);
        $this->assertSame('2026-12-15 09:30', $cita->fecha_hora->format('Y-m-d H:i'));
        $this->get('/citas')->assertOk()->assertSee('Ana Ficticia')->assertSee('Control de presión')->assertSee('09:30');
        $this->get(route('paciente.show', $this->paciente))->assertOk()->assertSee('Historial de citas')->assertSee('Control de presión');
        $this->get('/citas/crear?paciente='.$this->paciente->id)->assertOk()->assertSee('Programar cita');
    }

    public function test_doctor_cannot_be_double_booked_and_past_dates_are_rejected(): void
    {
        $this->actingAs($this->staff())->post('/citas', $this->datos())->assertSessionHasNoErrors();

        $this->post('/citas', $this->datos(['motivo' => 'Otra']))
            ->assertSessionHasErrors(['fecha_hora' => 'El médico ya tiene una cita programada a esa hora.']);
        $this->post('/citas', $this->datos(['fecha_hora' => '2026-12-01T10:00']))
            ->assertSessionHasErrors(['fecha_hora' => 'Una cita programada no puede tener una fecha pasada.']);
        $this->post('/citas', $this->datos(['medico_id' => 9999, 'motivo' => '']))->assertSessionHasErrors(['medico_id', 'motivo']);
        $this->assertSame(1, Cita::count());
    }

    public function test_cancelled_slot_can_be_reused(): void
    {
        Cita::create($this->datos(['fecha_hora' => '2026-12-15 09:30:00', 'estado' => 'cancelada']));
        $this->actingAs($this->staff())->post('/citas', $this->datos())->assertSessionHasNoErrors();
        $this->assertSame(2, Cita::count());
    }

    public function test_appointment_can_be_attended_with_notes_edited_and_deleted(): void
    {
        $cita = Cita::create($this->datos(['fecha_hora' => '2026-12-14 07:00:00']));
        $this->actingAs($this->staff());

        $this->patch(route('cita.estado', $cita), ['estado' => 'atendida'])->assertSessionHasNoErrors();
        $this->assertSame('atendida', $cita->fresh()->estado);
        $this->patch(route('cita.estado', $cita), ['estado' => 'inventado'])->assertSessionHasErrors('estado');

        // Una cita pasada puede editarse para añadir notas sin cambiar su fecha.
        $this->put(route('cita.update', $cita), $this->datos([
            'fecha_hora' => '2026-12-14T07:00', 'estado' => 'atendida', 'notas' => 'Presión estable.',
        ]))->assertSessionHasNoErrors()->assertRedirect(route('cita.index'));
        $this->assertSame('Presión estable.', $cita->fresh()->notas);
        $this->get(route('paciente.show', $this->paciente))->assertSee('Presión estable.');

        $this->delete(route('cita.delete', $cita))->assertRedirect(route('cita.index'));
        $this->assertSame(0, Cita::count());
    }

    public function test_agenda_filters_by_day_state_and_doctor(): void
    {
        $otro = Medico::create(['nombre' => 'Dr. Otro', 'especialidad' => 'Pediatría']);
        Cita::create($this->datos(['fecha_hora' => '2026-12-14 10:00:00', 'motivo' => 'Hoy']));
        Cita::create($this->datos(['fecha_hora' => '2026-12-16 10:00:00', 'motivo' => 'Miércoles', 'medico_id' => $otro->id]));
        Cita::create($this->datos(['fecha_hora' => '2026-12-17 10:00:00', 'motivo' => 'Cancelada', 'estado' => 'cancelada']));
        Cita::create($this->datos(['fecha_hora' => '2026-12-01 10:00:00', 'motivo' => 'Pasada', 'estado' => 'atendida']));
        $this->actingAs($this->staff());

        $motivos = fn (string $url) => $this->get($url)->assertOk()->viewData('citas')->pluck('motivo')->all();
        $this->assertSame(['Hoy', 'Miércoles', 'Cancelada'], $motivos('/citas'));
        $this->assertSame(['Hoy'], $motivos('/citas?fecha=2026-12-14'));
        $this->assertSame(['Cancelada'], $motivos('/citas?estado=cancelada'));
        $this->assertSame(['Miércoles'], $motivos('/citas?medico='.$otro->id));
        $this->assertSame(['Pasada'], $motivos('/citas?fecha=2026-12-01'));
    }

    public function test_dashboard_shows_today_agenda_and_counts(): void
    {
        Cita::create($this->datos(['fecha_hora' => '2026-12-14 10:00:00', 'motivo' => 'Consulta de hoy']));
        Cita::create($this->datos(['fecha_hora' => '2026-12-18 10:00:00', 'motivo' => 'Esta semana']));

        $this->actingAs($this->staff())->get('/home')->assertOk()
            ->assertSee('Agenda de hoy')->assertSee('Consulta de hoy')->assertDontSee('Esta semana')
            ->assertViewHas('resumen', fn ($resumen) => $resumen['citasHoy'] === 1 && $resumen['proximaSemana'] === 2);
    }

    public function test_doctor_with_appointments_cannot_be_deleted_and_patient_deletion_removes_them(): void
    {
        $this->paciente->medicos()->detach();
        Cita::create($this->datos(['fecha_hora' => '2026-12-15 09:30:00']));
        $this->actingAs($this->staff())->delete(route('medico.delete', $this->medico))->assertSessionHasErrors('medico');
        $this->assertDatabaseHas('medicos', ['id' => $this->medico->id]);

        $this->delete(route('paciente.delete', $this->paciente));
        $this->assertSame(0, Cita::count());
    }

    public function test_patient_contact_fields_are_validated_and_shown(): void
    {
        $this->actingAs($this->staff());
        $base = ['nombre' => 'Luis', 'apellido' => 'Prueba', 'fecha_nacimiento' => '1980-01-01', 'enfermedades' => 'Ninguna', 'medico_id' => [$this->medico->id]];

        $this->post('/form', $base + ['telefono' => 'abc', 'grupo_sanguineo' => 'Z+'])->assertSessionHasErrors(['telefono', 'grupo_sanguineo']);
        $this->post('/form', $base + ['telefono' => '+593 99 555 0101', 'grupo_sanguineo' => 'AB-'])->assertSessionHasNoErrors();

        $paciente = Paciente::where('nombre', 'Luis')->firstOrFail();
        $this->assertSame('AB-', $paciente->grupo_sanguineo);
        $this->get(route('paciente.show', $paciente))->assertSee('+593 99 555 0101')->assertSee('AB-');
    }

    public function test_patients_can_be_exported_to_csv_with_search_and_formula_protection(): void
    {
        Paciente::create(['nombre' => '=HYPERLINK("x")', 'apellido' => 'Riesgo', 'fecha_nacimiento' => '2000-01-01', 'enfermedades' => 'Prueba']);
        $this->actingAs($this->staff());

        $csv = $this->get('/lista/exportar')->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFCódigo;Nombre;Apellido", $csv);
        $this->assertStringContainsString('Ana;Ficticia;20/05/1990;36;', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);

        $filtrado = $this->get('/lista/exportar?q=Riesgo')->streamedContent();
        $this->assertStringNotContainsString('Ficticia', $filtrado);
    }
}
