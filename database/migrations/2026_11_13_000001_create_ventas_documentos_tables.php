<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Guías de Entrega de Venta
        if (!Schema::hasTable('guias_entrega_venta')) {
            Schema::create('guias_entrega_venta', function (Blueprint $table) {
                $table->id();
                $table->string('numero', 50)->unique();
                $table->date('fecha');
                $table->foreignId('venta_id')->nullable()->constrained('ventas')->nullOnDelete();
                $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
                $table->string('transportista')->nullable();
                $table->string('placa_vehiculo', 30)->nullable();
                $table->string('conductor')->nullable();
                $table->string('dni_conductor', 20)->nullable();
                $table->string('punto_partida')->nullable();
                $table->string('punto_llegada')->nullable();
                $table->string('motivo_traslado')->default('Venta');
                $table->text('observaciones')->nullable();
                $table->enum('estado', ['pendiente', 'en_transito', 'entregado', 'anulado'])->default('pendiente');
                $table->foreignId('usuario_id')->constrained('users');
                $table->string('recibido_por')->nullable();
                $table->timestamp('fecha_entrega')->nullable();
                $table->decimal('total', 12, 2)->default(0.00);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('detalle_guias_entrega_venta')) {
            Schema::create('detalle_guias_entrega_venta', function (Blueprint $table) {
                $table->id();
                $table->foreignId('guia_entrega_venta_id')->constrained('guias_entrega_venta')->cascadeOnDelete();
                $table->unsignedBigInteger('producto_id')->nullable();
                $table->string('tipo_producto', 50)->default('parte');
                $table->string('codigo_producto', 100)->nullable();
                $table->string('nombre_producto');
                $table->string('unidad_medida', 30)->default('UND');
                $table->decimal('cantidad', 10, 2);
                $table->decimal('precio_unitario', 12, 2)->default(0.00);
                $table->decimal('subtotal', 12, 2)->default(0.00);
                $table->text('observaciones_detalle')->nullable();
                $table->timestamps();
            });
        }

        // 2. Vales de Devolución de Venta
        if (!Schema::hasTable('vales_devolucion_venta')) {
            Schema::create('vales_devolucion_venta', function (Blueprint $table) {
                $table->id();
                $table->string('numero', 50)->unique();
                $table->date('fecha');
                $table->foreignId('venta_id')->nullable()->constrained('ventas')->nullOnDelete();
                $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
                $table->string('motivo', 255);
                $table->enum('tipo_reembolso', ['nota_credito', 'devolucion_dinero', 'cambio_producto'])->default('nota_credito');
                $table->text('observaciones')->nullable();
                $table->enum('estado', ['pendiente', 'aprobado', 'rechazado', 'procesado'])->default('pendiente');
                $table->foreignId('usuario_id')->constrained('users');
                $table->foreignId('aprobado_por')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('fecha_aprobacion')->nullable();
                $table->decimal('total', 12, 2)->default(0.00);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('detalle_vales_devolucion_venta')) {
            Schema::create('detalle_vales_devolucion_venta', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vale_devolucion_venta_id')->constrained('vales_devolucion_venta')->cascadeOnDelete();
                $table->unsignedBigInteger('producto_id')->nullable();
                $table->string('tipo_producto', 50)->default('parte');
                $table->string('codigo_producto', 100)->nullable();
                $table->string('nombre_producto');
                $table->decimal('cantidad', 10, 2);
                $table->decimal('precio_unitario', 12, 2)->default(0.00);
                $table->decimal('subtotal', 12, 2)->default(0.00);
                $table->enum('estado_producto', ['buen_estado', 'defectuoso', 'dañado'])->default('buen_estado');
                $table->string('motivo_detalle')->nullable();
                $table->text('observaciones_detalle')->nullable();
                $table->timestamps();
            });
        }

        // 3. Recepción de Ventas
        if (!Schema::hasTable('recepciones_venta')) {
            Schema::create('recepciones_venta', function (Blueprint $table) {
                $table->id();
                $table->string('codigo', 50)->unique();
                $table->date('fecha_recepcion');
                $table->foreignId('venta_id')->nullable()->constrained('ventas')->nullOnDelete();
                $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
                $table->enum('tipo_recepcion', ['entrega_conforme', 'retorno_garantia', 'recepcion_taller', 'devolucion'])->default('entrega_conforme');
                $table->enum('estado', ['recibido', 'en_revision', 'aprobado', 'observado', 'anulado'])->default('recibido');
                $table->text('observaciones')->nullable();
                $table->foreignId('recibido_por')->constrained('users');
                $table->boolean('conformidad_cliente')->default(true);
                $table->string('firma_o_documento')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('detalle_recepciones_venta')) {
            Schema::create('detalle_recepciones_venta', function (Blueprint $table) {
                $table->id();
                $table->foreignId('recepcion_venta_id')->constrained('recepciones_venta')->cascadeOnDelete();
                $table->unsignedBigInteger('producto_id')->nullable();
                $table->string('tipo_producto', 50)->default('parte');
                $table->string('codigo_producto', 100)->nullable();
                $table->string('nombre_producto');
                $table->decimal('cantidad_esperada', 10, 2)->default(0.00);
                $table->decimal('cantidad_recibida', 10, 2)->default(0.00);
                $table->enum('estado_conformidad', ['conforme', 'danado', 'faltante', 'sobrante'])->default('conforme');
                $table->text('observaciones_item')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalle_recepciones_venta');
        Schema::dropIfExists('recepciones_venta');
        Schema::dropIfExists('detalle_vales_devolucion_venta');
        Schema::dropIfExists('vales_devolucion_venta');
        Schema::dropIfExists('detalle_guias_entrega_venta');
        Schema::dropIfExists('guias_entrega_venta');
    }
};

