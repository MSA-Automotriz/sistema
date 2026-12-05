@extends('admin.layouts.app')

@section('title', 'Vale de Devolución N° ' . $vale->numero)

@push('styles')
<style>
@media print {
    body * { visibility: hidden; }
    #printableArea, #printableArea * { visibility: visible; }
    #printableArea { position: absolute; left: 0; top: 0; width: 100%; }
    .no-print { display: none !important; }
}
.doc-box {
    border: 2px solid #ef4444;
    border-radius: 8px;
    padding: 1.25rem;
    text-align: center;
}
</style>
@endpush

@section('content')
<div class="dashboard-hero no-print" style="padding: 2rem 2rem; border-radius: 0 0 1.5rem 1.5rem; margin-bottom: 2.5rem;">
    <div class="hero-glow-alt" style="top: -50px; right: 0; filter: blur(60px); opacity: 0.2;"></div>
    <div class="container-fluid position-relative z-1">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center">
            <div class="mb-3 mb-lg-0">
                <div class="d-inline-flex align-items-center px-3 py-1 bg-white bg-opacity-10 rounded-pill fs-6 mb-3 border border-white border-opacity-25 backdrop-blur">
                    <a href="{{ route('admin.ventas.ventas.vales-devolucion.index') }}" class="text-white text-decoration-none">
                        <i class="fas fa-arrow-left me-1"></i> Volver al listado
                    </a>
                </div>
                <h2 class="fw-bold mb-1 tracking-tight text-white display-6 text-shadow-sm d-flex align-items-center gap-3">
                    <span>Vale: {{ $vale->numero }}</span>
                    <span>{!! $vale->estado_badge !!}</span>
                </h2>
                <p class="text-white-50 mb-0">Detalle de mercadería recepcionada por devolución de cliente</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn bg-white text-dark rounded-pill px-4 fw-bold shadow-sm" onclick="window.print()">
                    <i class="fas fa-print me-1 text-danger"></i> Imprimir Vale
                </button>
                @if($vale->estado === 'pendiente')
                    <a href="{{ route('admin.ventas.ventas.vales-devolucion.edit', $vale->id) }}" class="btn btn-outline-light rounded-pill px-4">
                        <i class="fas fa-edit me-1"></i> Editar
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="container-fluid px-3 px-lg-4 position-relative" style="top: -3.5rem; z-index: 10;">
    <!-- Barra de Acciones de Estado -->
    @if($vale->estado !== 'rechazado')
    <div class="card dashboard-card border-0 shadow-sm rounded-4 mb-4 no-print bg-light">
        <div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center">
                <i class="fas fa-cogs text-danger me-2 fs-5"></i>
                <span class="fw-semibold text-secondary">Acciones de Flujo de Aprobación:</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if($vale->estado === 'pendiente')
                <form action="{{ route('admin.ventas.ventas.vales-devolucion.cambiar-estado', $vale->id) }}" method="POST" class="d-inline">
                    @csrf
                    <input type="hidden" name="estado" value="aprobado">
                    <button type="submit" class="btn btn-sm btn-success text-white rounded-pill px-3 fw-bold">
                        <i class="fas fa-check-circle me-1"></i> Aprobar Devolución
                    </button>
                </form>

                <form action="{{ route('admin.ventas.ventas.vales-devolucion.cambiar-estado', $vale->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Está seguro de rechazar esta devolución?');">
                    @csrf
                    <input type="hidden" name="estado" value="rechazado">
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                        <i class="fas fa-times-circle me-1"></i> Rechazar Devolución
                    </button>
                </form>
                @endif

                @if($vale->estado === 'aprobado')
                <form action="{{ route('admin.ventas.ventas.vales-devolucion.cambiar-estado', $vale->id) }}" method="POST" class="d-inline">
                    @csrf
                    <input type="hidden" name="estado" value="procesado">
                    <button type="submit" class="btn btn-sm btn-primary text-white rounded-pill px-3 fw-bold">
                        <i class="fas fa-check-double me-1"></i> Marcar como Procesado (Emitida N/C o Cambio)
                    </button>
                </form>
                @endif
            </div>
        </div>
    </div>
    @endif

    <!-- Documento Imprimible -->
    <div class="card dashboard-card border-0 shadow-sm rounded-4" id="printableArea">
        <div class="card-body p-4 p-md-5">
            <div class="row align-items-center mb-4 pb-3 border-bottom">
                <div class="col-8">
                    <h3 class="fw-bold text-dark mb-1">EMPRESA AUTOMOTRIZ & SERVICIOS S.A.C.</h3>
                    <p class="text-secondary small mb-1">Departamento de Calidad, Postventa y Almacén</p>
                    <p class="text-muted small mb-0"><i class="fas fa-map-marker-alt me-1"></i> Lima, Perú | Central Telefónica: (01) 555-0199</p>
                </div>
                <div class="col-4">
                    <div class="doc-box">
                        <h6 class="fw-bold text-uppercase mb-1 text-secondary">R.U.C. 20601234567</h6>
                        <h5 class="fw-bold text-danger mb-1">VALE DE DEVOLUCIÓN</h5>
                        <h4 class="fw-bold text-dark mb-0">{{ $vale->numero }}</h4>
                    </div>
                </div>
            </div>

            <!-- Datos Generales -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                            <i class="fas fa-user text-danger me-2"></i> Datos del Cliente
                        </h6>
                        <table class="table table-sm table-borderless mb-0 small">
                            <tr>
                                <th class="text-secondary" style="width: 35%;">Cliente:</th>
                                <td class="fw-bold">{{ $vale->cliente->nombre_completo ?? 'No asignado' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Doc. Identidad:</th>
                                <td>{{ $vale->cliente->documento_identidad ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Venta de Referencia:</th>
                                <td>{{ $vale->venta ? $vale->venta->codigo : 'Devolución directa' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                            <i class="fas fa-receipt text-warning me-2"></i> Datos del Vale
                        </h6>
                        <table class="table table-sm table-borderless mb-0 small">
                            <tr>
                                <th class="text-secondary" style="width: 35%;">Fecha Emisión:</th>
                                <td class="fw-bold">{{ $vale->fecha ? $vale->fecha->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Motivo:</th>
                                <td class="fw-semibold text-danger">{{ $vale->motivo }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Tipo Reembolso:</th>
                                <td>
                                    @if($vale->tipo_reembolso === 'nota_credito')
                                        <strong>Nota de Crédito</strong>
                                    @elseif($vale->tipo_reembolso === 'devolucion_dinero')
                                        <strong>Devolución de Dinero</strong>
                                    @else
                                        <strong>Cambio por otro Producto</strong>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Aprobado por:</th>
                                <td>{{ $vale->aprobadoPor->name ?? 'Pendiente de aprobación' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tabla de Items Devolución -->
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr class="small text-uppercase">
                            <th style="width: 5%;" class="text-center">#</th>
                            <th style="width: 15%;">Código</th>
                            <th style="width: 35%;">Descripción del Producto</th>
                            <th style="width: 15%;" class="text-center">Condición</th>
                            <th style="width: 10%;" class="text-center">Cant.</th>
                            <th style="width: 10%;" class="text-end">P. Unit</th>
                            <th style="width: 10%;" class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vale->detalles as $i => $item)
                        <tr>
                            <td class="text-center small text-muted">{{ $i + 1 }}</td>
                            <td class="fw-semibold text-secondary small">{{ $item->codigo_producto ?? 'S/C' }}</td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $item->nombre_producto }}</div>
                                @if($item->observaciones_detalle)
                                    <small class="text-muted">{{ $item->observaciones_detalle }}</small>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($item->estado_producto === 'buen_estado')
                                    <span class="badge bg-success bg-opacity-10 text-success border">Buen Estado</span>
                                @elseif($item->estado_producto === 'defectuoso')
                                    <span class="badge bg-warning bg-opacity-10 text-warning border">Defectuoso</span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger border">Dañado</span>
                                @endif
                            </td>
                            <td class="text-center fw-bold">{{ number_format($item->cantidad, 2) }}</td>
                            <td class="text-end">S/ {{ number_format($item->precio_unitario, 2) }}</td>
                            <td class="text-end fw-bold">S/ {{ number_format($item->subtotal, 2) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-3 text-muted">Sin items registrados</td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="6" class="text-end fw-bold">TOTAL A REEMBOLSAR / COMPENSAR:</td>
                            <td class="text-end fw-bold text-danger fs-5">S/ {{ number_format($vale->total, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if($vale->observaciones)
            <div class="p-3 bg-light rounded-3 mb-4 small">
                <strong class="d-block mb-1 text-secondary">Observaciones:</strong>
                <p class="mb-0 text-dark">{{ $vale->observaciones }}</p>
            </div>
            @endif

            <!-- Firmas -->
            <div class="row pt-5 mt-4 text-center">
                <div class="col-4">
                    <div style="border-top: 1px dashed #64748b; width: 80%; margin: 0 auto; padding-top: 8px;">
                        <span class="small fw-semibold text-secondary d-block">Cliente Solicitante</span>
                        <span class="small text-muted">{{ $vale->cliente->nombre_completo ?? 'Firma del Cliente' }}</span>
                    </div>
                </div>
                <div class="col-4">
                    <div style="border-top: 1px dashed #64748b; width: 80%; margin: 0 auto; padding-top: 8px;">
                        <span class="small fw-semibold text-secondary d-block">Recepcionado por</span>
                        <span class="small text-muted">{{ $vale->usuario->name ?? 'Almacén' }}</span>
                    </div>
                </div>
                <div class="col-4">
                    <div style="border-top: 1px dashed #64748b; width: 80%; margin: 0 auto; padding-top: 8px;">
                        <span class="small fw-semibold text-secondary d-block">Aprobado por Gerencia</span>
                        <span class="small text-muted">{{ $vale->aprobadoPor->name ?? 'Firma de Aprobación' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

