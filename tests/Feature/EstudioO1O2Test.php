<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * La pagina del estudio O1 vs O2 solo muestra los datos del Libro Maestro:
 * la ve el Admin, no la ven los demas roles y no escribe nada en la base.
 */
class EstudioO1O2Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);
        Artisan::call('db:seed', ['--force' => true, '--no-interaction' => true]);
    }

    private function usuario(string $rol): User
    {
        $user = User::create(['name' => $rol, 'email' => strtolower($rol) . '@test.com', 'password' => Hash::make('secret'), 'profile' => $rol === 'Admin' ? 'ADMIN' : 'EMPLOYEE','status' => 'ACTIVE']);
        $user->assignRole($rol);

        return $user;
    }

    public function test_admin_ve_indicadores_graficas_y_registros_o1_o2(): void
    {
        $admin = $this->usuario('Admin');

        DB::enableQueryLog();
        $html = $this->actingAs($admin)->get('/admin/estudio-o1-o2')->assertOk()->getContent();
        $escrituras = collect(DB::getQueryLog())->pluck('query')
            ->filter(fn ($sql) => preg_match('/^\s*(insert|update|delete)\b.*\b(sales|sale_details|products|clientes|customers)\b/i', $sql));

        $this->assertStringNotContainsString('septiembre de 2026', $html);
        // Subseccion de Administracion, justo despues de Indicadores.
        $this->assertStringNotContainsString('href="#estudio"', $html);
        $this->assertStringContainsString('admin/estudio-o1-o2"', $html);
        $this->assertStringContainsString('Estudio O1 vs O2', $html);
        $this->assertStringContainsString('Y-1 · Tiempo medio de atención', $html);
        $this->assertStringContainsString('id="chartTicket"', $html);
        $this->assertStringContainsString('CLI-40', $html);
        $this->assertStringContainsString('EMP-07', $html);
        $this->assertStringContainsString('O2 · Después (sistema web)', $html);
        $this->assertCount(0, $escrituras);
    }

    public function test_el_cajero_no_entra(): void
    {
        $this->actingAs($this->usuario('Cajero'))->get('/admin/estudio-o1-o2')->assertStatus(403);
    }

    public function test_los_datos_traen_40_clientes_y_7_trabajadores_por_medicion(): void
    {
        $datos = \App\Http\Livewire\Estudio\EstudioController::datos();

        foreach (['o1', 'o2'] as $m) {
            $this->assertCount(40, $datos[$m]['clientes']);
            $this->assertCount(7, $datos[$m]['trabajadores']);
        }
        $this->assertCount(6, $datos['indicadores']);
    }
}
