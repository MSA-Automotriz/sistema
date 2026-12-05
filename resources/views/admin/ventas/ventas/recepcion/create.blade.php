@extends('admin.layouts.app')

@section('title', 'Nueva Acta de Recepción')

@section('content')
<div class="dashboard-hero" style="padding: 2rem 2rem; border-radius: 0 0 1.5rem 1.5rem; margin-bottom: 2.5rem;">
    <div class="hero-glow-alt" style="top: -50px; right: 0; filter: blur(60px); opacity: 0.2;"></div>
    <div class="container-fluid position-relative z-1">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center">
            <div class="mb-3 mb-lg-0">
                <div class="d-inline-flex align-items-center px-3 py-1 bg-white bg-opacity-10 rounded-pill fs-6 mb-3 border border-white border-opacity-25 backdrop-blur">
                    <a href="{{ route('admin.ventas.ventas.recepcion.index') }}" class="text-white text-decoration-none">
                        <i class="fas fa-arrow-left me-1"></i> Recepciones
                    </a>
                </div>
                <h2 class="fw-bold mb-1 tracking-tight text-white display-6 text-shadow-sm">
                    Nueva Acta de Recepción
                </h2>
                <p class="text-white-50 mb-0">Recepción de mercancía, conformidad de entrega o ingreso para garantía / taller</p>
            </div>
            <div>
                <a href="{{ route('admin.ventas.ventas.recepcion.index') }}" class="btn btn-outline-light rounded-pill px-4">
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

    <form action="{{ route('admin.ventas.ventas.recepcion.store') }}" method="POST" id="formRecepcion">
        @csrf

        <!-- Datos Principales -->
        <div class="card dashboard-card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <h5 class="fw-bold text-dark mb-0">
                    <i class="fas fa-info-circle text-primary me-2"></i> Información de la Recepción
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
                        <label class="form-label fw-semibold small text-secondary">Venta de Referencia</label>
                        <select name="venta_id" id="venta_id" class="form-select">
                            <option value="">-- Recepción independiente --</option>
                            @foreach($ventas as $v)
                                <option value="{{ $v->id }}" {{ old('venta_id', $ventaSeleccionada->id ?? '') == $v->id ? 'selected' : '' }}>
                                    {{ $v->codigo }} - {{ $v->cliente->nombre_completo ?? 'Cliente' }} (S/ {{ number_format($v->total, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-2">
                        <label class="form-label fw-semibold small text-secondary">Fecha Recepción <span class="text-danger">*</span></label>
                        <input type="date" name="fecha_recepcion" class="form-control" value="{{ old('fecha_recepcion', date('Y-m-d')) }}" required>
                    </div>

                    <div class="col-6 col-md-3">
                        <label class="form-label fw-semibold small text-secondary">Tipo de Recepción <span class="text-danger">*</span></label>
                        <select name="tipo_recepcion" class="form-select" required>
                            <option value="entrega_conforme" {{ old('tipo_recepcion') == 'entrega_conforme' ? 'selected' : '' }}>Entrega Conforme de Bienes</option>
                            <option value="retorno_garantia" {{ old('tipo_recepcion') == 'retorno_garantia' ? 'selected' : '' }}>Retorno por Garantía</option>
                            <option value="recepcion_taller" {{ old('tipo_recepcion') == 'recepcion_taller' ? 'selected' : '' }}>Recepción en Taller / Servicio</option>
                            <option value="devolucion" {{ old('tipo_recepcion') == 'devolucion' ? 'selected' : '' }}>Devolución de Producto</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small text-secondary">N° Documento o Guía de Entrega de Respaldo</label>
                        <input type="text" name="firma_o_documento" class="form-control" placeholder="Ej: GEV-2026-0001, Factura o N° de Vale" value="{{ old('firma_o_documento') }}">
                    </div>

                    <div class="col-12 col-md-6 d-flex align-items-center pt-3">
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="conformidad_cliente" name="conformidad_cliente" value="1" {{ old('conformidad_cliente', true) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold text-dark" for="conformidad_cliente">
                                Recepción Conforme (El cliente o almacén acepta a total satisfacción)
                            </label>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small text-secondary">Observaciones Generales</label>
                        <textarea name="observaciones" class="form-control" rows="2" placeholder="Detalles de la inspección física o notas de recepción...">{{ old('observaciones') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Items Recepcionados -->
        <div class="card dashboard-card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold text-dark mb-0">
                    <i class="fas fa-boxes text-info me-2"></i> Bienes e Items Recepcionados
                </h5>
                <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3" onclick="agregarFila()">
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
                                <th style="width: 12%;">Cant. Esperada</th>
                                <th style="width: 12%;">Cant. Recibida <span class="text-danger">*</span></th>
                                <th style="width: 20%;">Conformidad</th>
                                <th style="width: 6%;" class="text-center"><i class="fas fa-trash text-muted"></i></th>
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
                                        <input type="number" step="0.01" min="0" name="productos[{{ $idx }}][cantidad_esperada]" class="form-control form-control-sm" value="{{ $det->cantidad }}">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="productos[{{ $idx }}][cantidad_recibida]" class="form-control form-control-sm" value="{{ $det->cantidad }}" required>
                                    </td>
                                    <td>
                                        <select name="productos[{{ $idx }}][estado_conformidad]" class="form-select form-select-sm">
                                            <option value="conforme">Conforme (100% OK)</option>
                                            <option value="danado">Dañado / Golpeado</option>
                                            <option value="faltante">Faltante</option>
                                            <option value="sobrante">Sobrante</option>
                                        </select>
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
                                        <input type="text" name="productos[0][nombre]" class="form-control form-control-sm" placeholder="Descripción del producto o pieza" required>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="productos[0][cantidad_esperada]" class="form-control form-control-sm" value="1">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="productos[0][cantidad_recibida]" class="form-control form-control-sm" value="1" required>
                                    </td>
                                    <td>
                                        <select name="productos[0][estado_conformidad]" class="form-select form-select-sm">
                                            <option value="conforme">Conforme (100% OK)</option>
                                            <option value="danado">Dañado / Golpeado</option>
                                            <option value="faltante">Faltante</option>
                                            <option value="sobrante">Sobrante</option>
                                        </select>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="eliminarFila(this)"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-3 mb-5">
            <a href="{{ route('admin.ventas.ventas.recepcion.index') }}" class="btn btn-light rounded-pill px-4">
                Cancelar
            </a>
            <button type="submit" class="btn btn-primary rounded-pill px-5 fw-bold shadow-sm">
                <i class="fas fa-save me-2"></i> Emitir Acta de Recepción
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
            <input type="text" name="productos[${contadorFilas}][nombre]" class="form-control form-control-sm" placeholder="Descripción del producto" required>
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="productos[${contadorFilas}][cantidad_esperada]" class="form-control form-control-sm" value="1">
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="productos[${contadorFilas}][cantidad_recibida]" class="form-control form-control-sm" value="1" required>
        </td>
        <td>
            <select name="productos[${contadorFilas}][estado_conformidad]" class="form-select form-select-sm">
                <option value="conforme">Conforme (100% OK)</option>
                <option value="danado">Dañado / Golpeado</option>
                <option value="faltante">Faltante</option>
                <option value="sobrante">Sobrante</option>
            </select>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="eliminarFila(this)"><i class="fas fa-trash"></i></button>
        </td>
    `;
    tbody.appendChild(tr);
    contadorFilas++;
}

function eliminarFila(btn) {
    const tbody = document.getElementById('filasProductos');
    if (tbody.querySelectorAll('tr').length <= 1) {
        alert('Debe conservar al menos un item para la recepción.');
        return;
    }
    btn.closest('tr').remove();
}
</script>
@endpush
@endsection

