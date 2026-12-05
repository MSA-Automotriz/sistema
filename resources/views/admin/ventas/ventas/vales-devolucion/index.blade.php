@extends('admin.layouts.app')

@section('title', 'Vales de Devolución de Ventas')

@section('content')
<div class="dashboard-hero" style="padding: 2rem 2rem; border-radius: 0 0 1.5rem 1.5rem; margin-bottom: 2.5rem;">
    <div class="hero-glow-alt" style="top: -50px; right: 0; filter: blur(60px); opacity: 0.2;"></div>
    <div class="container-fluid position-relative z-1">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center">
            <div class="mb-3 mb-lg-0">
                <div class="d-inline-flex align-items-center px-3 py-1 bg-white bg-opacity-10 rounded-pill fs-6 mb-3 border border-white border-opacity-25 backdrop-blur">
                    <i class="fas fa-undo-alt text-info me-2"></i> Módulo de Ventas
                </div>
                <h2 class="fw-bold mb-1 tracking-tight text-white display-6 text-shadow-sm d-flex align-items-center">
                    Vales de Devolución
                </h2>
                <p class="text-white-50 mb-0">Gestión de garantías, cambios y devoluciones de clientes</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.ventas.ventas.vales-devolucion.create') }}" class="btn bg-white text-dark rounded-pill px-4 py-2 fw-bold shadow-sm transition hover:scale-105 border-0">
                    <i class="fas fa-plus text-primary me-2"></i> Nuevo Vale de Devolución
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
                        <i class="fas fa-receipt fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Total Vales</div>
                        <div class="fs-4 fw-bold text-dark">{{ $totalVales }}</div>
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
                        <div class="text-muted small fw-semibold">Pendientes Aprobación</div>
                        <div class="fs-4 fw-bold text-warning">{{ $totalPendientes }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-card border-0 shadow-sm p-3 bg-white rounded-4">
                <div class="d-flex align-items-center">
                    <div class="p-3 bg-success bg-opacity-10 rounded-3 text-success me-3">
                        <i class="fas fa-check-double fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Aprobados</div>
                        <div class="fs-4 fw-bold text-success">{{ $totalAprobados }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card dashboard-card border-0 shadow-sm p-3 bg-white rounded-4">
                <div class="d-flex align-items-center">
                    <div class="p-3 bg-danger bg-opacity-10 rounded-3 text-danger me-3">
                        <i class="fas fa-hand-holding-usd fa-2x"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Monto Devoluciones</div>
                        <div class="fs-4 fw-bold text-danger">S/ {{ number_format($montoTotalDevoluciones, 2) }}</div>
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

    <div class="card dashboard-card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <!-- Filtros -->
            <form method="GET" action="{{ route('admin.ventas.ventas.vales-devolucion.index') }}" class="row g-3 mb-4 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold text-secondary">Buscar</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" name="search" class="form-control border-0 bg-light" placeholder="N° vale, cliente, motivo..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-secondary">Estado</label>
                    <select name="estado" class="form-select border-0 bg-light">
                        <option value="">Todos</option>
                        <option value="pendiente" {{ request('estado') == 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                        <option value="aprobado" {{ request('estado') == 'aprobado' ? 'selected' : '' }}>Aprobado</option>
                        <option value="rechazado" {{ request('estado') == 'rechazado' ? 'selected' : '' }}>Rechazado</option>
                        <option value="procesado" {{ request('estado') == 'procesado' ? 'selected' : '' }}>Procesado</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold text-secondary">Reembolso</label>
                    <select name="tipo_reembolso" class="form-select border-0 bg-light">
                        <option value="">Todos</option>
                        <option value="nota_credito" {{ request('tipo_reembolso') == 'nota_credito' ? 'selected' : '' }}>Nota de Crédito</option>
                        <option value="devolucion_dinero" {{ request('tipo_reembolso') == 'devolucion_dinero' ? 'selected' : '' }}>Devolución Dinero</option>
                        <option value="cambio_producto" {{ request('tipo_reembolso') == 'cambio_producto' ? 'selected' : '' }}>Cambio Producto</option>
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
                <div class="col-12 col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-primary w-100 rounded-pill fw-semibold" title="Filtrar">
                        <i class="fas fa-filter"></i>
                    </button>
                    @if(request()->hasAny(['search', 'estado', 'tipo_reembolso', 'fecha_desde', 'fecha_hasta']))
                        <a href="{{ route('admin.ventas.ventas.vales-devolucion.index') }}" class="btn btn-light rounded-pill px-3" title="Limpiar">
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
                            <th class="py-3 px-3 border-0">N° Vale</th>
                            <th class="py-3 px-3 border-0">Fecha</th>
                            <th class="py-3 px-3 border-0">Cliente</th>
                            <th class="py-3 px-3 border-0">Motivo Devolución</th>
                            <th class="py-3 px-3 border-0">Tipo Reembolso</th>
                            <th class="py-3 px-3 border-0 text-end">Total</th>
                            <th class="py-3 px-3 border-0 text-center">Estado</th>
                            <th class="py-3 px-3 border-0 text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($vales as $vale)
                        <tr>
                            <td class="px-3 py-3">
                                <a href="{{ route('admin.ventas.ventas.vales-devolucion.show', $vale->id) }}" class="fw-bold text-primary text-decoration-none">
                                    {{ $vale->numero }}
                                </a>
                            </td>
                            <td class="px-3 py-3 text-secondary small">
                                {{ $vale->fecha ? $vale->fecha->format('d/m/Y') : '-' }}
                            </td>
                            <td class="px-3 py-3">
                                <div class="fw-semibold text-dark">{{ $vale->cliente->nombre_completo ?? 'Cliente no registrado' }}</div>
                                <div class="text-muted small">{{ $vale->cliente->documento_identidad ?? '' }}</div>
                            </td>
                            <td class="px-3 py-3">
                                <span class="fw-semibold text-secondary">{{ $vale->motivo }}</span>
                                @if($vale->venta)
                                    <div class="text-muted small">Venta: {{ $vale->venta->codigo }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @if($vale->tipo_reembolso === 'nota_credito')
                                    <span class="badge bg-purple bg-opacity-10 text-purple border"><i class="fas fa-file-invoice me-1"></i>Nota de Crédito</span>
                                @elseif($vale->tipo_reembolso === 'devolucion_dinero')
                                    <span class="badge bg-success bg-opacity-10 text-success border"><i class="fas fa-money-bill-wave me-1"></i>Efectivo / Transferencia</span>
                                @else
                                    <span class="badge bg-info bg-opacity-10 text-info border"><i class="fas fa-exchange-alt me-1"></i>Cambio de Producto</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-end fw-bold text-danger">
                                S/ {{ number_format($vale->total, 2) }}
                            </td>
                            <td class="px-3 py-3 text-center">
                                {!! $vale->estado_badge !!}
                            </td>
                            <td class="px-3 py-3 text-end">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('admin.ventas.ventas.vales-devolucion.show', $vale->id) }}" class="btn btn-outline-primary" title="Ver detalles">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @if($vale->estado === 'pendiente')
                                    <a href="{{ route('admin.ventas.ventas.vales-devolucion.edit', $vale->id) }}" class="btn btn-outline-secondary" title="Editar">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @endif
                                    @if($vale->estado !== 'procesado')
                                    <form action="{{ route('admin.ventas.ventas.vales-devolucion.destroy', $vale->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Está seguro de eliminar este vale de devolución?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Eliminar">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <div class="text-muted">
                                    <i class="fas fa-undo fa-3x mb-3 text-light-50"></i>
                                    <p class="mb-2">No se encontraron vales de devolución de venta.</p>
                                    <a href="{{ route('admin.ventas.ventas.vales-devolucion.create') }}" class="btn btn-sm btn-primary rounded-pill px-3">
                                        <i class="fas fa-plus me-1"></i> Registrar el primer vale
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
                {{ $vales->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

