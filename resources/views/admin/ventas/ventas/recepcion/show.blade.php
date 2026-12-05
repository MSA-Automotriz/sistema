@extends('admin.layouts.app')

@section('title', 'Acta de Recepción ' . $recepcion->codigo)

@push('styles')
<style>
@media print {
    body * { visibility: hidden; }
    #printableArea, #printableArea * { visibility: visible; }
    #printableArea { position: absolute; left: 0; top: 0; width: 100%; }
    .no-print { display: none !important; }
}
.doc-box {
    border: 2px solid #0284c7;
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
                    <a href="{{ route('admin.ventas.ventas.recepcion.index') }}" class="text-white text-decoration-none">
                        <i class="fas fa-arrow-left me-1"></i> Volver a recepciones
                    </a>
                </div>
                <h2 class="fw-bold mb-1 tracking-tight text-white display-6 text-shadow-sm d-flex align-items-center gap-3">
                    <span>Acta: {{ $recepcion->codigo }}</span>
                    <span>{!! $recepcion->estado_badge !!}</span>
                </h2>
                <p class="text-white-50 mb-0">Comprobante oficial de recepción física y acta de conformidad</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn bg-white text-dark rounded-pill px-4 fw-bold shadow-sm" onclick="window.print()">
                    <i class="fas fa-print me-1 text-primary"></i> Imprimir Acta
                </button>
                @if($recepcion->estado !== 'anulado')
                    <a href="{{ route('admin.ventas.ventas.recepcion.edit', $recepcion->id) }}" class="btn btn-outline-light rounded-pill px-4">
                        <i class="fas fa-edit me-1"></i> Editar
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="container-fluid px-3 px-lg-4 position-relative" style="top: -3.5rem; z-index: 10;">
    <!-- Acciones de Estado -->
    @if($recepcion->estado !== 'anulado')
    <div class="card dashboard-card border-0 shadow-sm rounded-4 mb-4 no-print bg-light">
        <div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center">
                <i class="fas fa-clipboard-check text-info me-2 fs-5"></i>
                <span class="fw-semibold text-secondary">Acciones de Inspección y Aprobación:</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if($recepcion->estado === 'recibido')
                <form action="{{ route('admin.ventas.ventas.recepcion.cambiar-estado', $recepcion->id) }}" method="POST" class="d-inline">
                    @csrf
                    <input type="hidden" name="estado" value="en_revision">
                    <button type="submit" class="btn btn-sm btn-warning text-dark rounded-pill px-3">
                        <i class="fas fa-search me-1"></i> Pasar a Revisión Técnica
                    </button>
                </form>
                @endif

                @if(in_array($recepcion->estado, ['recibido', 'en_revision']))
                <form action="{{ route('admin.ventas.ventas.recepcion.cambiar-estado', $recepcion->id) }}" method="POST" class="d-inline">
                    @csrf
                    <input type="hidden" name="estado" value="aprobado">
                    <button type="submit" class="btn btn-sm btn-success text-white rounded-pill px-3">
                        <i class="fas fa-check-circle me-1"></i> Aprobar con Conformidad
                    </button>
                </form>

                <form action="{{ route('admin.ventas.ventas.recepcion.cambiar-estado', $recepcion->id) }}" method="POST" class="d-inline">
                    @csrf
                    <input type="hidden" name="estado" value="observado">
                    <button type="submit" class="btn btn-sm btn-danger text-white rounded-pill px-3">
                        <i class="fas fa-exclamation-triangle me-1"></i> Declarar con Observaciones
                    </button>
                </form>
                @endif

                <form action="{{ route('admin.ventas.ventas.recepcion.cambiar-estado', $recepcion->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Está seguro de anular esta acta?');">
                    @csrf
                    <input type="hidden" name="estado" value="anulado">
                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        <i class="fas fa-ban me-1"></i> Anular
                    </button>
                </form>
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
                    <p class="text-secondary small mb-1">Control de Calidad, Recepción e Inspección Técnica</p>
                    <p class="text-muted small mb-0"><i class="fas fa-map-marker-alt me-1"></i> Lima, Perú | Central: (01) 555-0199</p>
                </div>
                <div class="col-4">
                    <div class="doc-box">
                        <h6 class="fw-bold text-uppercase mb-1 text-secondary">R.U.C. 20601234567</h6>
                        <h5 class="fw-bold text-info mb-1">ACTA DE RECEPCIÓN</h5>
                        <h4 class="fw-bold text-dark mb-0">{{ $recepcion->codigo }}</h4>
                    </div>
                </div>
            </div>

            <!-- Datos Generales -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                            <i class="fas fa-user text-info me-2"></i> Datos del Cliente / Titular
                        </h6>
                        <table class="table table-sm table-borderless mb-0 small">
                            <tr>
                                <th class="text-secondary" style="width: 35%;">Cliente:</th>
                                <td class="fw-bold">{{ $recepcion->cliente->nombre_completo ?? 'No asignado' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Doc. Identidad:</th>
                                <td>{{ $recepcion->cliente->documento_identidad ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Venta Referencia:</th>
                                <td>{{ $recepcion->venta ? $recepcion->venta->codigo : 'Recepción libre / Taller' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Doc. Respaldo:</th>
                                <td>{{ $recepcion->firma_o_documento ?? 'Sin documento externo' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                            <i class="fas fa-clipboard-list text-primary me-2"></i> Datos de la Operación
                        </h6>
                        <table class="table table-sm table-borderless mb-0 small">
                            <tr>
                                <th class="text-secondary" style="width: 35%;">Fecha Recepción:</th>
                                <td class="fw-bold">{{ $recepcion->fecha_recepcion ? $recepcion->fecha_recepcion->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Tipo Recepción:</th>
                                <td><span class="badge bg-light text-dark border">{{ $recepcion->tipo_texto }}</span></td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Recepcionado por:</th>
                                <td>{{ $recepcion->recibidoPor->name ?? 'Personal Almacén' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Conformidad:</th>
                                <td>
                                    @if($recepcion->conformidad_cliente)
                                        <span class="badge bg-success bg-opacity-10 text-success border">Aprobada Conforme</span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger border">Con Observaciones</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Items -->
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr class="small text-uppercase">
                            <th style="width: 5%;" class="text-center">#</th>
                            <th style="width: 15%;">Código</th>
                            <th style="width: 40%;">Descripción del Item / Repuesto</th>
                            <th style="width: 12%;" class="text-center">Cant. Esperada</th>
                            <th style="width: 12%;" class="text-center">Cant. Recibida</th>
                            <th style="width: 16%;" class="text-center">Conformidad</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recepcion->detalles as $i => $item)
                        <tr>
                            <td class="text-center small text-muted">{{ $i + 1 }}</td>
                            <td class="fw-semibold text-secondary small">{{ $item->codigo_producto ?? 'S/C' }}</td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $item->nombre_producto }}</div>
                                @if($item->observaciones_item)
                                    <small class="text-muted">{{ $item->observaciones_item }}</small>
                                @endif
                            </td>
                            <td class="text-center text-muted">{{ number_format($item->cantidad_esperada, 2) }}</td>
                            <td class="text-center fw-bold">{{ number_format($item->cantidad_recibida, 2) }}</td>
                            <td class="text-center">
                                @if($item->estado_conformidad === 'conforme')
                                    <span class="badge bg-success bg-opacity-10 text-success border"><i class="fas fa-check me-1"></i>Conforme</span>
                                @elseif($item->estado_conformidad === 'danado')
                                    <span class="badge bg-danger bg-opacity-10 text-danger border"><i class="fas fa-times me-1"></i>Dañado</span>
                                @elseif($item->estado_conformidad === 'faltante')
                                    <span class="badge bg-warning bg-opacity-10 text-warning border"><i class="fas fa-minus me-1"></i>Faltante</span>
                                @else
                                    <span class="badge bg-info bg-opacity-10 text-info border">Sobrante</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-3 text-muted">Sin items registrados</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($recepcion->observaciones)
            <div class="p-3 bg-light rounded-3 mb-4 small">
                <strong class="d-block mb-1 text-secondary">Observaciones y Hallazgos de Inspección:</strong>
                <p class="mb-0 text-dark">{{ $recepcion->observaciones }}</p>
            </div>
            @endif

            <!-- Firmas -->
            <div class="row pt-5 mt-4 text-center">
                <div class="col-4">
                    <div style="border-top: 1px dashed #64748b; width: 80%; margin: 0 auto; padding-top: 8px;">
                        <span class="small fw-semibold text-secondary d-block">Entregado por / Cliente</span>
                        <span class="small text-muted">{{ $recepcion->cliente->nombre_completo ?? 'Firma y DNI' }}</span>
                    </div>
                </div>
                <div class="col-4">
                    <div style="border-top: 1px dashed #64748b; width: 80%; margin: 0 auto; padding-top: 8px;">
                        <span class="small fw-semibold text-secondary d-block">Recepcionado por</span>
                        <span class="small text-muted">{{ $recepcion->recibidoPor->name ?? 'Almacenero' }}</span>
                    </div>
                </div>
                <div class="col-4">
                    <div style="border-top: 1px dashed #64748b; width: 80%; margin: 0 auto; padding-top: 8px;">
                        <span class="small fw-semibold text-secondary d-block">Control de Calidad / Taller</span>
                        <span class="small text-muted">Sello de Conformidad</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

