<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GuiaEntregaVenta extends Model
{
    use HasFactory;

    protected $table = 'guias_entrega_venta';

    protected $fillable = [
        'numero',
        'fecha',
        'venta_id',
        'cliente_id',
        'transportista',
        'placa_vehiculo',
        'conductor',
        'dni_conductor',
        'punto_partida',
        'punto_llegada',
        'motivo_traslado',
        'observaciones',
        'estado',
        'usuario_id',
        'recibido_por',
        'fecha_entrega',
        'total'
    ];

    protected $casts = [
        'fecha' => 'date',
        'fecha_entrega' => 'datetime',
        'total' => 'decimal:2'
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function venta()
    {
        return $this->belongsTo(Venta::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function detalles()
    {
        return $this->hasMany(DetalleGuiaEntregaVenta::class, 'guia_entrega_venta_id');
    }

    public static function generarNumero()
    {
        $anio = date('Y');
        $mes = date('m');

        $ultimo = self::whereYear('created_at', $anio)
            ->whereMonth('created_at', $mes)
            ->orderBy('id', 'desc')
            ->first();

        $numero = $ultimo ? intval(substr($ultimo->numero, -5)) + 1 : 1;

        return 'GEV-' . $anio . $mes . '-' . str_pad($numero, 5, '0', STR_PAD_LEFT);
    }

    public function calcularTotal()
    {
        $total = $this->detalles()->sum('subtotal');
        $this->update(['total' => $total]);
        return $total;
    }

    public function getEstadoBadgeAttribute()
    {
        return match ($this->estado) {
            'pendiente' => '<span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i>Pendiente</span>',
            'en_transito' => '<span class="badge bg-info text-white"><i class="fas fa-shipping-fast me-1"></i>En Tránsito</span>',
            'entregado' => '<span class="badge bg-success text-white"><i class="fas fa-check-circle me-1"></i>Entregado</span>',
            'anulado' => '<span class="badge bg-danger text-white"><i class="fas fa-times-circle me-1"></i>Anulado</span>',
            default => '<span class="badge bg-secondary">' . ucfirst($this->estado) . '</span>'
        };
    }
}

