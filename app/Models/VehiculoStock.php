<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VehiculoStock extends Model
{
    use HasFactory;

    protected $table = 'vehiculos_stock';

    protected $fillable = [
        'marca_clave',
        'tipo_plantilla',
        'hoja_mes',
        'anio_hoja',
        'mes_hoja',
        'marca_texto',
        'modelo',
        'color',
        'anio',
        'anio_fabricacion',
        'vin',
        'nro_motor',
        'ubicacion',
        'status_unidad',
        'fecha_compra',
        'pvc',
        'pvc_sin_igv',
        'nro_factura_compra',
        'condicion_venta',
        'institucion_financiera',
        'asesor',
        'nombre_cliente',
        'precio_cliente',
        'status_facturacion',
        'pvp',
        'fecha_venta',
        'nro_factura_venta',
        'pagos',
        'fecha_separacion',
        'dua',
        'fecha_entrega_duas',
        'reporte_venta_gdv',
        'reporte_entrega_gdv',
        'fecha_entrega_gdv',
        'status_marca',
        'status_msa',
        'reportado_odim',
        'numero_placa',
        'km_recorridos',
        'kit_herramientas',
        'libros',
        'segunda_llave',
        'cargadores_electricos',
        'lote',
        'isc',
        'baterias',
        'manuales',
        'celular_cliente',
        'correo_cliente',
        'direccion_cliente',
        'dni_cliente',
        'fecha_entrega',
        'notas',
        'usuario_id',
    ];

    protected $casts = [
        'fecha_compra' => 'date',
        'fecha_venta' => 'date',
        'fecha_separacion' => 'date',
        'fecha_entrega_duas' => 'date',
        'fecha_entrega_gdv' => 'date',
        'fecha_entrega' => 'date',
        'anio_hoja' => 'integer',
        'pvc' => 'decimal:2',
        'pvc_sin_igv' => 'decimal:2',
        'pvp' => 'decimal:2',
        'km_recorridos' => 'decimal:2',
        'isc' => 'decimal:2',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public static function marcasDisponibles(): array
    {
        return [
            'CHEVROLET' => [
                'nombre' => 'Chevrolet',
                'tipos' => ['inventario', 'separaciones', 'seminuevos', 'test_drive'],
            ],
            'BAIC' => [
                'nombre' => 'BAIC',
                'tipos' => ['inventario', 'separaciones'],
            ],
            'DONGFENG' => [
                'nombre' => 'Dongfeng',
                'tipos' => ['inventario', 'separaciones'],
            ],
            'INCAPOWER' => [
                'nombre' => 'Incapower',
                'tipos' => ['inventario', 'separaciones'],
            ],
            'ISUZU' => [
                'nombre' => 'Isuzu',
                'tipos' => ['inventario', 'separaciones', 'camiones_msa'],
            ],
            'OMODA_JAECOO' => [
                'nombre' => 'Omoda & Jaecoo',
                'tipos' => ['inventario', 'separaciones'],
            ],
            'MOTOS_MSA' => [
                'nombre' => 'Motos MSA (Honda)',
                'tipos' => ['inventario'],
            ],
        ];
    }

    public static function tiposDisponibles(): array
    {
        return [
            'inventario' => 'Inventario Mensual',
            'separaciones' => 'Separaciones / Reservas',
            'seminuevos' => 'Seminuevos',
            'test_drive' => 'Test Drive',
            'camiones_msa' => 'Camiones MSA',
        ];
    }

    public static function mesesOrden(): array
    {
        return [
            'ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO',
            'JULIO', 'AGOSTO', 'SEPTIEMBRE', 'OCTUBRE', 'NOVIEMBRE', 'DICIEMBRE',
        ];
    }

    public static function extraerMesDeHoja(?string $hoja): ?string
    {
        if (!$hoja) {
            return null;
        }
        $upper = mb_strtoupper(trim($hoja), 'UTF-8');
        $upper = str_replace(['Á', 'É', 'Í', 'Ó', 'Ú'], ['A', 'E', 'I', 'O', 'U'], $upper);

        if (str_contains($upper, 'SETIEMBRE') || str_contains($upper, 'SEPTIEMBRE')) {
            return 'SEPTIEMBRE';
        }

        foreach (self::mesesOrden() as $mes) {
            if (str_contains($upper, $mes)) {
                return $mes;
            }
        }

        return null;
    }

    public static function extraerAnioDeHoja(?string $hoja, ?int $fallbackAnio = null): ?int
    {
        if ($hoja && preg_match('/\b(20\d{2})\b/', $hoja, $m)) {
            return (int) $m[1];
        }
        return $fallbackAnio;
    }
}
