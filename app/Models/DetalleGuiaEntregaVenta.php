<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetalleGuiaEntregaVenta extends Model
{
    use HasFactory;

    protected $table = 'detalle_guias_entrega_venta';

    protected $fillable = [
        'guia_entrega_venta_id',
        'producto_id',
        'tipo_producto',
        'codigo_producto',
        'nombre_producto',
        'unidad_medida',
        'cantidad',
        'precio_unitario',
        'subtotal',
        'observaciones_detalle'
    ];

    protected $casts = [
        'cantidad' => 'decimal:2',
        'precio_unitario' => 'decimal:2',
        'subtotal' => 'decimal:2'
    ];

    public function guiaEntrega()
    {
        return $this->belongsTo(GuiaEntregaVenta::class, 'guia_entrega_venta_id');
    }

    public function parte()
    {
        return $this->belongsTo(Parte::class, 'producto_id');
    }

    public function vehiculo()
    {
        return $this->belongsTo(Vehiculo::class, 'producto_id');
    }
}

