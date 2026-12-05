<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecepcionVenta extends Model
{
    use HasFactory;

    protected $table = 'recepciones_venta';

    protected $fillable = [
        'codigo',
        'fecha_recepcion',
        'venta_id',
        'cliente_id',
        'tipo_recepcion',
        'estado',
        'observaciones',
        'recibido_por',
        'conformidad_cliente',
        'firma_o_documento'
    ];

    protected $casts = [
        'fecha_recepcion' => 'date',
        'conformidad_cliente' => 'boolean'
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function venta()
    {
        return $this->belongsTo(Venta::class);
    }

    public function recibidoPor()
    {
        return $this->belongsTo(User::class, 'recibido_por');
    }

    public function detalles()
    {
        return $this->hasMany(DetalleRecepcionVenta::class, 'recepcion_venta_id');
    }

    public static function generarCodigo()
    {
        $anio = date('Y');
        $mes = date('m');

        $ultimo = self::whereYear('created_at', $anio)
            ->whereMonth('created_at', $mes)
            ->orderBy('id', 'desc')
            ->first();

        $numero = $ultimo ? intval(substr($ultimo->codigo, -5)) + 1 : 1;

        return 'RCV-' . $anio . $mes . '-' . str_pad($numero, 5, '0', STR_PAD_LEFT);
    }

    public function getTipoTextoAttribute()
    {
        return match ($this->tipo_recepcion) {
            'entrega_conforme' => 'Entrega Conforme',
            'retorno_garantia' => 'Retorno por Garantía',
            'recepcion_taller' => 'Recepción en Taller',
            'devolucion' => 'Devolución de Producto',
            default => ucfirst($this->tipo_recepcion)
        };
    }

    public function getEstadoBadgeAttribute()
    {
        return match ($this->estado) {
            'recibido' => '<span class="badge bg-info text-white"><i class="fas fa-inbox me-1"></i>Recibido</span>',
            'en_revision' => '<span class="badge bg-warning text-dark"><i class="fas fa-search me-1"></i>En Revisión</span>',
            'aprobado' => '<span class="badge bg-success text-white"><i class="fas fa-check-circle me-1"></i>Aprobado</span>',
            'observado' => '<span class="badge bg-danger text-white"><i class="fas fa-exclamation-triangle me-1"></i>Observado</span>',
            'anulado' => '<span class="badge bg-secondary text-white"><i class="fas fa-ban me-1"></i>Anulado</span>',
            default => '<span class="badge bg-secondary">' . ucfirst($this->estado) . '</span>'
        };
    }
}

