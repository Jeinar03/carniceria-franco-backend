<?php

namespace Tests\Feature;

use App\Http\Livewire\Despachos\DespachosController;
use App\Mail\OrderStatusMail;
use App\Models\Customers;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SiteConfig;
use App\Models\User;
use App\Services\OrderNotificationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Canal por el que llega un pedido: web (tienda), telefono o mostrador (panel).
 */
class CanalPedidoTest extends TestCase
{
    private Customers $cliente;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);
        Artisan::call('db:seed', ['--force' => true, '--no-interaction' => true]);

        $this->cliente = Customers::create([
            'nombre' => 'Doña',
            'apellido' => 'Juanita',
            'correo' => 'juanita@test.com',
            'password' => Hash::make('cliente123'),
            'estatus' => 'activo',
        ]);

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => Hash::make('secret'),
        ]);
        $this->admin->assignRole('Admin');
    }

    private function producto(): Product
    {
        return Product::where('activo', true)->where('en_oferta', false)->firstOrFail();
    }

    private function comprarEnTienda(array $extra = [])
    {
        Sanctum::actingAs($this->cliente, ['cliente']);

        return $this->postJson('/api/v1/ventas', array_merge([
            'acepta_aviso_mandadito' => true, 'direccion_entrega' => 'Calle Prueba 1, Centro',
            'metodo_pago' => 'transferencia',
            'productos' => [['product_id' => $this->producto()->id, 'cantidad' => 1]],
        ], $extra));
    }

    public function test_la_tienda_marca_el_pedido_como_web(): void
    {
        Mail::fake();
        $id = $this->comprarEnTienda()->assertStatus(201)->json('data.id');

        $this->assertSame(Sale::CANAL_WEB, Sale::findOrFail($id)->canal);
    }

    public function test_el_panel_guarda_mostrador_si_asi_se_elige(): void
    {
        Mail::fake();

        // Sin cliente el canal propuesto es mostrador (la venta sin cliente no se
        // prueba aqui: SQLite no aplica la migracion que hace nullable customer_id).
        Livewire::actingAs($this->admin)
            ->test(DespachosController::class)
            ->assertSet('createCanal', Sale::CANAL_MOSTRADOR)
            ->set('createCustomerId', (string) $this->cliente->id)
            ->set('createCanal', Sale::CANAL_MOSTRADOR)
            ->call('addProductToCart', $this->producto()->id)
            ->call('createOrder')
            ->assertEmitted('pedido-creado');

        $this->assertSame(Sale::CANAL_MOSTRADOR, Sale::latest('id')->firstOrFail()->canal);
    }

    public function test_el_panel_con_cliente_propone_telefono(): void
    {
        Mail::fake();

        Livewire::actingAs($this->admin)
            ->test(DespachosController::class)
            ->set('createCustomerId', (string) $this->cliente->id)
            ->assertSet('createCanal', Sale::CANAL_TELEFONO)
            ->call('addProductToCart', $this->producto()->id)
            ->call('createOrder')
            ->assertEmitted('pedido-creado');

        $this->assertSame(Sale::CANAL_TELEFONO, Sale::latest('id')->firstOrFail()->canal);
    }

    public function test_el_panel_rechaza_canal_web_o_invalido(): void
    {
        Mail::fake();

        foreach (['web', 'fax'] as $canal) {
            Livewire::actingAs($this->admin)
                ->test(DespachosController::class)
                ->set('createCustomerId', (string) $this->cliente->id)
                ->set('createCanal', $canal)
                ->call('addProductToCart', $this->producto()->id)
                ->call('createOrder')
                ->assertEmitted('despacho-error');
        }

        $this->assertSame(0, Sale::count());
    }

    public function test_despachos_muestra_la_etiqueta_del_canal(): void
    {
        $venta = new Sale(['canal' => Sale::CANAL_TELEFONO]);
        $this->assertSame('Teléfono', $venta->canalEtiqueta()[0]);
        $this->assertSame('Web', (new Sale())->canalEtiqueta()[0]);
    }
}
