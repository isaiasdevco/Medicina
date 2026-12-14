<?php

namespace Tests\Feature;

use App\Http\Controllers\DemoController;
use App\Models\Cita;
use App\Models\Medico;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_button_is_hidden_and_route_disabled_by_default(): void
    {
        config(['app.demo' => false]);

        $this->get('/login')->assertOk()->assertDontSee('Probar con cuenta demo');
        $this->get('/')->assertOk()->assertDontSee('Probar con cuenta demo');
        $this->post('/demo')->assertNotFound();
        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_visitor_can_enter_demo_with_one_click_and_sees_fictitious_data(): void
    {
        config(['app.demo' => true]);

        $this->get('/login')->assertOk()->assertSee('Probar con cuenta demo')->assertSee(route('demo.login'), false);
        $this->get('/')->assertOk()->assertSee('Probar con cuenta demo');

        $this->post('/demo')->assertRedirect(route('home'));

        $user = User::where('email', DemoController::EMAIL)->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->can('access-clinic'));
        $this->assertSame(6, Paciente::count());
        $this->assertSame(6, Medico::count());
        $this->assertSame(14, Cita::count());

        $this->get('/home')->assertOk()->assertSee('Estás usando la cuenta de demostración')->assertSee('Agenda de hoy');
        $this->get('/lista')->assertOk();
    }

    public function test_repeated_demo_logins_reuse_the_account_and_do_not_reload_existing_data(): void
    {
        config(['app.demo' => true]);
        $this->post('/demo');
        $this->post('/logout');
        Paciente::firstOrFail()->delete();

        $this->post('/demo')->assertRedirect(route('home'));

        $this->assertSame(1, User::count());
        $this->assertSame(5, Paciente::count());
    }

    public function test_regular_accounts_do_not_get_the_demo_notice(): void
    {
        config(['app.demo' => true]);
        $user = User::factory()->create();
        $user->forceFill(['is_staff' => true])->save();

        $this->actingAs($user)->get('/home')->assertOk()->assertDontSee('Estás usando la cuenta de demostración');
        $this->post('/demo')->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_demo_login_returns_to_the_page_the_visitor_asked_for(): void
    {
        config(['app.demo' => true]);

        $this->get('/citas')->assertRedirect(route('login'));
        $this->post('/demo')->assertRedirect('/citas');
        $this->get('/citas')->assertOk()->assertSee('Bienvenido a la demostración');
    }

    public function test_error_pages_are_in_spanish_and_offer_a_way_back(): void
    {
        $this->get('/no-existe')->assertNotFound()->assertSee('Página no encontrada')->assertSee('Iniciar sesión')->assertDontSee('Not Found');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/lista')->assertForbidden()->assertSee('Acceso no autorizado')->assertSee('Ir al panel principal');
    }
}
