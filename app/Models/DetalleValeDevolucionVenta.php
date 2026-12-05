<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetalleValeDevolucionVenta extends Model
{
    use HasFactory;

    protected $table = 'detalle_vales_devolucion_venta';

    protected $fillable = [
        'vale_devolucion_venta_id',
        'producto_id',
        'tipo_producto',
        'codigo_producto',
        'nombre_producto',
        'cantidad',
        'precio_unitario',
        'subtotal',
        'estado_producto',
        'motivo_detalle',
        'observaciones_detalle'
    ];

    protected $casts = [
        'cantidad' => 'decimal:2',
        'precio_unitario' => 'decimal:2',
        'subtotal' => 'decimal:2'
    ];

    public function valeDevolucion()
    {
        return $this->belongsTo(ValeDevolucionVenta::class, 'vale_devolucion_venta_id');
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

