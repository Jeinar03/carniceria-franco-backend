<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Support\HoraLocal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

class Sale extends Model
{
    use HasFactory;

    protected $table = 'sales';

    // Estatus de pago/venta (columna `estatus`)
    const ESTATUS_COMPLETADA = 'completada';
    const ESTATUS_PENDIENTE = 'pendiente';
    const ESTATUS_CANCELADA = 'cancelada';

    // Estado de envío/despacho (columna `estado_envio`)
    const ENVIO_PENDIENTE = 'Pendiente';
    const ENVIO_PROCESANDO = 'Procesando';
    const ENVIO_LISTO = 'Listo_para_enviar';
    const ENVIO_ENVIADO = 'Enviado';
    const ENVIO_ENTREGADO = 'Entregado';

    // Forma de entrega (columna `tipo_entrega`): el mandadito es un servicio externo, sin seguimiento.
    const ENTREGA_MANDADITO = 'mandadito';
    const ENTREGA_RECOGER = 'recoger';
    const TIPOS_ENTREGA = [self::ENTREGA_MANDADITO, self::ENTREGA_RECOGER];

    // Canal por el que llegó el pedido (columna `canal`).
    const CANAL_WEB = 'web';
    const CANAL_TELEFONO = 'telefono';
    const CANAL_MOSTRADOR = 'mostrador';
    const CANALES = [self::CANAL_WEB, self::CANAL_TELEFONO, self::CANAL_MOSTRADOR];
    const CANALES_PANEL = [self::CANAL_MOSTRADOR, self::CANAL_TELEFONO];

    protected $fillable = [
        'customer_id',
        'folio',
        'fecha_venta',
        'fecha_entrega',
        'tipo_entrega',
        'canal',
        'direccion_entrega',
        'referencias_entrega',
        'ubicacion_url',
        'aviso_mandadito_aceptado_at',
        'subtotal',
        'descuento',
        'impuestos',
        'total',
        'metodo_pago',
        'mercadopago_payment_id',
        'mercadopago_status',
        'mercadopago_status_detail',
        'transferencia_estado',
        'transferencia_evidencia_path',
        'transferencia_subida_at',
        'transferencia_validada_at',
        'transferencia_validada_por',
        'estatus',
        'notas',
        'usuario_id',
        'estado_envio',
        'entregado_at',
        'entregado_por',
        'cancelacion_solicitada_at',
        'cancelacion_motivo',
        'cancelado_at',
        'cancelado_por_tipo',
        'reembolso_id',
        'reembolso_estado',
        'reembolso_monto',
        'reembolsado_at',
        'requiere_revision',
    ];

    protected $casts = [
        'fecha_venta' => 'datetime',
        'fecha_entrega' => 'date',
        'subtotal' => 'decimal:2',
        'descuento' => 'decimal:2',
        'impuestos' => 'decimal:2',
        'total' => 'decimal:2',
        'transferencia_subida_at' => 'datetime',
        'transferencia_validada_at' => 'datetime',
        'entregado_at' => 'datetime',
        'aviso_mandadito_aceptado_at' => 'datetime',
        'cancelacion_solicitada_at' => 'datetime',
        'cancelado_at' => 'datetime',
        'reembolsado_at' => 'datetime',
        'reembolso_monto' => 'decimal:2',
        'requiere_revision' => 'boolean',
    ];

    protected $attributes = [
        'estatus' => 'completada',
        'metodo_pago' => 'efectivo',
        'tipo_entrega' => self::ENTREGA_MANDADITO,
        'subtotal' => 0,
        'descuento' => 0,
        'impuestos' => 0,
        'transferencia_estado' => null,
    ];

    protected $appends = [
        'transferencia_evidencia_url',
    ];

    // Relación: Una venta pertenece a un cliente
    public function customer()
    {
        return $this->belongsTo(Customers::class, 'customer_id');
    }

    // Relación: Una venta tiene muchos detalles
    public function details()
    {
        return $this->hasMany(SaleDetail::class, 'sale_id');
    }

    // Relación: Una venta puede ser registrada por un usuario
    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    // Relación: usuario que marcó la venta como entregada
    public function entregadoPor()
    {
        return $this->belongsTo(User::class, 'entregado_por');
    }

    public function indicadorRespuestas()
    {
        return $this->hasMany(IndicadorRespuesta::class, 'sale_id');
    }

    /**
     * Etiqueta del canal para mostrar en el panel: [texto, clase del badge, icono].
     */
    public function canalEtiqueta(): array
    {
        switch ($this->canal) {
            case self::CANAL_TELEFONO:
                return ['Teléfono', 'badge-warning', 'fas fa-phone'];
            case self::CANAL_MOSTRADOR:
                return ['Mostrador', 'badge-dark', 'fas fa-cash-register'];
            default:
                return ['Web', 'badge-info', 'fas fa-globe'];
        }
    }

    public function esParaRecoger(): bool
    {
        return $this->tipo_entrega === self::ENTREGA_RECOGER;
    }

    // Datos de entrega del mandadito. Si el pedido no trae su propia direccion (ventas anteriores
    // o capturadas en el panel sin ella) se usan los datos guardados del cliente.
    private function usaDireccionDelPedido(): bool
    {
        return filled($this->direccion_entrega);
    }

    public function direccionDeEntrega(): ?string
    {
        return $this->usaDireccionDelPedido() ? $this->direccion_entrega : (filled($this->customer?->direccion) ? $this->customer->direccion : null);
    }

    public function referenciasDeEntrega(): ?string
    {
        $valor = $this->usaDireccionDelPedido() ? $this->referencias_entrega : $this->customer?->referencias;

        return filled($valor) ? $valor : null;
    }

    public function ubicacionDeEntrega(): ?string
    {
        $valor = $this->usaDireccionDelPedido() ? $this->ubicacion_url : $this->customer?->ubicacion_url;

        return filled($valor) ? $valor : null;
    }

    /** Link para abrir en Maps: el que dio el cliente o, si no hay, una busqueda con su direccion. */
    public function enlaceMapaEntrega(): ?string
    {
        if ($link = $this->ubicacionDeEntrega()) {
            return $link;
        }

        $direccion = $this->direccionDeEntrega();

        return $direccion ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($direccion) : null;
    }

    /** Texto listo para pegar en WhatsApp y mandarselo al mandadito. */
    public function textoParaMandadito(): string
    {
        $cliente = $this->customer;
        $lineas = [
            'Pedido ' . $this->folio,
            'Cliente: ' . ($cliente ? trim($cliente->nombre . ' ' . $cliente->apellido) : 'Cliente General'),
        ];

        if ($cliente && filled($cliente->telefono)) {
            $lineas[] = 'Teléfono: ' . $cliente->telefono;
        }
        if ($direccion = $this->direccionDeEntrega()) {
            $lineas[] = 'Dirección: ' . $direccion;
        }
        if ($referencias = $this->referenciasDeEntrega()) {
            $lineas[] = 'Referencias: ' . $referencias;
        }
        if ($enlace = $this->enlaceMapaEntrega()) {
            $lineas[] = 'Mapa: ' . $enlace;
        }

        return implode("\n", $lineas);
    }

    // Scope para ventas completadas
    public function scopeCompletadas($query)
    {
        return $query->where('estatus', self::ESTATUS_COMPLETADA);
    }

    // Scope para ventas pendientes
    public function scopePendientes($query)
    {
        return $query->where('estatus', self::ESTATUS_PENDIENTE);
    }

    // Scope para ventas canceladas
    public function scopeCanceladas($query)
    {
        return $query->where('estatus', self::ESTATUS_CANCELADA);
    }

    // Scope para pedidos programados a una fecha de entrega futura (posterior a hoy)
    public function scopeProgramadas($query)
    {
        return $query->whereDate('fecha_entrega', '>', HoraLocal::hoy());
    }

    // Scope: ventas en la cola de Despachos (sin enviar ni entregar) que no estan canceladas
    public function scopeEnColaDespacho($query)
    {
        return $query->whereIn('estado_envio', [self::ENVIO_PENDIENTE, self::ENVIO_PROCESANDO, self::ENVIO_LISTO])
            ->where('estatus', '!=', self::ESTATUS_CANCELADA)
            ->where(function ($q) {
                // Un pedido de Mercado Pago sin pagar no se prepara: aparece hasta que el pago se aprueba.
                $q->where('metodo_pago', '!=', 'mercado_pago')
                    ->orWhere('estatus', self::ESTATUS_COMPLETADA);
            });
    }

    /** Pagado = completada. Mercado Pago pendiente o transferencia sin aprobar es "sin pagar". */
    public function estaPagada(): bool
    {
        return $this->estatus === self::ESTATUS_COMPLETADA;
    }

    public function estaCancelada(): bool
    {
        return $this->estatus === self::ESTATUS_CANCELADA;
    }

    public function tieneCancelacionSolicitada(): bool
    {
        return $this->cancelacion_solicitada_at !== null && !$this->estaCancelada();
    }

    // Scope para pedidos de entrega inmediata (sin fecha_entrega o ya vencida/hoy)
    public function scopeEntregaInmediata($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('fecha_entrega')
                ->orWhereDate('fecha_entrega', '<=', HoraLocal::hoy());
        });
    }

    // Scope para ventas por rango de fechas
    public function scopeEntreFechas($query, $fechaInicio, $fechaFin)
    {
        return $query->whereBetween('fecha_venta', [$fechaInicio, $fechaFin]);
    }

    // Scope para ventas por cliente
    public function scopePorCliente($query, $customerId)
    {
        return $query->where('customer_id', $customerId);
    }

    // Scope para ventas por método de pago
    public function scopePorMetodoPago($query, $metodo)
    {
        return $query->where('metodo_pago', $metodo);
    }

    /**
     * Marca la venta como entregada de inmediato: cierra todas sus líneas de
     * despacho y pone el estado de envío en "Entregado" sin pasar por la
     * cola de Despachos. Pensado para la venta de mostrador (cliente
     * general), donde el producto se entrega en el momento del cobro.
     */
    public function marcarEntregadaMostrador(?int $usuarioId = null): self
    {
        $this->estado_envio = self::ENVIO_ENTREGADO;
        $this->entregado_at = now();
        $this->entregado_por = $usuarioId ?: $this->entregado_por;
        $this->save();

        $this->details()->update(['estado_despacho' => 1]);

        return $this;
    }

    /**
     * Determina si una venta puede/debe entregarse sola al crearse o al
     * aprobarse su pago: es venta de mostrador (sin cliente registrado, o
     * dado de alta al vuelo), no tiene fecha de entrega programada a
     * futuro, y su pago ya quedó confirmado.
     */
    public function esElegibleParaEntregaMostrador(): bool
    {
        if ($this->estatus !== self::ESTATUS_COMPLETADA) {
            return false;
        }

        if ($this->fecha_entrega && $this->fecha_entrega->toDateString() > HoraLocal::hoy()) {
            return false;
        }

        return true;
    }

    // Accessor para calcular el número de items
    public function getItemsCountAttribute()
    {
        return $this->details()->sum('cantidad');
    }

    public function getTransferenciaEvidenciaUrlAttribute()
    {
        if (!$this->transferencia_evidencia_path) {
            return null;
        }

        return route('api.ventas.transferencia.evidencia.show', ['saleId' => $this->id]);
    }

    // Método estático para generar folio único
    public static function generarFolio()
    {
        // El dia del folio es el de la tienda (Mexico), no el UTC en que se guardan las fechas.
        $fecha = HoraLocal::ahora()->format('Ymd');
        $ultimo = self::where('folio', 'like', $fecha . '-%')
            ->orderBy('folio', 'desc')
            ->first();

        $consecutivo = $ultimo ? intval(substr($ultimo->folio, -4)) + 1 : 1;

        return $fecha . '-' . str_pad($consecutivo, 4, '0', STR_PAD_LEFT);
    }

    /** El folio lo genero el sistema (si lo escribio quien creo la venta, no se cambia). */
    protected bool $folioAutomatico = false;

    /**
     * Dos ventas simultaneas pueden calcular el mismo folio. El indice unico de folio rechaza la segunda
     * y aqui se vuelve a calcular (ya con la primera guardada) en vez de dejar un folio repetido.
     */
    protected function performInsert(Builder $query)
    {
        $intentos = 0;

        while (true) {
            try {
                return parent::performInsert($query);
            } catch (QueryException $e) {
                if (!$this->folioAutomatico || !$this->esFolioDuplicado($e) || ++$intentos >= 5) {
                    throw $e;
                }

                $this->folio = static::generarFolio();
            }
        }
    }

    private function esFolioDuplicado(QueryException $e): bool
    {
        return str_contains($e->getMessage(), 'folio') && in_array((string) $e->getCode(), ['23000', '19'], true);
    }

    // Boot method para generar folio automáticamente
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($sale) {
            if (!$sale->folio) {
                $sale->folio = static::generarFolio();
                $sale->folioAutomatico = true;
            }
        });

        // Total gastado y Compras realizadas del cliente salen siempre de sus ventas pagadas:
        // se recalculan cuando una venta se crea o cambia de estatus, total o cliente.
        static::saved(function (Sale $sale) {
            if (!$sale->wasRecentlyCreated && !$sale->wasChanged(['estatus', 'total', 'customer_id'])) {
                return;
            }

            $clientes = [$sale->customer_id];
            if ($sale->wasChanged('customer_id')) {
                $clientes[] = $sale->getOriginal('customer_id');
            }

            foreach (array_unique(array_filter($clientes)) as $clienteId) {
                Customers::find($clienteId)?->recalcularEstadisticas();
            }
        });
    }
}
