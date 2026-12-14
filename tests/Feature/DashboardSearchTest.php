<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Medico;
use App\Models\Paciente;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardSearchTest extends TestCase
{
    use RefreshDatabase;

    private function staff(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_staff' => true])->save();

        return $user;
    }

    private function patient(string $nombre, string $enfermedades, Medico $medico, ?string $alergias = null): Paciente
    {
        $patient = Paciente::create([
            'nombre' => $nombre, 'apellido' => 'Ficticio', 'fecha_nacimiento' => '1990-05-20',
            'enfermedades' => $enfermedades, 'alergias' => $alergias,
        ]);
        $patient->medicos()->attach($medico);

        return $patient;
    }

    public function test_dashboard_shows_totals_recent_patients_and_specialties(): void
    {
        $cardio = Medico::create(['nombre' => 'Dra. Ficticia', 'especialidad' => 'Cardiología']);
        Medico::create(['nombre' => 'Dr. Ficticio', 'especialidad' => 'Pediatría']);
        $this->patient('Ana', 'Asma', $cardio, 'Polen');
        $this->patient('Luis', 'Gripe', $cardio);

        $this->actingAs($this->staff())->get('/home')->assertOk()
            ->assertSeeInOrder(['Pacientes registrados', 'Citas de hoy', 'Próximos 7 días', 'Médicos'])
            ->assertSee('Últimos pacientes registrados')
            ->assertSee('Ana Ficticio')
            ->assertSee('Cardiología')
            ->assertSee('1 con alergias')
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private')
            ->assertViewHas('resumen', ['pacientes' => 2, 'citasHoy' => 0, 'proximaSemana' => 0, 'medicos' => 2]);
    }

    public function test_dashboard_never_exposes_patients_to_unapproved_users(): void
    {
        $this->patient('Secreto', 'Confidencial', Medico::create(['nombre' => 'Dr. X', 'especialidad' => 'General']));

        $this->actingAs(User::factory()->create())->get('/home')->assertOk()
            ->assertSee('pendiente de autorización')
            ->assertDontSee('Secreto')
            ->assertViewMissing('resumen');
    }

    public function test_patient_list_can_be_searched_by_name_disease_allergy_or_doctor(): void
    {
        $cardio = Medico::create(['nombre' => 'Dra. Vega', 'especialidad' => 'Cardiología']);
        $pedia = Medico::create(['nombre' => 'Dr. Mora', 'especialidad' => 'Pediatría']);
        $this->patient('Ana', 'Asma', $pedia, 'Penicilina');
        $this->patient('Luis', 'Hipertensión', $cardio);
        $this->actingAs($this->staff());

        foreach (['ana' => 'Ana', 'hiperten' => 'Luis', 'penicilina' => 'Ana', 'Vega' => 'Luis', 'pediatría' => 'Ana'] as $query => $expected) {
            $pacientes = $this->get('/lista?q='.urlencode($query))->assertOk()->viewData('pacientes');
            $this->assertSame([$expected], $pacientes->pluck('nombre')->all(), "Búsqueda: $query");
        }
        $this->get('/lista?q=inexistente')->assertOk()->assertSee('No hay pacientes que coincidan con la búsqueda.');
        $this->get('/lista?q='.str_repeat('a', 101))->assertSessionHasErrors('q');
    }

    public function test_doctor_list_can_be_searched_by_name_or_specialty(): void
    {
        Medico::create(['nombre' => 'Dra. Vega', 'especialidad' => 'Cardiología']);
        Medico::create(['nombre' => 'Dr. Mora', 'especialidad' => 'Pediatría']);
        $this->actingAs($this->staff());

        $this->assertSame(['Dr. Mora'], $this->get('/listaMedico?q=pedia')->viewData('medicos')->pluck('nombre')->all());
        $this->assertSame(['Dra. Vega'], $this->get('/listaMedico?q=vega')->viewData('medicos')->pluck('nombre')->all());
        $this->get('/listaMedico')->assertSee('Dr. Mora')->assertSee('Dra. Vega');
    }

    public function test_patient_detail_shows_age_allergies_doctors_and_actions(): void
    {
        Carbon::setTestNow('2026-12-14');
        $patient = $this->patient('Ana', 'Asma leve', Medico::create(['nombre' => 'Dr. Mora', 'especialidad' => 'Pediatría']), 'Polen, Ácaros');

        $this->actingAs($this->staff())->get(route('paciente.show', $patient))->assertOk()
            ->assertSee('Ana Ficticio')->assertSee('36 años')
            ->assertSee('Polen')->assertSee('Ácaros')
            ->assertSee('Dr. Mora')->assertSee('Pediatría')
            ->assertSee(route('paciente.pdf', $patient))
            ->assertSee(route('paciente.edit', $patient));
        $this->get('/paciente/999999')->assertNotFound();
        $this->assertSame(36, $patient->edad);
        Carbon::setTestNow();
    }

    public function test_updating_a_patient_returns_to_its_detail_page(): void
    {
        $medico = Medico::create(['nombre' => 'Dr. Mora', 'especialidad' => 'Pediatría']);
        $patient = $this->patient('Ana', 'Asma', $medico);

        $this->actingAs($this->staff())->put(route('paciente.update', $patient), [
            'nombre' => 'Ana', 'apellido' => 'Ficticio', 'fecha_nacimiento' => '1990-05-20',
            'enfermedades' => 'Asma controlada', 'medico_id' => [$medico->id],
        ])->assertRedirect(route('paciente.show', $patient));
    }

    public function test_validation_messages_are_in_spanish(): void
    {
        $this->actingAs($this->staff())->post('/form', [])
            ->assertSessionHasErrors(['nombre' => 'El campo nombre es obligatorio.']);
        $this->post('/form', ['fecha_nacimiento' => '2999-01-01'])
            ->assertSessionHasErrors(['fecha_nacimiento' => 'La fecha de nacimiento no puede ser posterior a hoy.']);
    }

    public function test_demo_seeder_creates_fictional_data_without_accounts_and_is_repeatable(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertSame(6, Medico::count());
        $this->assertSame(6, Paciente::count());
        $this->assertSame(14, Cita::count());
        $this->assertSame(0, User::count());
        $this->assertTrue(Paciente::with('medicos')->get()->every(fn ($p) => $p->medicos->isNotEmpty()));
    }
}
