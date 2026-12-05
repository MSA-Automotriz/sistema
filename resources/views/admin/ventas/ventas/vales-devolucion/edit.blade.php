@extends('admin.layouts.app')

@section('title', 'Editar Vale de Devolución ' . $vale->numero)

@section('content')
<div class="dashboard-hero" style="padding: 2rem 2rem; border-radius: 0 0 1.5rem 1.5rem; margin-bottom: 2.5rem;">
    <div class="hero-glow-alt" style="top: -50px; right: 0; filter: blur(60px); opacity: 0.2;"></div>
    <div class="container-fluid position-relative z-1">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center">
            <div class="mb-3 mb-lg-0">
                <div class="d-inline-flex align-items-center px-3 py-1 bg-white bg-opacity-10 rounded-pill fs-6 mb-3 border border-white border-opacity-25 backdrop-blur">
                    <a href="{{ route('admin.ventas.ventas.vales-devolucion.show', $vale->id) }}" class="text-white text-decoration-none">
                        <i class="fas fa-arrow-left me-1"></i> Volver al vale
                    </a>
                </div>
                <h2 class="fw-bold mb-1 tracking-tight text-white display-6 text-shadow-sm">
                    Editar Vale: {{ $vale->numero }}
                </h2>
                <p class="text-white-50 mb-0">Modifique los datos de devolución, cliente y productos</p>
            </div>
            <div>
                <a href="{{ route('admin.ventas.ventas.vales-devolucion.show', $vale->id) }}" class="btn btn-outline-light rounded-pill px-4">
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

    <form action="{{ route('admin.ventas.ventas.vales-devolucion.update', $vale->id) }}" method="POST" id="formVale">
        @csrf
        @method('PUT')

        <!-- Datos Principales -->
        <div class="card dashboard-card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                <h5 class="fw-bold text-dark mb-0">
                    <i class="fas fa-info-circle text-primary me-2"></i> Información de la Devolución
                </h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label fw-semibold small text-secondary">Cliente <span class="text-danger">*</span></label>
                        <select name="cliente_id" id="cliente_id" class="form-select" required>
                            @foreach($clientes as $cli)
                                <option value="{{ $cli->id }}" {{ old('cliente_id', $vale->cliente_id) == $cli->id ? 'selected' : '' }}>
                                    {{ $cli->nombre_completo }} ({{ $cli->documento_identidad }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-md-3">
                        <label class="form-label fw-semibold small text-secondary">Venta de Origen</label>
                        <select name="venta_id" id="venta_id" class="form-select">
                            <option value="">-- Devolución sin venta previa --</option>
                            @foreach($ventas as $v)
                                <option value="{{ $v->id }}" {{ old('venta_id', $vale->venta_id) == $v->id ? 'selected' : '' }}>
                                    {{ $v->codigo }} - {{ $v->cliente->nombre_completo ?? 'Cliente' }} (S/ {{ number_format($v->total, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-6 col-md-2">
                        <label class="form-label fw-semibold small text-secondary">Fecha Devolución <span class="text-danger">*</span></label>
                        <input type="date" name="fecha" class="form-control" value="{{ old('fecha', $vale->fecha ? $vale->fecha->format('Y-m-d') : '') }}" required>
                    </div>

                    <div class="col-6 col-md-3">
                        <label class="form-label fw-semibold small text-secondary">Tipo de Reembolso <span class="text-danger">*</span></label>
                        <select name="tipo_reembolso" class="form-select" required>
                            <option value="nota_credito" {{ old('tipo_reembolso', $vale->tipo_reembolso) == 'nota_credito' ? 'selected' : '' }}>Nota de Crédito</option>
                            <option value="cambio_producto" {{ old('tipo_reembolso', $vale->tipo_reembolso) == 'cambio_producto' ? 'selected' : '' }}>Cambio por otro Producto</option>
                            <option value="devolucion_dinero" {{ old('tipo_reembolso', $vale->tipo_reembolso) == 'devolucion_dinero' ? 'selected' : '' }}>Reembolso de Dinero</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Motivo General <span class="text-danger">*</span></label>
                        <input type="text" name="motivo" class="form-control" value="{{ old('motivo', $vale->motivo) }}" required>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold small text-secondary">Observaciones</label>
                        <input type="text" name="observaciones" class="form-control" value="{{ old('observaciones', $vale->observaciones) }}">
                    </div>
                </div>
            </div>
        </div>

        <!-- Items -->
        <div class="card dashboard-card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-0 pt-4 px-4 pb-0 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold text-dark mb-0">
                    <i class="fas fa-boxes text-danger me-2"></i> Artículos / Productos a Devolver
                </h5>
                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="agregarFila()">
                    <i class="fas fa-plus me-1"></i> Agregar Item
                </button>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle" id="tablaProductos">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 15%;">Código</th>
                                <th style="width: 30%;">Descripción del Producto <span class="text-danger">*</span></th>
                                <th style="width: 15%;">Estado del Item</th>
                                <th style="width: 10%;">Cantidad <span class="text-danger">*</span></th>
                                <th style="width: 12%;">Precio Unit. (S/) <span class="text-danger">*</span></th>
                                <th style="width: 13%;">Subtotal (S/)</th>
                                <th style="width: 5%;" class="text-center"><i class="fas fa-trash text-muted"></i></th>
                            </tr>
                        </thead>
                        <tbody id="filasProductos">
                            @foreach($vale->detalles as $idx => $det)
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
                                    <select name="productos[{{ $idx }}][estado_producto]" class="form-select form-select-sm">
                                        <option value="buen_estado" {{ $det->estado_producto == 'buen_estado' ? 'selected' : '' }}>Buen Estado</option>
                                        <option value="defectuoso" {{ $det->estado_producto == 'defectuoso' ? 'selected' : '' }}>Defectuoso</option>
                                        <option value="dañado" {{ $det->estado_producto == 'dañado' ? 'selected' : '' }}>Dañado</option>
                                    </select>
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0.01" name="productos[{{ $idx }}][cantidad]" class="form-control form-control-sm input-cantidad" value="{{ $det->cantidad }}" oninput="calcularFila(this)" required>
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="productos[{{ $idx }}][precio]" class="form-control form-control-sm input-precio" value="{{ $det->precio_unitario }}" oninput="calcularFila(this)" required>
                                </td>
                                <td class="text-end fw-bold celda-subtotal">
                                    S/ {{ number_format($det->subtotal, 2) }}
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="eliminarFila(this)"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="table-light">
                                <td colspan="5" class="text-end fw-bold">TOTAL DEVOLUCIÓN A REEMBOLSAR:</td>
                                <td class="text-end fw-bold text-danger fs-5" id="totalVale">S/ {{ number_format($vale->total, 2) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-3 mb-5">
            <a href="{{ route('admin.ventas.ventas.vales-devolucion.show', $vale->id) }}" class="btn btn-light rounded-pill px-4">
                Cancelar
            </a>
            <button type="submit" class="btn btn-danger rounded-pill px-5 fw-bold shadow-sm">
                <i class="fas fa-save me-2"></i> Guardar Cambios
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
let contadorFilas = {{ $vale->detalles->count() }};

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
            <select name="productos[${contadorFilas}][estado_producto]" class="form-select form-select-sm">
                <option value="buen_estado">Buen Estado</option>
                <option value="defectuoso">Defectuoso</option>
                <option value="dañado">Dañado</option>
            </select>
        </td>
        <td>
            <input type="number" step="0.01" min="0.01" name="productos[${contadorFilas}][cantidad]" class="form-control form-control-sm input-cantidad" value="1" oninput="calcularFila(this)" required>
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="productos[${contadorFilas}][precio]" class="form-control form-control-sm input-precio" value="0.00" oninput="calcularFila(this)" required>
        </td>
        <td class="text-end fw-bold celda-subtotal">S/ 0.00</td>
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
        alert('Debe conservar al menos un producto.');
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
    document.getElementById('totalVale').textContent = 'S/ ' + total.toFixed(2);
}
</script>
@endpush
@endsection

