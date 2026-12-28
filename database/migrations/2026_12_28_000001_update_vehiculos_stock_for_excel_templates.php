<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vehiculos_stock')) {
            return;
        }

        Schema::table('vehiculos_stock', function (Blueprint $table) {
            if (!Schema::hasColumn('vehiculos_stock', 'anio_hoja')) {
                $table->unsignedSmallInteger('anio_hoja')->nullable()->after('hoja_mes')->index();
            }
            if (!Schema::hasColumn('vehiculos_stock', 'mes_hoja')) {
                $table->string('mes_hoja', 20)->nullable()->after('anio_hoja')->index();
            }
            if (!Schema::hasColumn('vehiculos_stock', 'precio_cliente')) {
                $table->string('precio_cliente', 100)->nullable()->after('nombre_cliente');
            }
            if (!Schema::hasColumn('vehiculos_stock', 'fecha_entrega_gdv')) {
                $table->date('fecha_entrega_gdv')->nullable()->after('reporte_entrega_gdv');
            }

            // Ampliar longitudes para evitar truncamientos con datos reales de los Excel
            $table->string('hoja_mes', 100)->nullable()->change();
            $table->string('marca_texto', 150)->nullable()->change();
            $table->string('modelo', 200)->nullable()->change();
            $table->string('color', 120)->nullable()->change();
            $table->string('anio', 30)->nullable()->change();
            $table->string('anio_fabricacion', 30)->nullable()->change();
            $table->string('vin', 150)->nullable()->change();
            $table->string('nro_motor', 150)->nullable()->change();
            $table->string('ubicacion', 180)->nullable()->change();
            $table->string('status_unidad', 150)->nullable()->change();
            $table->string('nro_factura_compra', 120)->nullable()->change();
            $table->string('condicion_venta', 120)->nullable()->change();
            $table->string('institucion_financiera', 150)->nullable()->change();
            $table->string('asesor', 200)->nullable()->change();
            $table->string('nombre_cliente', 255)->nullable()->change();
            $table->string('status_facturacion', 120)->nullable()->change();
            $table->string('nro_factura_venta', 120)->nullable()->change();
            $table->string('pagos', 255)->nullable()->change();
            $table->string('dua', 180)->nullable()->change();
            $table->string('reporte_venta_gdv', 150)->nullable()->change();
            $table->string('reporte_entrega_gdv', 150)->nullable()->change();
            $table->string('status_marca', 120)->nullable()->change();
            $table->string('status_msa', 120)->nullable()->change();
            $table->string('reportado_odim', 120)->nullable()->change();
            $table->string('numero_placa', 60)->nullable()->change();
            $table->string('kit_herramientas', 150)->nullable()->change();
            $table->string('libros', 150)->nullable()->change();
            $table->string('segunda_llave', 150)->nullable()->change();
            $table->string('cargadores_electricos', 150)->nullable()->change();
            $table->string('lote', 100)->nullable()->change();
            $table->string('baterias', 120)->nullable()->change();
            $table->string('manuales', 120)->nullable()->change();
            $table->string('celular_cliente', 80)->nullable()->change();
            $table->string('correo_cliente', 180)->nullable()->change();
            $table->string('direccion_cliente', 255)->nullable()->change();
            $table->string('dni_cliente', 60)->nullable()->change();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('vehiculos_stock')) {
            return;
        }

        Schema::table('vehiculos_stock', function (Blueprint $table) {
            foreach (['fecha_entrega_gdv', 'precio_cliente', 'mes_hoja', 'anio_hoja'] as $col) {
                if (Schema::hasColumn('vehiculos_stock', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
