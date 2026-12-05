@extends('admin.layouts.app')

@section('title', 'Nueva Guía de Entrega de Venta')

@section('content')
<div class="dashboard-hero" style="padding: 2rem 2rem; border-radius: 0 0 1.5rem 1.5rem; margin-bottom: 2.5rem;">
    <div class="hero-glow-alt" style="top: -50px; right: 0; filter: blur(60px); opacity: 0.2;"></div>
    <div class="container-fluid position-relative z-1">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center">
            <div class="mb-3 mb-lg-0">
                <div class="d-inline-flex align-items-center px-3 py-1 bg-white bg-opacity-10 rounded-pill fs-6 mb-3 border border-white border-opacity-25 backdrop-blur">
                    <a href="{{ route('admin.ventas.ventas.guias-entrega.index') }}" class="text-white text-decoration-none">
                        <i class="fas fa-arrow-left me-1"></i> Guías de Entrega
                    </a>
                </div>
                <h2 class="fw-bold mb-1 tracking-tight text-white display-6 text-shadow-sm">
                    Nueva Guía de Entrega
                </h2>
                <p class="text-white-50 mb-0">Emisión de guía de remisión / despacho de productos para clientes</p>
            </div>
            <div>
                <a href="{{ route('admin.ventas.ventas.guias-entrega.index') }}" class="btn btn-outline-light rounded-pill px-4">
                    <i class="fas fa-times me-1"></i> Cancelar
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid px-3 px-lg-4 position-relative" style="top: -3.5rem; z-index: 10;">
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4">
            <h6 class="fw-bold mb-2"><i class="fas fa-exclamation-triangle me-2"></i>Por favor verifique los siguientes errores:</h6>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.ventas.ventas.guias-entrega.store') }}" method="POST" id="formGuia">
        @csrf

        <!-- Datos Principales -->
        <div class="card dashboard-card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <h5 class="fw-bold text-dark mb-0">
                    <i class="fas fa-info-circle text-primary me-2"></i> Información del Documento y Cliente
                </h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold small text-secondary">Cliente <span class="text-danger">*</span></label>
                        <select name="cliente_id" id="cliente_id" class="form-select" required>
                            <option value="">-- Seleccione un cliente --</option>
                            @foreach($clientes as $cli)
                                <option value="{{ $cli->id }}" {{ old('cliente_id', $ventaSeleccionada->cliente_id ?? '') == $cli->id ? 'selected' : '' }}>
                                    {{ $cli->nombre_completo }} ({{ $cli->documento_identidad }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-3">
                        <label class="form-label fw-semibold small text-secondary">Venta de Referencia (Opcional)</label>
                        <select name="venta_id" id="venta_id" class="form-select">
                            <option value="">-- Venta directa sin orden --</option>
                            @foreach($ventas as $v)
                                <option value="{{ $v->id }}" {{ old('venta_id', $ventaSeleccionada->id ?? '') == $v->id ? 'selected' : '' }}>
                                    {{ $v->codigo }} - {{ $v->cliente->nombre_completo ?? 'Cliente' }} (S/ {{ number_format($v->total, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-2">
                        <label class="form-label fw-semibold small text-secondary">Fecha Despacho <span class="text-danger">*</span></label>
                        <input type="date" name="fecha" class="form-control" value="{{ old('fecha', date('Y-m-d')) }}" required>
                    </div>

                    <div class="col-6 col-md-3">
                        <label class="form-label fw-semibold small text-secondary">Motivo de Traslado <span class="text-danger">*</span></label>
                        <select name="motivo_traslado" class="form-select" required>
                            <option value="Venta" {{ old('motivo_traslado') == 'Venta' ? 'selected' : '' }}>Venta</option>
                            <option value="Venta con entrega a domicilio" {{ old('motivo_traslado') == 'Venta con entrega a domicilio' ? 'selected' : '' }}>Venta con entrega a domicilio</option>
                            <option value="Traslado entre locales" {{ old('motivo_traslado') == 'Traslado entre locales' ? 'selected' : '' }}>Traslado entre locales</option>
                            <option value="Consignación" {{ old('motivo_traslado') == 'Consignación' ? 'selected' : '' }}>Consignación</option>
                            <option value="Devolución" {{ old('motivo_traslado') == 'Devolución' ? 'selected' : '' }}>Devolución</option>
                            <option value="Otros" {{ old('motivo_traslado') == 'Otros' ? 'selected' : '' }}>Otros</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Puntos de Traslado y Transporte -->
        <div class="card dashboard-card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <h5 class="fw-bold text-dark mb-0">
                    <i class="fas fa-shipping-fast text-info me-2"></i> Puntos de Traslado y Datos del Transportista
                </h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Punto de Partida (Almacén de Salida)</label>
                        <input type="text" name="punto_partida" class="form-control" placeholder="Ej: Av. Principal 123 - Almacén Central" value="{{ old('punto_partida', 'Almacén Principal Central') }}">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Punto de Llegada (Destino del Cliente)</label>
                        <input type="text" name="punto_llegada" class="form-control" placeholder="Ej: Dirección o sucursal del cliente" value="{{ old('punto_llegada') }}">
                    </div>

                    <div class="col-12 col-md-3">
                        <label class="form-label fw-semibold small text-secondary">Empresa de Transporte</label>
                        <input type="text" name="transportista" class="form-control" placeholder="Razón social o Propio" value="{{ old('transportista', 'Transporte Propio') }}">
                    </div>

                    <div class="col-12 col-md-3">
                        <label class="form-label fw-semibold small text-secondary">Placa del Vehículo</label>
                        <input type="text" name="placa_vehiculo" class="form-control" placeholder="Ej: ABC-123" value="{{ old('placa_vehiculo') }}">
                    </div>

                    <div class="col-12 col-md-3">
                        <label class="form-label fw-semibold small text-secondary">Nombre del Conductor</label>
                        <input type="text" name="conductor" class="form-control" placeholder="Nombres y apellidos" value="{{ old('conductor') }}">
                    </div>

                    <div class="col-12 col-md-3">
                        <label class="form-label fw-semibold small text-secondary">DNI Conductor</label>
                        <input type="text" name="dni_conductor" class="form-control" placeholder="DNI del chofer" value="{{ old('dni_conductor') }}">
                    </div>
                </div>
            </div>
        </div>

        <!-- Items a Despachar -->
        <div class="card dashboard-card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold text-dark mb-0">
                    <i class="fas fa-boxes text-success me-2"></i> Bienes / Productos a Entregar
                </h5>
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="agregarFila()">
                    <i class="fas fa-plus me-1"></i> Agregar Item
                </button>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle" id="tablaProductos">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 15%;">Código</th>
                                <th style="width: 35%;">Descripción del Producto <span class="text-danger">*</span></th>
                                <th style="width: 10%;">Unidad</th>
                                <th style="width: 12%;">Cantidad <span class="text-danger">*</span></th>
                                <th style="width: 13%;">P. Unit (S/)</th>
                                <th style="width: 10%;">Subtotal</th>
                                <th style="width: 5%;" class="text-center"><i class="fas fa-trash text-muted"></i></th>
                            </tr>
                        </thead>
                        <tbody id="filasProductos">
                            @if(isset($ventaSeleccionada) && $ventaSeleccionada->detalles->count() > 0)
                                @foreach($ventaSeleccionada->detalles as $idx => $det)
                                <tr>
                                    <td>
                                        <input type="text" name="productos[{{ $idx }}][codigo]" class="form-control form-control-sm" value="{{ $det->parte->codigo ?? ($det->vehiculo->nro_placa ?? 'S/C') }}">
                                        <input type="hidden" name="productos[{{ $idx }}][id]" value="{{ $det->parte_id ?? ($det->vehiculo_id ?? '') }}">
                                        <input type="hidden" name="productos[{{ $idx }}][tipo]" value="{{ $det->parte_id ? 'parte' : ($det->vehiculo_id ? 'vehiculo' : 'servicio') }}">
                                    </td>
                                    <td>
                                        <input type="text" name="productos[{{ $idx }}][nombre]" class="form-control form-control-sm" value="{{ $det->descripcion ?? ($det->parte->nombre ?? 'Producto') }}" required>
                                    </td>
                                    <td>
                                        <input type="text" name="productos[{{ $idx }}][unidad]" class="form-control form-control-sm" value="UND">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0.01" name="productos[{{ $idx }}][cantidad]" class="form-control form-control-sm input-cantidad" value="{{ $det->cantidad }}" oninput="calcularFila(this)" required>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="productos[{{ $idx }}][precio]" class="form-control form-control-sm input-precio" value="{{ $det->precio_unitario }}" oninput="calcularFila(this)">
                                    </td>
                                    <td class="text-end fw-bold celda-subtotal">
                                        S/ {{ number_format($det->cantidad * $det->precio_unitario, 2) }}
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="eliminarFila(this)"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td>
                                        <input type="text" name="productos[0][codigo]" class="form-control form-control-sm" placeholder="Código">
                                        <input type="hidden" name="productos[0][id]" value="">
                                        <input type="hidden" name="productos[0][tipo]" value="parte">
                                    </td>
                                    <td>
                                        <input type="text" name="productos[0][nombre]" class="form-control form-control-sm" placeholder="Nombre o detalle del producto" required>
                                    </td>
                                    <td>
                                        <input type="text" name="productos[0][unidad]" class="form-control form-control-sm" value="UND">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0.01" name="productos[0][cantidad]" class="form-control form-control-sm input-cantidad" value="1" oninput="calcularFila(this)" required>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="productos[0][precio]" class="form-control form-control-sm input-precio" value="0.00" oninput="calcularFila(this)">
                                    </td>
                                    <td class="text-end fw-bold celda-subtotal">
                                        S/ 0.00
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="eliminarFila(this)"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                        <tfoot>
                            <tr class="table-light">
                                <td colspan="5" class="text-end fw-bold">TOTAL ESTIMADO VALORIZADO:</td>
                                <td class="text-end fw-bold text-primary" id="totalGuia">S/ 0.00</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="mt-3">
                    <label class="form-label fw-semibold small text-secondary">Observaciones Adicionales</label>
                    <textarea name="observaciones" class="form-control" rows="2" placeholder="Instrucciones especiales de entrega, precintos de seguridad, condiciones de entrega...">{{ old('observaciones') }}</textarea>
                </div>
            </div>
        </div>

        <!-- Botones de Acción -->
        <div class="d-flex justify-content-end gap-3 mb-5">
            <a href="{{ route('admin.ventas.ventas.guias-entrega.index') }}" class="btn btn-light rounded-pill px-4">
                Cancelar
            </a>
            <button type="submit" class="btn btn-primary rounded-pill px-5 fw-bold shadow-sm">
                <i class="fas fa-save me-2"></i> Guardar y Emitir Guía
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
let contadorFilas = {{ isset($ventaSeleccionada) ? $ventaSeleccionada->detalles->count() : 1 }};

function agregarFila() {
    const tbody = document.getElementById('filasProductos');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td>
            <input type="text" name="productos[${contadorFilas}][codigo]" class="form-control form-control-sm" placeholder="Código">
            <input type="hidden" name="productos[${contadorFilas}][id]" value="">
            <input type="hidden" name="productos[${contadorFilas}][tipo]" value="parte">
        </td>
        <td>
            <input type="text" name="productos[${contadorFilas}][nombre]" class="form-control form-control-sm" placeholder="Nombre o detalle del producto" required>
        </td>
        <td>
            <input type="text" name="productos[${contadorFilas}][unidad]" class="form-control form-control-sm" value="UND">
        </td>
        <td>
            <input type="number" step="0.01" min="0.01" name="productos[${contadorFilas}][cantidad]" class="form-control form-control-sm input-cantidad" value="1" oninput="calcularFila(this)" required>
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="productos[${contadorFilas}][precio]" class="form-control form-control-sm input-precio" value="0.00" oninput="calcularFila(this)">
        </td>
        <td class="text-end fw-bold celda-subtotal">
            S/ 0.00
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="eliminarFila(this)"><i class="fas fa-trash"></i></button>
        </td>
    `;
    tbody.appendChild(tr);
    contadorFilas++;
    calcularTotal();
}

function eliminarFila(btn) {
    const tbody = document.getElementById('filasProductos');
    if (tbody.querySelectorAll('tr').length <= 1) {
        alert('La guía debe contener al menos un producto.');
        return;
    }
    btn.closest('tr').remove();
    calcularTotal();
}

function calcularFila(elem) {
    const tr = elem.closest('tr');
    const cant = parseFloat(tr.querySelector('.input-cantidad').value) || 0;
    const precio = parseFloat(tr.querySelector('.input-precio').value) || 0;
    const subtotal = cant * precio;
    tr.querySelector('.celda-subtotal').textContent = 'S/ ' + subtotal.toFixed(2);
    calcularTotal();
}

function calcularTotal() {
    let total = 0;
    document.querySelectorAll('#filasProductos tr').forEach(tr => {
        const cant = parseFloat(tr.querySelector('.input-cantidad')?.value) || 0;
        const precio = parseFloat(tr.querySelector('.input-precio')?.value) || 0;
        total += (cant * precio);
    });
    document.getElementById('totalGuia').textContent = 'S/ ' + total.toFixed(2);
}

// Calcular inicial
document.addEventListener('DOMContentLoaded', () => {
    calcularTotal();
});
</script>
@endpush
@endsection

