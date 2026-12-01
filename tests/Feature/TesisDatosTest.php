<?php

namespace Tests\Feature;

use App\Http\Livewire\Tesis\TesisController;
use App\Models\User;
use App\Support\TesisDatos;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Seccion de la tesis (/admin/tesis): muestra los indicadores de la tabla de
 * operacionalizacion desde un archivo fijo y no escribe en la base de la tienda.
 */
class TesisDatosTest extends TestCase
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

    private function admin(): User
    {
        $user = User::create([
            'name' => 'Admin tesis',
            'email' => 'tesis@test.com',
            'password' => Hash::make('secret'),
            'profile' => 'ADMIN',
            'status' => 'ACTIVE',
        ]);
        $user->assignRole('Admin');

        return $user;
    }

    public function test_el_archivo_trae_los_seis_indicadores_de_la_operacionalizacion(): void
    {
        $datos = TesisDatos::cargar();

        $this->assertNotNull($datos);
        $this->assertSame(
            ['Y-1', 'Y-2', 'Y-3', 'X-1', 'X-2', 'X-3'],
            array_column($datos['indicadores'], 'clave')
        );
        $this->assertCount(24, $datos['items']);

        foreach ($datos['indicadores'] as $ind) {
            $this->assertArrayHasKey('valor', $ind['objetivo']['o1']);
            $this->assertArrayHasKey('valor', $ind['objetivo']['o2']);
            $this->assertArrayHasKey('meta', $ind['objetivo']);
            // Ficha de la Tabla 11 del protocolo
            foreach (['variable_nombre', 'tipo_escala', 'instrumento', 'items', 'criterios'] as $campo) {
                $this->assertNotEmpty($ind[$campo], "{$ind['clave']} sin $campo");
            }
        }
        $this->assertSame('C-1 a C-4', $datos['indicadores'][0]['criterios']);
        $this->assertSame('1–6', $datos['indicadores'][0]['items']);

        // O1 y O2 completos para los dos informantes (7 trabajadores y 40 clientes)
        $this->assertSame(7, $datos['muestras']['trabajadores_o1']);
        $this->assertSame(40, $datos['muestras']['clientes_o1']);
        $this->assertCount(4, $datos['confiabilidad']);
        $this->assertSame('t de Student pareada', $datos['y_total']['trabajadores']['comparacion']['prueba']);
    }

    public function test_el_archivo_no_trae_nombres_de_personas(): void
    {
        $texto = file_get_contents(TesisDatos::ruta());

        $this->assertStringNotContainsString('PRUEBA', $texto);
        $this->assertStringNotContainsString('CLI-', $texto);
    }

    public function test_sin_archivo_no_falla(): void
    {
        $this->assertNull(TesisDatos::cargar(storage_path('no-existe.json')));
    }

    public function test_el_admin_ve_la_seccion_y_no_se_escribe_nada_en_la_base(): void
    {
        $admin = $this->admin();
        $escrituras = [];
        DB::listen(function ($query) use (&$escrituras) {
            if (preg_match('/^\s*(insert|update|delete|replace|alter|create|drop|truncate)\b/i', $query->sql)) {
                $escrituras[] = $query->sql;
            }
        });

        $this->actingAs($admin)->get('/admin/tesis')
            ->assertStatus(200)
            ->assertSee('Indicadores de la tesis')
            ->assertSee('solo lectura')
            ->assertSee('Tiempo medio de atención')
            ->assertSee('Ticket promedio');

        Livewire::actingAs($admin)
            ->test(TesisController::class)
            ->call('verInformante', 'trabajadores')
            ->assertSet('informante', 'trabajadores')
            ->assertSee('Volumen de pedidos gestionados')
            ->assertDontSee('Pendiente')
            ->call('verInformante', 'otro')
            ->assertSet('informante', 'clientes');

        $tablas = collect($escrituras)->reject(fn ($sql) => str_contains($sql, 'sessions'));
        $this->assertSame([], $tablas->values()->all(), 'La seccion de la tesis no debe escribir en la base');
    }
}
