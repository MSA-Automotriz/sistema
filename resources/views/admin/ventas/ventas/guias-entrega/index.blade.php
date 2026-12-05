@extends('admin.layouts.app')

@section('title', 'Guías de Entrega de Ventas')

@section('content')
<div class="dashboard-hero" style="padding: 2rem 2rem; border-radius: 0 0 1.5rem 1.5rem; margin-bottom: 2.5rem;">
    <div class="hero-glow-alt" style="top: -50px; right: 0; filter: blur(60px); opacity: 0.2;"></div>
    <div class="container-fluid position-relative z-1">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center">
            <div class="mb-3 mb-lg-0">
                <div class="d-inline-flex align-items-center px-3 py-1 bg-white bg-opacity-10 rounded-pill fs-6 mb-3 border border-white border-opacity-25 backdrop-blur">
                    <i class="fas fa-truck-loading text-info me-2"></i> Módulo de Ventas
                </div>
                <h2 class="fw-bold mb-1 tracking-tight text-white display-6 text-shadow-sm d-flex align-items-center">
                    Guías de Entrega
                </h2>
                <p class="text-white-50 mb-0">Control y despacho de mercancías vendidas a clientes</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.ventas.ventas.guias-entrega.create') }}" class="btn bg-white text-dark rounded-pill px-4 py-2 fw-bold shadow-sm transition hover:scale-105 border-0">
                    <i class="fas fa-plus text-primary me-2"></i> Nueva Guía de Entrega
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid px-3 px-lg-4 position-relative" style="top: -3.5rem; z-index: 10;">
    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-card border-0 shadow-sm p-3 bg-white rounded-4">
                <div class="d-flex align-items-center">
                    <div class="p-3 bg-primary bg-opacity-10 rounded-3 text-primary me-3">
                        <i class="fas fa-file-invoice fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Total Guías</div>
                        <div class="fs-4 fw-bold text-dark">{{ $totalGuias }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-card border-0 shadow-sm p-3 bg-white rounded-4">
                <div class="d-flex align-items-center">
                    <div class="p-3 bg-warning bg-opacity-10 rounded-3 text-warning me-3">
                        <i class="fas fa-clock fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Pendientes</div>
                        <div class="fs-4 fw-bold text-warning">{{ $totalPendientes }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-card border-0 shadow-sm p-3 bg-white rounded-4">
                <div class="d-flex align-items-center">
                    <div class="p-3 bg-info bg-opacity-10 rounded-3 text-info me-3">
                        <i class="fas fa-shipping-fast fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">En Tránsito</div>
                        <div class="fs-4 fw-bold text-info">{{ $totalEnTransito }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-card border-0 shadow-sm p-3 bg-white rounded-4">
                <div class="d-flex align-items-center">
                    <div class="p-3 bg-success bg-opacity-10 rounded-3 text-success me-3">
                        <i class="fas fa-check-circle fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Entregadas</div>
                        <div class="fs-4 fw-bold text-success">{{ $totalEntregadas }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4 d-flex align-items-center">
            <i class="fas fa-check-circle me-2 fs-5"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4 d-flex align-items-center">
            <i class="fas fa-exclamation-triangle me-2 fs-5"></i>
            <div>{{ session('error') }}</div>
        </div>
    @endif

    <!-- Card Principal -->
    <div class="card dashboard-card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <!-- Formulario de Filtros -->
            <form method="GET" action="{{ route('admin.ventas.ventas.guias-entrega.index') }}" class="row g-3 mb-4 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-secondary">Buscar</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-0 bg-light" placeholder="N° guía, cliente, placa..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-secondary">Estado</label>
                    <select name="estado" class="form-select border-0 bg-light">
                        <option value="">Todos</option>
                        <option value="pendiente" {{ request('estado') == 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                        <option value="en_transito" {{ request('estado') == 'en_transito' ? 'selected' : '' }}>En Tránsito</option>
                        <option value="entregado" {{ request('estado') == 'entregado' ? 'selected' : '' }}>Entregado</option>
                        <option value="anulado" {{ request('estado') == 'anulado' ? 'selected' : '' }}>Anulado</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-secondary">Desde</label>
                    <input type="date" name="fecha_desde" class="form-control border-0 bg-light" value="{{ request('fecha_desde') }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-secondary">Hasta</label>
                    <input type="date" name="fecha_hasta" class="form-control border-0 bg-light" value="{{ request('fecha_hasta') }}">
                </div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100 rounded-pill fw-semibold">
                        <i class="fas fa-filter me-1"></i> Filtrar
                    </button>
                    @if(request()->hasAny(['search', 'estado', 'fecha_desde', 'fecha_hasta']))
                        <a href="{{ route('admin.ventas.ventas.guias-entrega.index') }}" class="btn btn-light rounded-pill px-3" title="Limpiar filtros">
                            <i class="fas fa-times"></i>
                        </a>
                    @endif
                </div>
            </form>

            <!-- Tabla -->
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="py-3 px-3 border-0">N° Guía</th>
                            <th class="py-3 px-3 border-0">Fecha</th>
                            <th class="py-3 px-3 border-0">Cliente</th>
                            <th class="py-3 px-3 border-0">Venta Ref.</th>
                            <th class="py-3 px-3 border-0">Transporte / Destino</th>
                            <th class="py-3 px-3 border-0 text-end">Total</th>
                            <th class="py-3 px-3 border-0 text-center">Estado</th>
                            <th class="py-3 px-3 border-0 text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($guias as $guia)
                        <tr>
                            <td class="px-3 py-3">
                                <a href="{{ route('admin.ventas.ventas.guias-entrega.show', $guia->id) }}" class="fw-bold text-primary text-decoration-none">
                                    {{ $guia->numero }}
                                </a>
                            </td>
                            <td class="px-3 py-3 text-secondary small">
                                {{ $guia->fecha ? $guia->fecha->format('d/m/Y') : '-' }}
                            </td>
                            <td class="px-3 py-3">
                                <div class="fw-semibold text-dark">{{ $guia->cliente->nombre_completo ?? 'Cliente no asignado' }}</div>
                                <div class="text-muted small">{{ $guia->cliente->documento_identidad ?? '' }}</div>
                            </td>
                            <td class="px-3 py-3">
                                @if($guia->venta)
                                    <span class="badge bg-light text-dark border">{{ $guia->venta->codigo }}</span>
                                @else
                                    <span class="text-muted small">Directa</span>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                <div class="small text-truncate" style="max-width: 220px;" title="{{ $guia->punto_llegada ?? 'Sin destino especificado' }}">
                                    <i class="fas fa-map-marker-alt text-danger me-1"></i> {{ $guia->punto_llegada ?? 'Local cliente' }}
                                </div>
                                @if($guia->placa_vehiculo)
                                    <div class="text-muted small"><i class="fas fa-car me-1"></i> Placa: {{ $guia->placa_vehiculo }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-end fw-bold">
                                S/ {{ number_format($guia->total, 2) }}
                            </td>
                            <td class="px-3 py-3 text-center">
                                {!! $guia->estado_badge !!}
                            </td>
                            <td class="px-3 py-3 text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('admin.ventas.ventas.guias-entrega.show', $guia->id) }}" class="btn btn-outline-primary" title="Ver detalles">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @if($guia->estado !== 'anulado')
                                    <a href="{{ route('admin.ventas.ventas.guias-entrega.edit', $guia->id) }}" class="btn btn-outline-secondary" title="Editar">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @endif
                                    <form action="{{ route('admin.ventas.ventas.guias-entrega.destroy', $guia->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Está seguro de eliminar esta guía de entrega?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Eliminar">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="fas fa-truck-moving fa-3x mb-3 text-light-50"></i>
                                    <p class="mb-2">No se encontraron guías de entrega de venta.</p>
                                    <a href="{{ route('admin.ventas.ventas.guias-entrega.create') }}" class="btn btn-sm btn-primary rounded-pill px-3">
                                        <i class="fas fa-plus me-1"></i> Crear la primera guía
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Paginación -->
            <div class="mt-4">
                {{ $guias->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

