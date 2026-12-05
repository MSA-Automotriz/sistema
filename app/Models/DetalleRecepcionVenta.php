<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetalleRecepcionVenta extends Model
{
    use HasFactory;

    protected $table = 'detalle_recepciones_venta';

    protected $fillable = [
        'recepcion_venta_id',
        'producto_id',
        'tipo_producto',
        'codigo_producto',
        'nombre_producto',
        'cantidad_esperada',
        'cantidad_recibida',
        'estado_conformidad',
        'observaciones_item'
    ];

    protected $casts = [
        'cantidad_esperada' => 'decimal:2',
        'cantidad_recibida' => 'decimal:2'
    ];

    public function recepcionVenta()
    {
        return $this->belongsTo(RecepcionVenta::class, 'recepcion_venta_id');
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

