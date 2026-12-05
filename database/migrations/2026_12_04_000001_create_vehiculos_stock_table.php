<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vehiculos_stock')) {
            Schema::create('vehiculos_stock', function (Blueprint $table) {
                $table->id();
                $table->string('marca_clave', 50)->index();
                $table->string('tipo_plantilla', 30)->default('inventario')->index();
                $table->string('hoja_mes', 60)->nullable();
                $table->string('marca_texto', 100)->nullable();
                $table->string('modelo', 150)->nullable();
                $table->string('color', 80)->nullable();
                $table->string('anio', 20)->nullable();
                $table->string('anio_fabricacion', 20)->nullable();
                $table->string('vin', 100)->nullable()->index();
                $table->string('nro_motor', 100)->nullable();
                $table->string('ubicacion', 120)->nullable();
                $table->string('status_unidad', 80)->nullable()->index();

                // Compra
                $table->date('fecha_compra')->nullable();
                $table->decimal('pvc', 12, 2)->nullable();
                $table->decimal('pvc_sin_igv', 12, 2)->nullable();
                $table->string('nro_factura_compra', 80)->nullable();

                // Venta / Separación / Financiamiento
                $table->string('condicion_venta', 60)->nullable();
                $table->string('institucion_financiera', 100)->nullable();
                $table->string('asesor', 120)->nullable();
                $table->string('nombre_cliente', 200)->nullable();
                $table->string('status_facturacion', 80)->nullable();
                $table->decimal('pvp', 12, 2)->nullable();
                $table->date('fecha_venta')->nullable();
                $table->string('nro_factura_venta', 80)->nullable();
                $table->string('pagos', 150)->nullable();
                $table->date('fecha_separacion')->nullable();

                // Aduana / GDV / Omoda
                $table->string('dua', 100)->nullable();
                $table->date('fecha_entrega_duas')->nullable();
                $table->string('reporte_venta_gdv', 100)->nullable();
                $table->string('reporte_entrega_gdv', 100)->nullable();
                $table->string('status_marca', 80)->nullable();
                $table->string('status_msa', 80)->nullable();
                $table->string('reportado_odim', 80)->nullable();

                // Seminuevos / Test Drive / Motos
                $table->string('numero_placa', 30)->nullable();
                $table->decimal('km_recorridos', 12, 2)->nullable();
                $table->string('kit_herramientas', 60)->nullable();
                $table->string('libros', 60)->nullable();
                $table->string('segunda_llave', 60)->nullable();
                $table->string('cargadores_electricos', 60)->nullable();
                $table->string('lote', 60)->nullable();
                $table->decimal('isc', 12, 2)->nullable();
                $table->string('baterias', 60)->nullable();
                $table->string('manuales', 60)->nullable();
                $table->string('celular_cliente', 40)->nullable();
                $table->string('correo_cliente', 120)->nullable();
                $table->string('direccion_cliente', 200)->nullable();
                $table->string('dni_cliente', 30)->nullable();
                $table->date('fecha_entrega')->nullable();

                $table->text('notas')->nullable();
                $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vehiculos_stock');
    }
};
