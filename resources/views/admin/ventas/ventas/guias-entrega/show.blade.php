@extends('admin.layouts.app')

@section('title', 'Guía de Entrega N° ' . $guia->numero)

@push('styles')
<style>
@media print {
    body * { visibility: hidden; }
    #printableArea, #printableArea * { visibility: visible; }
    #printableArea { position: absolute; left: 0; top: 0; width: 100%; }
    .no-print { display: none !important; }
}
.doc-box {
    border: 2px solid #334155;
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
                    <a href="{{ route('admin.ventas.ventas.guias-entrega.index') }}" class="text-white text-decoration-none">
                        <i class="fas fa-arrow-left me-1"></i> Volver al listado
                    </a>
                </div>
                <h2 class="fw-bold mb-1 tracking-tight text-white display-6 text-shadow-sm d-flex align-items-center gap-3">
                    <span>Guía: {{ $guia->numero }}</span>
                    <span>{!! $guia->estado_badge !!}</span>
                </h2>
                <p class="text-white-50 mb-0">Detalles de la guía de entrega y despacho a cliente</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn bg-white text-dark rounded-pill px-4 fw-bold shadow-sm" onclick="window.print()">
                    <i class="fas fa-print me-1 text-primary"></i> Imprimir Guía
                </button>
                @if($guia->estado !== 'anulado')
                    <a href="{{ route('admin.ventas.ventas.guias-entrega.edit', $guia->id) }}" class="btn btn-outline-light rounded-pill px-4">
                        <i class="fas fa-edit me-1"></i> Editar
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="container-fluid px-3 px-lg-4 position-relative" style="top: -3.5rem; z-index: 10;">
    <!-- Barra de Cambio de Estado Rápido -->
    @if($guia->estado !== 'anulado')
    <div class="card dashboard-card border-0 shadow-sm rounded-4 mb-4 no-print bg-light">
        <div class="card-body p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center">
                <i class="fas fa-exchange-alt text-primary me-2 fs-5"></i>
                <span class="fw-semibold text-secondary">Cambiar Estado del Despacho:</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if($guia->estado === 'pendiente')
                <form action="{{ route('admin.ventas.ventas.guias-entrega.cambiar-estado', $guia->id) }}" method="POST" class="d-inline">
                    @csrf
                    <input type="hidden" name="estado" value="en_transito">
                    <button type="submit" class="btn btn-sm btn-info text-white rounded-pill px-3">
                        <i class="fas fa-shipping-fast me-1"></i> Marcar En Tránsito
                    </button>
                </form>
                @endif

                @if(in_array($guia->estado, ['pendiente', 'en_transito']))
                <button type="button" class="btn btn-sm btn-success rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalEntregar">
                    <i class="fas fa-check-circle me-1"></i> Marcar como Entregado
                </button>
                @endif

                <form action="{{ route('admin.ventas.ventas.guias-entrega.cambiar-estado', $guia->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Está seguro de anular esta guía de entrega?');">
                    @csrf
                    <input type="hidden" name="estado" value="anulado">
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                        <i class="fas fa-ban me-1"></i> Anular Guía
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- Documento Imprimible -->
    <div class="card dashboard-card border-0 shadow-sm rounded-4" id="printableArea">
        <div class="card-body p-4 p-md-5">
            <!-- Encabezado de la Guía -->
            <div class="row align-items-center mb-4 pb-3 border-bottom">
                <div class="col-8">
                    <h3 class="fw-bold text-primary mb-1">EMPRESA AUTOMOTRIZ & SERVICIOS S.A.C.</h3>
                    <p class="text-secondary small mb-1">Especialistas en vehículos, repuestos y servicio técnico automotriz</p>
                    <p class="text-muted small mb-0"><i class="fas fa-map-marker-alt me-1"></i> Av. Principal 123 - Lima, Perú | <i class="fas fa-phone me-1"></i> (01) 555-0199</p>
                </div>
                <div class="col-4">
                    <div class="doc-box">
                        <h6 class="fw-bold text-uppercase mb-1">R.U.C. 20601234567</h6>
                        <h5 class="fw-bold text-primary mb-1">GUÍA DE REMISIÓN / ENTREGA</h5>
                        <h4 class="fw-bold text-danger mb-0">{{ $guia->numero }}</h4>
                    </div>
                </div>
            </div>

            <!-- Datos de Traslado y Cliente -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                            <i class="fas fa-user text-primary me-2"></i> Datos del Destinatario / Cliente
                        </h6>
                        <table class="table table-sm table-borderless mb-0 small">
                            <tr>
                                <th class="text-secondary" style="width: 35%;">Destinatario:</th>
                                <td class="fw-bold">{{ $guia->cliente->nombre_completo ?? 'No asignado' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Doc. Identidad:</th>
                                <td>{{ $guia->cliente->documento_identidad ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Dirección:</th>
                                <td>{{ $guia->cliente->distrito ?? '' }} {{ $guia->cliente->provincia ? '- ' . $guia->cliente->provincia : '' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Venta Asociada:</th>
                                <td>{{ $guia->venta->codigo ?? 'Entrega directa' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="p-3 bg-light rounded-3 h-100">
                        <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                            <i class="fas fa-truck text-info me-2"></i> Datos del Traslado y Transporte
                        </h6>
                        <table class="table table-sm table-borderless mb-0 small">
                            <tr>
                                <th class="text-secondary" style="width: 35%;">Fecha Emisión:</th>
                                <td class="fw-bold">{{ $guia->fecha ? $guia->fecha->format('d/m/Y') : '-' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Motivo Traslado:</th>
                                <td>{{ $guia->motivo_traslado }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Punto Partida:</th>
                                <td>{{ $guia->punto_partida ?? 'Almacén Principal' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Punto Llegada:</th>
                                <td>{{ $guia->punto_llegada ?? 'Local del cliente' }}</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Transportista:</th>
                                <td>{{ $guia->transportista ?? 'Propio' }} (Placa: {{ $guia->placa_vehiculo ?? 'N/D' }})</td>
                            </tr>
                            <tr>
                                <th class="text-secondary">Conductor:</th>
                                <td>{{ $guia->conductor ?? 'N/D' }} (DNI: {{ $guia->dni_conductor ?? '-' }})</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tabla de Bienes Despachados -->
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr class="small text-uppercase">
                            <th style="width: 5%;" class="text-center">#</th>
                            <th style="width: 15%;">Código</th>
                            <th style="width: 45%;">Descripción del Producto</th>
                            <th style="width: 10%;" class="text-center">Unidad</th>
                            <th style="width: 10%;" class="text-center">Cantidad</th>
                            <th style="width: 15%;" class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($guia->detalles as $i => $item)
                        <tr>
                            <td class="text-center small text-muted">{{ $i + 1 }}</td>
                            <td class="fw-semibold text-secondary small">{{ $item->codigo_producto ?? 'S/C' }}</td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $item->nombre_producto }}</div>
                                @if($item->observaciones_detalle)
                                    <small class="text-muted">{{ $item->observaciones_detalle }}</small>
                                @endif
                            </td>
                            <td class="text-center small">{{ $item->unidad_medida ?? 'UND' }}</td>
                            <td class="text-center fw-bold">{{ number_format($item->cantidad, 2) }}</td>
                            <td class="text-end fw-semibold">S/ {{ number_format($item->subtotal, 2) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-3 text-muted">Sin items registrados</td>
                        </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-end fw-bold">TOTAL VALORIZADO:</td>
                            <td class="text-end fw-bold text-primary fs-5">S/ {{ number_format($guia->total, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if($guia->observaciones)
            <div class="p-3 bg-light rounded-3 mb-4 small">
                <strong class="d-block mb-1 text-secondary">Observaciones:</strong>
                <p class="mb-0 text-dark">{{ $guia->observaciones }}</p>
            </div>
            @endif

            <!-- Bloque de Firmas -->
            <div class="row pt-5 mt-4 text-center">
                <div class="col-4">
                    <div style="border-top: 1px dashed #64748b; width: 80%; margin: 0 auto; padding-top: 8px;">
                        <span class="small fw-semibold text-secondary d-block">Despachado por</span>
                        <span class="small text-muted">{{ $guia->usuario->name ?? 'Responsable' }}</span>
                    </div>
                </div>
                <div class="col-4">
                    <div style="border-top: 1px dashed #64748b; width: 80%; margin: 0 auto; padding-top: 8px;">
                        <span class="small fw-semibold text-secondary d-block">Conductor / Transportista</span>
                        <span class="small text-muted">{{ $guia->conductor ?? 'Firma y Sello' }}</span>
                    </div>
                </div>
                <div class="col-4">
                    <div style="border-top: 1px dashed #64748b; width: 80%; margin: 0 auto; padding-top: 8px;">
                        <span class="small fw-semibold text-secondary d-block">Recibido Conforme Cliente</span>
                        <span class="small text-muted">{{ $guia->recibido_por ?? 'Firma, DNI y Fecha' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal para Entrega Conforme -->
<div class="modal fade" id="modalEntregar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('admin.ventas.ventas.guias-entrega.cambiar-estado', $guia->id) }}" method="POST">
            @csrf
            <input type="hidden" name="estado" value="entregado">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-success">
                        <i class="fas fa-check-circle me-2"></i> Confirmar Entrega de Guía
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-secondary small mb-3">Registre el nombre de la persona que recepciona conforme los bienes entregados:</p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nombre de quien recibe:</label>
                        <input type="text" name="recibido_por" class="form-control" placeholder="Ej: Juan Pérez (Almacenero)" required value="{{ $guia->cliente->nombre_completo ?? '' }}">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">Marcar como Entregado</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

