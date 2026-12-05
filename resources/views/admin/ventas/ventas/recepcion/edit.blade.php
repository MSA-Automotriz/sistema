@extends('admin.layouts.app')

@section('title', 'Editar Acta de Recepción ' . $recepcion->codigo)

@section('content')
<div class="dashboard-hero" style="padding: 2rem 2rem; border-radius: 0 0 1.5rem 1.5rem; margin-bottom: 2.5rem;">
    <div class="hero-glow-alt" style="top: -50px; right: 0; filter: blur(60px); opacity: 0.2;"></div>
    <div class="container-fluid position-relative z-1">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center">
            <div class="mb-3 mb-lg-0">
                <div class="d-inline-flex align-items-center px-3 py-1 bg-white bg-opacity-10 rounded-pill fs-6 mb-3 border border-white border-opacity-25 backdrop-blur">
                    <a href="{{ route('admin.ventas.ventas.recepcion.show', $recepcion->id) }}" class="text-white text-decoration-none">
                        <i class="fas fa-arrow-left me-1"></i> Volver al acta
                    </a>
                </div>
                <h2 class="fw-bold mb-1 tracking-tight text-white display-6 text-shadow-sm">
                    Editar Acta: {{ $recepcion->codigo }}
                </h2>
                <p class="text-white-50 mb-0">Actualización de estado, cliente, items y conformidad</p>
            </div>
            <div>
                <a href="{{ route('admin.ventas.ventas.recepcion.show', $recepcion->id) }}" class="btn btn-outline-light rounded-pill px-4">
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

    <form action="{{ route('admin.ventas.ventas.recepcion.update', $recepcion->id) }}" method="POST" id="formRecepcion">
        @csrf
        @method('PUT')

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
                            @foreach($clientes as $cli)
                                <option value="{{ $cli->id }}" {{ old('cliente_id', $recepcion->cliente_id) == $cli->id ? 'selected' : '' }}>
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
                                <option value="{{ $v->id }}" {{ old('venta_id', $recepcion->venta_id) == $v->id ? 'selected' : '' }}>
                                    {{ $v->codigo }} - {{ $v->cliente->nombre_completo ?? 'Cliente' }} (S/ {{ number_format($v->total, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-2">
                        <label class="form-label fw-semibold small text-secondary">Fecha Recepción <span class="text-danger">*</span></label>
                        <input type="date" name="fecha_recepcion" class="form-control" value="{{ old('fecha_recepcion', $recepcion->fecha_recepcion ? $recepcion->fecha_recepcion->format('Y-m-d') : '') }}" required>
                    </div>

                    <div class="col-6 col-md-3">
                        <label class="form-label fw-semibold small text-secondary">Tipo de Recepción <span class="text-danger">*</span></label>
                        <select name="tipo_recepcion" class="form-select" required>
                            <option value="entrega_conforme" {{ old('tipo_recepcion', $recepcion->tipo_recepcion) == 'entrega_conforme' ? 'selected' : '' }}>Entrega Conforme</option>
                            <option value="retorno_garantia" {{ old('tipo_recepcion', $recepcion->tipo_recepcion) == 'retorno_garantia' ? 'selected' : '' }}>Retorno por Garantía</option>
                            <option value="recepcion_taller" {{ old('tipo_recepcion', $recepcion->tipo_recepcion) == 'recepcion_taller' ? 'selected' : '' }}>Recepción en Taller</option>
                            <option value="devolucion" {{ old('tipo_recepcion', $recepcion->tipo_recepcion) == 'devolucion' ? 'selected' : '' }}>Devolución</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-3">
                        <label class="form-label fw-semibold small text-secondary">Estado del Acta <span class="text-danger">*</span></label>
                        <select name="estado" class="form-select" required>
                            <option value="recibido" {{ old('estado', $recepcion->estado) == 'recibido' ? 'selected' : '' }}>Recibido</option>
                            <option value="en_revision" {{ old('estado', $recepcion->estado) == 'en_revision' ? 'selected' : '' }}>En Revisión</option>
                            <option value="aprobado" {{ old('estado', $recepcion->estado) == 'aprobado' ? 'selected' : '' }}>Aprobado</option>
                            <option value="observado" {{ old('estado', $recepcion->estado) == 'observado' ? 'selected' : '' }}>Observado</option>
                            <option value="anulado" {{ old('estado', $recepcion->estado) == 'anulado' ? 'selected' : '' }}>Anulado</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-5">
                        <label class="form-label fw-semibold small text-secondary">N° Documento o Guía de Respaldo</label>
                        <input type="text" name="firma_o_documento" class="form-control" value="{{ old('firma_o_documento', $recepcion->firma_o_documento) }}">
                    </div>

                    <div class="col-12 col-md-4 d-flex align-items-center pt-3">
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="conformidad_cliente" name="conformidad_cliente" value="1" {{ old('conformidad_cliente', $recepcion->conformidad_cliente) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold text-dark" for="conformidad_cliente">
                                Recepción Conforme
                            </label>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold small text-secondary">Observaciones Generales</label>
                        <textarea name="observaciones" class="form-control" rows="2">{{ old('observaciones', $recepcion->observaciones) }}</textarea>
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
                            @foreach($recepcion->detalles as $idx => $det)
                            <tr>
                                <td>
                                    <input type="text" name="productos[{{ $idx }}][codigo]" class="form-control form-control-sm" value="{{ $det->codigo_producto }}">
                                    <input type="hidden" name="productos[{{ $idx }}][id]" value="{{ $det->producto_id }}">
                                    <input type="hidden" name="productos[{{ $idx }}][tipo]" value="{{ $det->tipo_producto }}">
                                </td>
                                <td>
                                    <input type="text" name="productos[{{ $idx }}][nombre]" class="form-control form-control-sm" value="{{ $det->nombre_producto }}" required>
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="productos[{{ $idx }}][cantidad_esperada]" class="form-control form-control-sm" value="{{ $det->cantidad_esperada }}">
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="productos[{{ $idx }}][cantidad_recibida]" class="form-control form-control-sm" value="{{ $det->cantidad_recibida }}" required>
                                </td>
                                <td>
                                    <select name="productos[{{ $idx }}][estado_conformidad]" class="form-select form-select-sm">
                                        <option value="conforme" {{ $det->estado_conformidad == 'conforme' ? 'selected' : '' }}>Conforme</option>
                                        <option value="danado" {{ $det->estado_conformidad == 'danado' ? 'selected' : '' }}>Dañado</option>
                                        <option value="faltante" {{ $det->estado_conformidad == 'faltante' ? 'selected' : '' }}>Faltante</option>
                                        <option value="sobrante" {{ $det->estado_conformidad == 'sobrante' ? 'selected' : '' }}>Sobrante</option>
                                    </select>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="eliminarFila(this)"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-3 mb-5">
            <a href="{{ route('admin.ventas.ventas.recepcion.show', $recepcion->id) }}" class="btn btn-light rounded-pill px-4">
                Cancelar
            </a>
            <button type="submit" class="btn btn-primary rounded-pill px-5 fw-bold shadow-sm">
                <i class="fas fa-save me-2"></i> Guardar Cambios
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
let contadorFilas = {{ $recepcion->detalles->count() }};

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
                <option value="conforme">Conforme</option>
                <option value="danado">Dañado</option>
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
        alert('Debe conservar al menos un item.');
        return;
    }
    btn.closest('tr').remove();
}
</script>
@endpush
@endsection

