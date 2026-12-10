<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Canal por el que llego el pedido: web (tienda en linea), telefono o mostrador.
 * Las ventas que ya existen se clasifican por quien las capturo: si las hizo
 * alguien del panel (usuario_id) son de mostrador; si no, llegaron por la web.
 */
class AddCanalToSalesTable extends Migration
{
    public function up()
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('canal', 20)->default('web')->after('tipo_entrega');
            $table->index('canal');
        });

        DB::table('sales')->whereNotNull('usuario_id')->update(['canal' => 'mostrador']);
    }

    public function down()
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex(['canal']);
            $table->dropColumn('canal');
        });
    }
}
