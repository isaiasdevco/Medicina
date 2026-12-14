<?php

namespace Tests\Feature;

use App\Models\Cita;
use App\Models\Medico;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_command_creates_an_authorized_account_with_a_random_password_and_fictional_data(): void
    {
        $this->artisan('app:demo')->assertSuccessful()->expectsOutputToContain('demo@medicina.test');

        $user = User::where('email', 'demo@medicina.test')->firstOrFail();
        $this->assertTrue($user->is_staff);
        $this->assertSame(6, Paciente::count());
        $this->assertSame(6, Medico::count());
        $this->assertFalse(Hash::check('password', $user->password));
    }

    public function test_running_demo_again_rotates_the_password_without_duplicating_data(): void
    {
        $this->artisan('app:demo')->assertSuccessful();
        $first = User::firstOrFail()->password;
        $this->artisan('app:demo')->assertSuccessful();

        $this->assertNotSame($first, User::firstOrFail()->password);
        $this->assertSame(1, User::count());
        $this->assertSame(6, Paciente::count());
        $this->assertSame(14, Cita::count());
    }

    public function test_demo_command_can_authorize_an_existing_account_by_email(): void
    {
        $user = User::factory()->create(['email' => 'revisor@example.test', 'name' => 'Revisor']);
        $this->artisan('app:demo', ['--email' => 'revisor@example.test'])->assertSuccessful();

        $this->assertTrue($user->fresh()->is_staff);
        $this->assertSame('Revisor', $user->fresh()->name);
        $this->artisan('app:demo', ['--email' => 'no-es-correo'])->assertFailed();
    }

    public function test_demo_command_is_refused_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('app:demo')->assertFailed();

        $this->assertSame(0, User::count());
        $this->assertSame(0, Paciente::count());
    }

    public function test_pending_screen_shows_the_authorization_command_only_in_local(): void
    {
        $user = User::factory()->create(['email' => 'pendiente@example.test']);

        $this->app['env'] = 'local';
        $this->actingAs($user)->get('/home')->assertOk()
            ->assertSee('php artisan app:authorize-staff pendiente@example.test');

        $this->app['env'] = 'production';
        $this->get('/home')->assertOk()
            ->assertSee('pendiente de autorización')
            ->assertDontSee('app:authorize-staff');
    }
}
