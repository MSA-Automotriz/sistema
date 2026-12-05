<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ValeDevolucionVenta extends Model
{
    use HasFactory;

    protected $table = 'vales_devolucion_venta';

    protected $fillable = [
        'numero',
        'fecha',
        'venta_id',
        'cliente_id',
        'motivo',
        'tipo_reembolso',
        'observaciones',
        'estado',
        'usuario_id',
        'aprobado_por',
        'fecha_aprobacion',
        'total'
    ];

    protected $casts = [
        'fecha' => 'date',
        'fecha_aprobacion' => 'datetime',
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

    public function aprobadoPor()
    {
        return $this->belongsTo(User::class, 'aprobado_por');
    }

    public function detalles()
    {
        return $this->hasMany(DetalleValeDevolucionVenta::class, 'vale_devolucion_venta_id');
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

        return 'VDV-' . $anio . $mes . '-' . str_pad($numero, 5, '0', STR_PAD_LEFT);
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
            'aprobado' => '<span class="badge bg-success text-white"><i class="fas fa-check-circle me-1"></i>Aprobado</span>',
            'rechazado' => '<span class="badge bg-danger text-white"><i class="fas fa-times-circle me-1"></i>Rechazado</span>',
            'procesado' => '<span class="badge bg-primary text-white"><i class="fas fa-cogs me-1"></i>Procesado</span>',
            default => '<span class="badge bg-secondary">' . ucfirst($this->estado) . '</span>'
        };
    }
}

