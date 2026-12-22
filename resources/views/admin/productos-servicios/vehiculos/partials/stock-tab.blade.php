@if(session('success'))
    <div class="alert alert-success border-0 shadow-sm rounded-3 mb-3">
        <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-3">
        <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
    </div>
@endif

<!-- Barra de Selección de Marca, Tipo de Plantilla, Mes y Acciones -->
<div class="card border-0 bg-light rounded-4 p-3 mb-4">
    <form method="GET" action="{{ route('admin.productos-servicios.vehiculos.index') }}" class="row g-3 align-items-end">
        <input type="hidden" name="tab" value="stock">

        <div class="col-12 col-md-2">
            <label class="form-label small fw-bold text-secondary mb-1">1. Marca</label>
            <select name="marca" id="selectMarcaStock" class="form-select border-0 shadow-sm" onchange="actualizarTiposYEnviar(this.form)">
                @foreach($marcasStock as $clave => $info)
                    <option value="{{ $clave }}" {{ $marcaSeleccionada === $clave ? 'selected' : '' }}>
                        {{ $info['nombre'] }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-md-2">
            <label class="form-label small fw-bold text-secondary mb-1">2. Plantilla</label>
            <select name="tipo" id="selectTipoStock" class="form-select border-0 shadow-sm" onchange="this.form.submit()">
                @php
                    $tiposPermitidos = $marcasStock[$marcaSeleccionada]['tipos'] ?? ['inventario'];
                @endphp
                @foreach($tiposPermitidos as $tClave)
                    <option value="{{ $tClave }}" {{ $tipoSeleccionado === $tClave ? 'selected' : '' }}>
                        {{ $tiposStock[$tClave] ?? ucfirst($tClave) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-2">
            <label class="form-label small fw-bold text-secondary mb-1">3. Año</label>
            <select name="anio_stock" id="selectAnioStock" class="form-select border-0 shadow-sm" onchange="this.form.submit()">
                <option value="">Todos</option>
                @foreach(($aniosStock ?? collect()) as $anio)
                    <option value="{{ $anio }}" {{ ($anioSeleccionado ?? '') === (string) $anio ? 'selected' : '' }}>
                        {{ $anio }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-6 col-md-2">
            <label class="form-label small fw-bold text-secondary mb-1">4. Mes</label>
            <select name="mes_stock" id="selectMesStock" class="form-select border-0 shadow-sm" onchange="this.form.submit()">
                <option value="">Todos</option>
                @foreach(($mesesStock ?? collect()) as $mes)
                    <option value="{{ $mes }}" {{ ($mesSeleccionado ?? '') === $mes ? 'selected' : '' }}>
                        {{ ucfirst(strtolower($mes)) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-12 col-md-2">
            <label class="form-label small fw-bold text-secondary mb-1">Buscar</label>
            <input type="text" name="search_stock" class="form-control border-0 shadow-sm" placeholder="VIN, Motor, Modelo..." value="{{ request('search_stock') }}">
        </div>

        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary rounded-pill px-3 fw-semibold" title="Buscar">
                <i class="fas fa-search"></i>
            </button>
            <button type="button" class="btn btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalAgregarStock" title="Nuevo">
                <i class="fas fa-plus"></i>
            </button>
            <button type="button" class="btn btn-dark rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalImportarStock" title="Excel">
                <i class="fas fa-file-excel"></i>
            </button>
        </div>
    </form>
</div>

<!-- Tabla Dinámica según Marca y Tipo de Plantilla -->
<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-2 fw-semibold">
                <i class="fas fa-warehouse me-1"></i>
                {{ $marcasStock[$marcaSeleccionada]['nombre'] ?? $marcaSeleccionada }}
            </span>
            <span class="text-muted small">
                {{ $tiposStock[$tipoSeleccionado] ?? ucfirst($tipoSeleccionado) }}
            </span>
        </div>
        <span class="badge bg-light text-secondary border rounded-pill px-3 py-2 fw-semibold">
            {{ $stockItems->total() }} {{ $stockItems->total() === 1 ? 'unidad' : 'unidades' }}
        </span>
    </div>
    <div class="table-responsive" style="max-height: 62vh;">
        <table class="table table-hover align-middle small mb-0 stock-table-modern">
            <thead class="stock-thead sticky-top">
                <tr>
                    <th class="text-center ps-3" style="width: 48px;">#</th>
                @if($tipoSeleccionado === 'separaciones')
                    <th>Modelo</th>
                    <th>Color</th>
                    <th>Año</th>
                    <th>Status</th>
                    <th>Cliente</th>
                    <th>Pagos</th>
                    <th>Fecha Separación</th>
                    <th>Asesor</th>
                    <th>Notas</th>
                @elseif($tipoSeleccionado === 'seminuevos')
                    <th>Modelo</th>
                    <th>Color</th>
                    <th>VIN</th>
                    <th>Año</th>
                    <th>KM Recorridos</th>
                    <th>Ubicación</th>
                    <th>Precio Venta</th>
                    <th>N° Placa</th>
                    <th>Condición</th>
                    <th>Observaciones</th>
                @elseif($tipoSeleccionado === 'test_drive')
                    <th>Fecha Compra</th>
                    <th>Modelo</th>
                    <th>Color</th>
                    <th>VIN</th>
                    <th>N° Motor</th>
                    <th>Año</th>
                    <th>Kit Herram.</th>
                    <th>Libros</th>
                    <th>2da Llave</th>
                    <th>Cargadores</th>
                    <th>Ubicación</th>
                    <th>Status</th>
                @elseif($marcaSeleccionada === 'MOTOS_MSA')
                    <th>Hoja/Mes</th>
                    <th>Dealer/Tienda</th>
                    <th>Chasis/VIN</th>
                    <th>Modelo</th>
                    <th>Color</th>
                    <th>N° Fact. Compra</th>
                    <th>P. Compra</th>
                    <th>ISC</th>
                    <th>Cliente</th>
                    <th>P. Venta</th>
                    <th>Baterías/Manuales</th>
                    <th>Motor / Lote</th>
                @else
                    {{-- Plantilla estándar de Inventario Mensual / Camiones MSA --}}
                    <th>Mes</th>
                    <th>Fecha Compra</th>
                    <th>P.V.C</th>
                    <th>N° Factura</th>
                    @if($marcaSeleccionada === 'INCAPOWER')
                        <th>Marca</th>
                    @endif
                    <th>Modelo</th>
                    <th>Color</th>
                    <th>VIN</th>
                    <th>N° Motor</th>
                    <th>Año</th>
                    <th>Ubicación</th>
                    <th>Status</th>
                    @if($marcaSeleccionada === 'OMODA_JAECOO')
                        <th>Status Marca / MSA</th>
                    @endif
                    <th>Condición</th>
                    <th>Cliente</th>
                    <th>PVP</th>
                    <th>DUA</th>
                @endif
                <th class="text-center">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse($stockItems as $idx => $item)
            <tr>
                <td>{{ $stockItems->firstItem() + $idx }}</td>

                @if($tipoSeleccionado === 'separaciones')
                    <td class="fw-bold">{{ $item->modelo }}</td>
                    <td>{{ $item->color }}</td>
                    <td>{{ $item->anio }}</td>
                    <td><span class="badge bg-warning text-dark">{{ $item->status_unidad ?? 'PENDIENTE' }}</span></td>
                    <td>{{ $item->nombre_cliente }}</td>
                    <td>{{ $item->pagos }}</td>
                    <td>{{ $item->fecha_separacion ? $item->fecha_separacion->format('d/m/Y') : '-' }}</td>
                    <td>{{ $item->asesor }}</td>
                    <td>{{ $item->notas }}</td>
                @elseif($tipoSeleccionado === 'seminuevos')
                    <td class="fw-bold">{{ $item->modelo }}</td>
                    <td>{{ $item->color }}</td>
                    <td class="font-monospace">{{ $item->vin }}</td>
                    <td>{{ $item->anio }}</td>
                    <td class="text-end">{{ $item->km_recorridos ? number_format($item->km_recorridos, 0) . ' km' : '-' }}</td>
                    <td>{{ $item->ubicacion }}</td>
                    <td class="text-end fw-bold">{{ $item->pvp ? number_format($item->pvp, 2) : '-' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $item->numero_placa }}</span></td>
                    <td>{{ $item->condicion_venta }}</td>
                    <td>{{ $item->notas }}</td>
                @elseif($tipoSeleccionado === 'test_drive')
                    <td>{{ $item->fecha_compra ? $item->fecha_compra->format('d/m/Y') : '-' }}</td>
                    <td class="fw-bold">{{ $item->modelo }}</td>
                    <td>{{ $item->color }}</td>
                    <td class="font-monospace">{{ $item->vin }}</td>
                    <td class="font-monospace">{{ $item->nro_motor }}</td>
                    <td>{{ $item->anio }}</td>
                    <td>{{ $item->kit_herramientas }}</td>
                    <td>{{ $item->libros }}</td>
                    <td>{{ $item->segunda_llave }}</td>
                    <td>{{ $item->cargadores_electricos }}</td>
                    <td>{{ $item->ubicacion }}</td>
                    <td><span class="badge bg-info text-white">{{ $item->status_unidad }}</span></td>
                @elseif($marcaSeleccionada === 'MOTOS_MSA')
                    <td><span class="badge bg-light text-dark border">{{ $item->hoja_mes }}</span></td>
                    <td>{{ $item->ubicacion }}</td>
                    <td class="font-monospace">{{ $item->vin }}</td>
                    <td class="fw-bold">{{ $item->modelo }}</td>
                    <td>{{ $item->color }}</td>
                    <td>{{ $item->nro_factura_compra }}</td>
                    <td class="text-end">{{ $item->pvc ? number_format($item->pvc, 2) : '-' }}</td>
                    <td class="text-end">{{ $item->isc ? number_format($item->isc, 2) : '-' }}</td>
                    <td>{{ $item->nombre_cliente }}</td>
                    <td class="text-end fw-bold">{{ $item->pvp ? number_format($item->pvp, 2) : '-' }}</td>
                    <td>{{ $item->baterias }} / {{ $item->manuales }}</td>
                    <td>{{ $item->nro_motor }} {{ $item->lote ? '(Lote '.$item->lote.')' : '' }}</td>
                @else
                    <td><span class="badge bg-light text-dark border">{{ $item->hoja_mes ?? '-' }}</span></td>
                    <td>{{ $item->fecha_compra ? $item->fecha_compra->format('d/m/Y') : '-' }}</td>
                    <td class="text-end">{{ $item->pvc ? number_format($item->pvc, 2) : '-' }}</td>
                    <td>{{ $item->nro_factura_compra }}</td>
                    @if($marcaSeleccionada === 'INCAPOWER')
                        <td>{{ $item->marca_texto }}</td>
                    @endif
                    <td class="fw-bold">{{ $item->modelo }}</td>
                    <td>{{ $item->color }}</td>
                    <td class="font-monospace">{{ $item->vin }}</td>
                    <td class="font-monospace">{{ $item->nro_motor }}</td>
                    <td>{{ $item->anio }}</td>
                    <td>{{ $item->ubicacion }}</td>
                    <td>
                        @php
                            $st = strtoupper($item->status_unidad ?? 'LIBRE');
                            $bg = str_contains($st, 'VENDID') ? 'bg-success' : (str_contains($st, 'SEPAR') ? 'bg-warning text-dark' : 'bg-primary');
                        @endphp
                        <span class="badge {{ $bg }}">{{ $st }}</span>
                    </td>
                    @if($marcaSeleccionada === 'OMODA_JAECOO')
                        <td>{{ $item->status_marca }} / {{ $item->status_msa }}</td>
                    @endif
                    <td>{{ $item->condicion_venta }}</td>
                    <td>{{ $item->nombre_cliente }}</td>
                    <td class="text-end fw-bold">{{ $item->pvp ? number_format($item->pvp, 2) : '-' }}</td>
                    <td>{{ $item->dua }}</td>
                @endif

                <td class="text-center">
                    <div class="d-inline-flex gap-1">
                        <button type="button"
                                class="btn btn-sm btn-outline-primary btn-editar-stock"
                                title="Editar"
                                data-url="{{ route('admin.productos-servicios.vehiculos.stock.update', $item->id) }}"
                                data-hoja_mes="{{ $item->hoja_mes }}"
                                data-fecha_compra="{{ $item->fecha_compra ? $item->fecha_compra->format('Y-m-d') : '' }}"
                                data-modelo="{{ $item->modelo }}"
                                data-color="{{ $item->color }}"
                                data-anio="{{ $item->anio }}"
                                data-vin="{{ $item->vin }}"
                                data-nro_motor="{{ $item->nro_motor }}"
                                data-ubicacion="{{ $item->ubicacion }}"
                                data-status_unidad="{{ strtoupper($item->status_unidad ?? 'LIBRE') }}"
                                data-condicion_venta="{{ $item->condicion_venta }}"
                                data-nombre_cliente="{{ $item->nombre_cliente }}"
                                data-pvc="{{ $item->pvc }}"
                                data-pvp="{{ $item->pvp }}"
                                data-nro_factura_compra="{{ $item->nro_factura_compra }}"
                                data-dua="{{ $item->dua }}"
                                data-notas="{{ $item->notas }}"
                                data-bs-toggle="modal"
                                data-bs-target="#modalEditarStock">
                            <i class="fas fa-edit"></i>
                        </button>
                        <form action="{{ route('admin.productos-servicios.vehiculos.stock.destroy', $item->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar esta unidad del stock?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="20" class="text-center py-5 text-muted">
                    <i class="fas fa-car-side fa-2x mb-2 d-block"></i>
                    No hay unidades registradas para <strong>{{ $marcasStock[$marcaSeleccionada]['nombre'] ?? $marcaSeleccionada }}</strong> ({{ $tiposStock[$tipoSeleccionado] ?? $tipoSeleccionado }}).
                    <br>
                    <small>Puedes agregar una manualmente o importar tu archivo Excel con el botón <strong>Excel</strong>.</small>
                </td>
            </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($stockItems->hasPages())
        <div class="card-footer bg-white border-top py-3 px-4">
            {{ $stockItems->links() }}
        </div>
    @endif
</div>

<!-- Modal Importar Excel -->
<div class="modal fade" id="modalImportarStock" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('admin.productos-servicios.vehiculos.stock.importar') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold"><i class="fas fa-file-excel text-success me-2"></i>Importar Plantilla Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Marca del Archivo</label>
                        <select name="marca_clave" class="form-select" required>
                            @foreach($marcasStock as $clave => $info)
                                <option value="{{ $clave }}" {{ $marcaSeleccionada === $clave ? 'selected' : '' }}>{{ $info['nombre'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Archivo Excel (.xlsx, .xls, .csv)</label>
                        <input type="file" name="archivo" class="form-control" accept=".xlsx,.xls,.csv" required>
                        <small class="text-muted">El sistema detectará automáticamente las hojas (meses, separaciones, seminuevos, test drive) y actualizará por VIN.</small>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="reemplazar_marca" value="1" id="reemplazarMarcaCheck" checked>
                        <label class="form-check-label small fw-semibold text-secondary" for="reemplazarMarcaCheck">
                            Limpiar y reemplazar datos anteriores de esta marca antes de importar
                        </label>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">Importar Ahora</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Agregar Unidad -->
<div class="modal fade" id="modalAgregarStock" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('admin.productos-servicios.vehiculos.stock.store') }}" method="POST">
            @csrf
            <input type="hidden" name="marca_clave" value="{{ $marcaSeleccionada }}">
            <input type="hidden" name="tipo_plantilla" value="{{ $tipoSeleccionado }}">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-plus-circle text-primary me-2"></i>
                        Nueva Unidad - {{ $marcasStock[$marcaSeleccionada]['nombre'] ?? $marcaSeleccionada }} ({{ $tiposStock[$tipoSeleccionado] ?? $tipoSeleccionado }})
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Modelo <span class="text-danger">*</span></label>
                            <input type="text" name="modelo" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Color</label>
                            <input type="text" name="color" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Año</label>
                            <input type="text" name="anio" class="form-control" value="2026">
                        </div>

                        @if($tipoSeleccionado !== 'separaciones')
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">VIN / Chasis</label>
                            <input type="text" name="vin" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">N° de Motor</label>
                            <input type="text" name="nro_motor" class="form-control">
                        </div>
                        @endif

                        @if($tipoSeleccionado === 'seminuevos')
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">N° de Placa</label>
                            <input type="text" name="numero_placa" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">KM Recorridos</label>
                            <input type="number" step="0.01" name="km_recorridos" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Precio de Venta</label>
                            <input type="number" step="0.01" name="pvp" class="form-control">
                        </div>
                        @endif

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Ubicación / Tienda</label>
                            <input type="text" name="ubicacion" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Status</label>
                            <select name="status_unidad" class="form-select">
                                <option value="LIBRE">LIBRE</option>
                                <option value="SEPARADO">SEPARADO</option>
                                <option value="VENDIDO">VENDIDO</option>
                                <option value="SIN PROFORMAR">SIN PROFORMAR</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Cliente</label>
                            <input type="text" name="nombre_cliente" class="form-control">
                        </div>

                        @if($tipoSeleccionado === 'separaciones')
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Pagos / Adelanto</label>
                            <input type="text" name="pagos" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Fecha Separación</label>
                            <input type="date" name="fecha_separacion" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Asesor</label>
                            <input type="text" name="asesor" class="form-control">
                        </div>
                        @endif

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Notas / Observaciones</label>
                            <textarea name="notas" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Guardar Unidad</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar Unidad -->
<div class="modal fade" id="modalEditarStock" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="formEditarStock" method="POST" action="">
            @csrf
            @method('PUT')
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-edit text-primary me-2"></i>
                        Editar Unidad
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Mes / Hoja</label>
                            <input type="text" name="hoja_mes" id="edit_hoja_mes" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Fecha Compra</label>
                            <input type="date" name="fecha_compra" id="edit_fecha_compra" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Status</label>
                            <select name="status_unidad" id="edit_status_unidad" class="form-select">
                                <option value="LIBRE">LIBRE</option>
                                <option value="SEPARADO">SEPARADO</option>
                                <option value="VENDIDO">VENDIDO</option>
                                <option value="SIN PROFORMAR">SIN PROFORMAR</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Modelo <span class="text-danger">*</span></label>
                            <input type="text" name="modelo" id="edit_modelo" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Color</label>
                            <input type="text" name="color" id="edit_color" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Año</label>
                            <input type="text" name="anio" id="edit_anio" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">VIN / Chasis</label>
                            <input type="text" name="vin" id="edit_vin" class="form-control font-monospace">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">N° de Motor</label>
                            <input type="text" name="nro_motor" id="edit_nro_motor" class="form-control font-monospace">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Ubicación / Tienda</label>
                            <input type="text" name="ubicacion" id="edit_ubicacion" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Condición</label>
                            <input type="text" name="condicion_venta" id="edit_condicion_venta" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Cliente</label>
                            <input type="text" name="nombre_cliente" id="edit_nombre_cliente" class="form-control">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">P.V.C</label>
                            <input type="number" step="0.01" name="pvc" id="edit_pvc" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">PVP</label>
                            <input type="number" step="0.01" name="pvp" id="edit_pvp" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">N° Factura</label>
                            <input type="text" name="nro_factura_compra" id="edit_nro_factura_compra" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">DUA</label>
                            <input type="text" name="dua" id="edit_dua" class="form-control">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Notas / Observaciones</label>
                            <textarea name="notas" id="edit_notas" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Guardar Cambios</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function actualizarTiposYEnviar(form) {
    const tipoSelect = document.getElementById('selectTipoStock');
    if (tipoSelect) {
        tipoSelect.value = 'inventario';
    }
    const anioSelect = document.getElementById('selectAnioStock');
    if (anioSelect) {
        anioSelect.value = '';
    }
    const mesSelect = document.getElementById('selectMesStock');
    if (mesSelect) {
        mesSelect.value = '';
    }
    form.submit();
}

document.addEventListener('DOMContentLoaded', function () {
    ['modalImportarStock', 'modalAgregarStock', 'modalEditarStock'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el && el.parentElement !== document.body) {
            document.body.appendChild(el);
        }
    });

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-editar-stock');
        if (!btn) return;

        const form = document.getElementById('formEditarStock');
        if (form) form.action = btn.dataset.url || '';

        const campos = [
            'hoja_mes', 'fecha_compra', 'modelo', 'color', 'anio',
            'vin', 'nro_motor', 'ubicacion', 'status_unidad',
            'condicion_venta', 'nombre_cliente', 'pvc', 'pvp',
            'nro_factura_compra', 'dua', 'notas'
        ];
        campos.forEach(function (c) {
            const input = document.getElementById('edit_' + c);
            if (input) input.value = btn.dataset[c] ?? '';
        });
    });
});
</script>

<style>
.stock-table-modern {
    border-collapse: separate;
    border-spacing: 0;
}
.stock-table-modern .stock-thead th {
    background-color: #f8fafc;
    color: #475569;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    white-space: nowrap;
    padding: 0.85rem 0.75rem;
    border-bottom: 2px solid #e2e8f0;
    z-index: 2;
}
.stock-table-modern tbody td {
    padding: 0.75rem 0.75rem;
    border-bottom: 1px solid #f1f5f9;
    white-space: nowrap;
    vertical-align: middle;
    color: #1e293b;
}
.stock-table-modern tbody tr:hover td {
    background-color: #f0f7ff;
}
.stock-table-modern tbody tr:last-child td {
    border-bottom: 0;
}
.stock-table-modern .badge {
    font-weight: 600;
    letter-spacing: 0.02em;
    padding: 0.4em 0.7em;
    border-radius: 999px;
}
</style>
