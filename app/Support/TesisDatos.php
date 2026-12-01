<?php

namespace App\Support;

/**
 * Datos de la investigacion de titulacion (antes y despues de la app).
 *
 * Salen de un archivo fijo generado con tools/tesis/generar_indicadores.py.
 * Solo se leen: no tocan ni consultan la base de la tienda.
 */
class TesisDatos
{
    public static function ruta(): string
    {
        return resource_path('data/tesis/indicadores.json');
    }

    public static function cargar(?string $ruta = null): ?array
    {
        $ruta = $ruta ?? self::ruta();

        if (!is_file($ruta)) {
            return null;
        }

        $datos = json_decode((string) file_get_contents($ruta), true);

        return is_array($datos) && isset($datos['indicadores']) ? $datos : null;
    }
}
