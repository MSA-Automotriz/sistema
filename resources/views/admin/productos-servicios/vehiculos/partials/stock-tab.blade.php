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
@if($errors->any())
    <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-3">
        <i class="fas fa-exclamation-circle me-2"></i>{{ $errors->first() }}
    </div>
@endif

@php
    $esSeparaciones = $tipoSeleccionado === 'separaciones';
    $esSeminuevos = $tipoSeleccionado === 'seminuevos';
    $esTestDrive = $tipoSeleccionado === 'test_drive';
    $esMotos = $marcaSeleccionada === 'MOTOS_MSA';
    $esInventarioEstandar = !$esSeparaciones && !$esSeminuevos && !$esTestDrive && !$esMotos;
    $muestraGdvVenta = in_array($marcaSeleccionada, ['CHEVROLET', 'ISUZU'], true);
    $muestraGdvEntrega = in_array($marcaSeleccionada, ['BAIC', 'CHEVROLET', 'DONGFENG', 'ISUZU', 'OMODA_JAECOO'], true);
    $muestraFechaEntregaGdv = $marcaSeleccionada === 'CHEVROLET';
    $muestraOmoda = $marcaSeleccionada === 'OMODA_JAECOO';
    $muestraIncapower = $marcaSeleccionada === 'INCAPOWER';
@endphp

<!-- Barra de Selección de Marca, Tipo de Plantilla, Año, Mes y Acciones -->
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
                    <option value="{{ $anio }}" {{ (string)($anioSeleccionado ?? '') === (string) $anio ? 'selected' : '' }}>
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
            <input type="text" name="search_stock" class="form-control border-0 shadow-sm" placeholder="VIN, Motor, Cliente..." value="{{ request('search_stock') }}">
        </div>

        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary rounded-pill px-3 fw-semibold" title="Buscar">
                <i class="fas fa-search"></i>
            </button>
            <button type="button" class="btn btn-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalAgregarStock" title="Nueva unidad">
                <i class="fas fa-plus"></i>
            </button>
            <button type="button" class="btn btn-dark rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalImportarStock" title="Importar Excel">
                <i class="fas fa-file-excel"></i>
            </button>
        </div>
    </form>
</div>

<!-- Tabla Dinámica 100% alineada a las Plantillas Excel -->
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

    <div class="table-responsive" style="max-height: 64vh;">
        <table class="table table-hover align-middle small mb-0 stock-table-modern">
            <thead class="stock-thead sticky-top">
                <tr>
                    <th class="text-center ps-3" style="width: 48px;">#</th>

                    @if($esSeparaciones)
                        <th>Modelo</th>
                        <th>Color</th>
                        <th>Status</th>
                        <th>Cliente</th>
                        <th>Pagos</th>
                        <th>Fecha Separación</th>
                        <th>Asesor(a)</th>
                        <th>Año</th>
                        <th>Notas / Observaciones</th>
                    @elseif($esSeminuevos)
                        <th>Modelo</th>
                        <th>Color</th>
                        <th>VIN</th>
                        <th>Año</th>
                        <th class="text-end">KM Recorridos</th>
                        <th>Ubicación</th>
                        <th class="text-end">Precio de Venta</th>
                        <th>N° de Placa</th>
                        <th>Condición de Venta</th>
                        <th>Observaciones</th>
                    @elseif($esTestDrive)
                        <th>Fecha Compra</th>
                        <th class="text-end">P.V.C</th>
                        <th>N° Factura</th>
                        <th class="text-end">PVC sin IGV</th>
                        <th>Modelo</th>
                        <th>Color</th>
                        <th>VIN</th>
                        <th>N° Motor</th>
                        <th>Año</th>
                        <th>Kit Herramientas</th>
                        <th>Libros</th>
                        <th>2da Llave</th>
                        <th>Cargadores Eléctricos</th>
                        <th>Ubicación</th>
                        <th>Status</th>
                        <th>Asesor</th>
                        <th>DUA</th>
                        <th>Fecha DUA</th>
                        <th>Notas</th>
                    @elseif($esMotos)
                        <th>Hoja / Mes</th>
                        <th>Dealer - Tienda</th>
                        <th>Chasis / VIN</th>
                        <th>Modelo</th>
                        <th>Color</th>
                        <th>Año Fab.</th>
                        <th>Año Mod.</th>
                        <th>N° Fact. Compra</th>
                        <th>Fecha Compra</th>
                        <th class="text-end">Precio Compra</th>
                        <th class="text-end">ISC</th>
                        <th>Estado</th>
                        <th>Comentario / Vendedor</th>
                        <th>N° Bol/Fac Venta</th>
                        <th>Fecha Venta</th>
                        <th class="text-end">Precio Venta</th>
                        <th>Cliente</th>
                        <th>Fecha Entrega</th>
                        <th>Celular</th>
                        <th>Correo Cliente</th>
                        <th>Dirección</th>
                        <th>DNI Cliente</th>
                        <th>Motor</th>
                        <th>N° Lote</th>
                        <th>Baterías</th>
                        <th>Manuales</th>
                        <th>Comentarios</th>
                    @else
                        {{-- Inventario Mensual / Camiones MSA --}}
                        <th>Hoja / Mes</th>
                        <th>Fecha Compra</th>
                        <th class="text-end">P.V.C</th>
                        <th>N° Fact. Compra</th>
                        <th class="text-end">PVC sin IGV</th>
                        @if($muestraIncapower)
                            <th>Marca</th>
                        @endif
                        <th>Modelo</th>
                        <th>Color</th>
                        <th>VIN</th>
                        <th>N° Motor</th>
                        <th>Año</th>
                        <th>Ubicación</th>
                        @if($muestraOmoda)
                            <th>Status Unidad</th>
                            <th>Status con Marca</th>
                            <th>Status con MSA</th>
                        @else
                            <th>Status Unidad</th>
                        @endif
                        <th>Condición Venta</th>
                        <th>Inst. Financiera</th>
                        <th>Asesor</th>
                        <th>Nombre Cliente</th>
                        @if($muestraIncapower)
                            <th>Precio Cliente</th>
                        @endif
                        <th>Status Facturación</th>
                        <th class="text-end">PVP</th>
                        <th>Fecha Venta</th>
                        <th>N° Fact. Venta</th>
                        <th>DUA</th>
                        <th>Fecha Entrega DUAs</th>
                        @if($muestraGdvVenta)
                            <th>Reporte Venta GDV</th>
                        @endif
                        @if($muestraGdvEntrega)
                            <th>Entrega en GDV</th>
                        @endif
                        @if($muestraFechaEntregaGdv)
                            <th>Fecha Entrega GDV</th>
                        @endif
                        @if($muestraOmoda)
                            <th>Reportado ODIM</th>
                        @endif
                        <th>Notas</th>
                    @endif

                    <th class="text-center sticky-col-right">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stockItems as $idx => $item)
                @php
                    $itemJson = [
                        'hoja_mes' => $item->hoja_mes ?? '',
                        'anio_hoja' => $item->anio_hoja ?? '',
                        'mes_hoja' => $item->mes_hoja ?? '',
                        'marca_texto' => $item->marca_texto ?? '',
                        'modelo' => $item->modelo ?? '',
                        'color' => $item->color ?? '',
                        'anio' => $item->anio ?? '',
                        'anio_fabricacion' => $item->anio_fabricacion ?? '',
                        'vin' => $item->vin ?? '',
                        'nro_motor' => $item->nro_motor ?? '',
                        'ubicacion' => $item->ubicacion ?? '',
                        'status_unidad' => $item->status_unidad ?? '',
                        'status_marca' => $item->status_marca ?? '',
                        'status_msa' => $item->status_msa ?? '',
                        'reportado_odim' => $item->reportado_odim ?? '',
                        'fecha_compra' => $item->fecha_compra ? $item->fecha_compra->format('Y-m-d') : '',
                        'pvc' => $item->pvc ?? '',
                        'pvc_sin_igv' => $item->pvc_sin_igv ?? '',
                        'nro_factura_compra' => $item->nro_factura_compra ?? '',
                        'condicion_venta' => $item->condicion_venta ?? '',
                        'institucion_financiera' => $item->institucion_financiera ?? '',
                        'asesor' => $item->asesor ?? '',
                        'nombre_cliente' => $item->nombre_cliente ?? '',
                        'precio_cliente' => $item->precio_cliente ?? '',
                        'status_facturacion' => $item->status_facturacion ?? '',
                        'pvp' => $item->pvp ?? '',
                        'fecha_venta' => $item->fecha_venta ? $item->fecha_venta->format('Y-m-d') : '',
                        'nro_factura_venta' => $item->nro_factura_venta ?? '',
                        'pagos' => $item->pagos ?? '',
                        'fecha_separacion' => $item->fecha_separacion ? $item->fecha_separacion->format('Y-m-d') : '',
                        'dua' => $item->dua ?? '',
                        'fecha_entrega_duas' => $item->fecha_entrega_duas ? $item->fecha_entrega_duas->format('Y-m-d') : '',
                        'reporte_venta_gdv' => $item->reporte_venta_gdv ?? '',
                        'reporte_entrega_gdv' => $item->reporte_entrega_gdv ?? '',
                        'fecha_entrega_gdv' => $item->fecha_entrega_gdv ? $item->fecha_entrega_gdv->format('Y-m-d') : '',
                        'numero_placa' => $item->numero_placa ?? '',
                        'km_recorridos' => $item->km_recorridos ?? '',
                        'kit_herramientas' => $item->kit_herramientas ?? '',
                        'libros' => $item->libros ?? '',
                        'segunda_llave' => $item->segunda_llave ?? '',
                        'cargadores_electricos' => $item->cargadores_electricos ?? '',
                        'lote' => $item->lote ?? '',
                        'isc' => $item->isc ?? '',
                        'baterias' => $item->baterias ?? '',
                        'manuales' => $item->manuales ?? '',
                        'celular_cliente' => $item->celular_cliente ?? '',
                        'correo_cliente' => $item->correo_cliente ?? '',
                        'direccion_cliente' => $item->direccion_cliente ?? '',
                        'dni_cliente' => $item->dni_cliente ?? '',
                        'fecha_entrega' => $item->fecha_entrega ? $item->fecha_entrega->format('Y-m-d') : '',
                        'notas' => $item->notas ?? '',
                    ];
                @endphp
                <tr>
                    <td class="text-center ps-3">{{ $stockItems->firstItem() + $idx }}</td>

                    @if($esSeparaciones)
                        <td class="fw-bold">{{ $item->modelo }}</td>
                        <td>{{ $item->color ?: '-' }}</td>
                        <td><span class="badge bg-warning text-dark">{{ $item->status_unidad ?: 'PENDIENTE' }}</span></td>
                        <td>{{ $item->nombre_cliente ?: '-' }}</td>
                        <td>{{ $item->pagos ?: '-' }}</td>
                        <td>{{ $item->fecha_separacion ? $item->fecha_separacion->format('d/m/Y') : '-' }}</td>
                        <td>{{ $item->asesor ?: '-' }}</td>
                        <td>{{ $item->anio ?: '-' }}</td>
                        <td class="stock-note-cell" title="{{ $item->notas }}">{{ $item->notas ?: '-' }}</td>
                    @elseif($esSeminuevos)
                        <td class="fw-bold">{{ $item->modelo }}</td>
                        <td>{{ $item->color ?: '-' }}</td>
                        <td class="font-monospace">{{ $item->vin ?: '-' }}</td>
                        <td>{{ $item->anio ?: '-' }}</td>
                        <td class="text-end">{{ $item->km_recorridos !== null ? number_format($item->km_recorridos, 0) . ' km' : '-' }}</td>
                        <td>{{ $item->ubicacion ?: '-' }}</td>
                        <td class="text-end fw-bold">{{ $item->pvp !== null ? number_format($item->pvp, 2) : '-' }}</td>
                        <td>
                            @if($item->numero_placa)
                                <span class="badge bg-light text-dark border">{{ $item->numero_placa }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $item->condicion_venta ?: '-' }}</td>
                        <td class="stock-note-cell" title="{{ $item->notas }}">{{ $item->notas ?: '-' }}</td>
                    @elseif($esTestDrive)
                        <td>{{ $item->fecha_compra ? $item->fecha_compra->format('d/m/Y') : '-' }}</td>
                        <td class="text-end">{{ $item->pvc !== null ? number_format($item->pvc, 2) : '-' }}</td>
                        <td>{{ $item->nro_factura_compra ?: '-' }}</td>
                        <td class="text-end">{{ $item->pvc_sin_igv !== null ? number_format($item->pvc_sin_igv, 2) : '-' }}</td>
                        <td class="fw-bold">{{ $item->modelo }}</td>
                        <td>{{ $item->color ?: '-' }}</td>
                        <td class="font-monospace">{{ $item->vin ?: '-' }}</td>
                        <td class="font-monospace">{{ $item->nro_motor ?: '-' }}</td>
                        <td>{{ $item->anio ?: '-' }}</td>
                        <td>{{ $item->kit_herramientas ?: '-' }}</td>
                        <td>{{ $item->libros ?: '-' }}</td>
                        <td>{{ $item->segunda_llave ?: '-' }}</td>
                        <td>{{ $item->cargadores_electricos ?: '-' }}</td>
                        <td>{{ $item->ubicacion ?: '-' }}</td>
                        <td><span class="badge bg-info text-white">{{ $item->status_unidad ?: 'TEST DRIVE' }}</span></td>
                        <td>{{ $item->asesor ?: '-' }}</td>
                        <td>{{ $item->dua ?: '-' }}</td>
                        <td>{{ $item->fecha_entrega_duas ? $item->fecha_entrega_duas->format('d/m/Y') : '-' }}</td>
                        <td class="stock-note-cell" title="{{ $item->notas }}">{{ $item->notas ?: '-' }}</td>
                    @elseif($esMotos)
                        <td><span class="badge bg-light text-dark border">{{ $item->hoja_mes ?: '-' }}</span></td>
                        <td>{{ $item->ubicacion ?: '-' }}</td>
                        <td class="font-monospace">{{ $item->vin ?: '-' }}</td>
                        <td class="fw-bold">{{ $item->modelo }}</td>
                        <td>{{ $item->color ?: '-' }}</td>
                        <td>{{ $item->anio_fabricacion ?: '-' }}</td>
                        <td>{{ $item->anio ?: '-' }}</td>
                        <td>{{ $item->nro_factura_compra ?: '-' }}</td>
                        <td>{{ $item->fecha_compra ? $item->fecha_compra->format('d/m/Y') : '-' }}</td>
                        <td class="text-end">{{ $item->pvc !== null ? number_format($item->pvc, 2) : '-' }}</td>
                        <td class="text-end">{{ $item->isc !== null ? number_format($item->isc, 2) : '-' }}</td>
                        <td>
                            @if($item->status_unidad)
                                <span class="badge bg-secondary">{{ $item->status_unidad }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $item->asesor ?: '-' }}</td>
                        <td>{{ $item->nro_factura_venta ?: '-' }}</td>
                        <td>{{ $item->fecha_venta ? $item->fecha_venta->format('d/m/Y') : '-' }}</td>
                        <td class="text-end fw-bold">{{ $item->pvp !== null ? number_format($item->pvp, 2) : '-' }}</td>
                        <td>{{ $item->nombre_cliente ?: '-' }}</td>
                        <td>{{ $item->fecha_entrega ? $item->fecha_entrega->format('d/m/Y') : '-' }}</td>
                        <td>{{ $item->celular_cliente ?: '-' }}</td>
                        <td>{{ $item->correo_cliente ?: '-' }}</td>
                        <td class="stock-note-cell" title="{{ $item->direccion_cliente }}">{{ $item->direccion_cliente ?: '-' }}</td>
                        <td>{{ $item->dni_cliente ?: '-' }}</td>
                        <td class="font-monospace">{{ $item->nro_motor ?: '-' }}</td>
                        <td>{{ $item->lote ?: '-' }}</td>
                        <td>{{ $item->baterias ?: '-' }}</td>
                        <td>{{ $item->manuales ?: '-' }}</td>
                        <td class="stock-note-cell" title="{{ $item->notas }}">{{ $item->notas ?: '-' }}</td>
                    @else
                        <td><span class="badge bg-light text-dark border">{{ $item->hoja_mes ?: '-' }}</span></td>
                        <td>{{ $item->fecha_compra ? $item->fecha_compra->format('d/m/Y') : '-' }}</td>
                        <td class="text-end">{{ $item->pvc !== null ? number_format($item->pvc, 2) : '-' }}</td>
                        <td>{{ $item->nro_factura_compra ?: '-' }}</td>
                        <td class="text-end">{{ $item->pvc_sin_igv !== null ? number_format($item->pvc_sin_igv, 2) : '-' }}</td>
                        @if($muestraIncapower)
                            <td>{{ $item->marca_texto ?: '-' }}</td>
                        @endif
                        <td class="fw-bold">{{ $item->modelo }}</td>
                        <td>{{ $item->color ?: '-' }}</td>
                        <td class="font-monospace">{{ $item->vin ?: '-' }}</td>
                        <td class="font-monospace">{{ $item->nro_motor ?: '-' }}</td>
                        <td>{{ $item->anio ?: '-' }}</td>
                        <td>{{ $item->ubicacion ?: '-' }}</td>
                        @php
                            $stBase = $muestraOmoda ? ($item->status_unidad ?: $item->status_msa) : $item->status_unidad;
                            $st = strtoupper($stBase ?? 'LIBRE');
                            $bg = str_contains($st, 'VENDID') ? 'bg-success' : (str_contains($st, 'SEPAR') ? 'bg-warning text-dark' : 'bg-primary');
                        @endphp
                        @if($muestraOmoda)
                            <td>
                                @if($item->status_unidad)
                                    <span class="badge {{ $bg }}">{{ strtoupper($item->status_unidad) }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if($item->status_marca)
                                    <span class="badge bg-info text-dark">{{ $item->status_marca }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if($item->status_msa)
                                    <span class="badge {{ $bg }}">{{ strtoupper($item->status_msa) }}</span>
                                @else
                                    -
                                @endif
                            </td>
                        @else
                            <td><span class="badge {{ $bg }}">{{ $st }}</span></td>
                        @endif
                        <td>{{ $item->condicion_venta ?: '-' }}</td>
                        <td>{{ $item->institucion_financiera ?: '-' }}</td>
                        <td>{{ $item->asesor ?: '-' }}</td>
                        <td>{{ $item->nombre_cliente ?: '-' }}</td>
                        @if($muestraIncapower)
                            <td>{{ $item->precio_cliente ?: '-' }}</td>
                        @endif
                        <td>{{ $item->status_facturacion ?: '-' }}</td>
                        <td class="text-end fw-bold">{{ $item->pvp !== null ? number_format($item->pvp, 2) : '-' }}</td>
                        <td>{{ $item->fecha_venta ? $item->fecha_venta->format('d/m/Y') : '-' }}</td>
                        <td>{{ $item->nro_factura_venta ?: '-' }}</td>
                        <td>{{ $item->dua ?: '-' }}</td>
                        <td>{{ $item->fecha_entrega_duas ? $item->fecha_entrega_duas->format('d/m/Y') : '-' }}</td>
                        @if($muestraGdvVenta)
                            <td>{{ $item->reporte_venta_gdv ?: '-' }}</td>
                        @endif
                        @if($muestraGdvEntrega)
                            <td>{{ $item->reporte_entrega_gdv ?: '-' }}</td>
                        @endif
                        @if($muestraFechaEntregaGdv)
                            <td>{{ $item->fecha_entrega_gdv ? $item->fecha_entrega_gdv->format('d/m/Y') : '-' }}</td>
                        @endif
                        @if($muestraOmoda)
                            <td>{{ $item->reportado_odim ?: '-' }}</td>
                        @endif
                        <td class="stock-note-cell" title="{{ $item->notas }}">{{ $item->notas ?: '-' }}</td>
                    @endif

                    <td class="text-center sticky-col-right">
                        <div class="d-inline-flex gap-1">
                            <button type="button"
                                    class="btn btn-sm btn-outline-primary btn-editar-stock"
                                    title="Editar"
                                    data-url="{{ route('admin.productos-servicios.vehiculos.stock.update', $item->id) }}"
                                    data-item="{{ json_encode($itemJson, JSON_UNESCAPED_UNICODE) }}"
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
                    <td colspan="32" class="text-center py-5 text-muted">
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

<datalist id="listaStatusUnidad">
    <option value="LIBRE">
    <option value="SEPARADO">
    <option value="VENDIDO">
    <option value="SIN PROFORMAR">
    <option value="PARA PEDIR">
    <option value="TEST DRIVE">
    <option value="FACTURADA">
</datalist>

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
                        <small class="text-muted">El sistema detectará automáticamente todas las hojas (meses, separaciones, seminuevos, test drive, camiones MSA) y conservará cada mes por separado.</small>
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
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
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
                        @if($esSeparaciones)
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Modelo <span class="text-danger">*</span></label>
                                <input type="text" name="modelo" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Color</label>
                                <input type="text" name="color" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Status</label>
                                <input type="text" name="status_unidad" list="listaStatusUnidad" class="form-control" value="PARA PEDIR">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Cliente</label>
                                <input type="text" name="nombre_cliente" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Pagos / Adelanto</label>
                                <input type="text" name="pagos" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Fecha de Separación</label>
                                <input type="date" name="fecha_separacion" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Asesor(a)</label>
                                <input type="text" name="asesor" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Año</label>
                                <input type="text" name="anio" class="form-control" value="2026">
                            </div>
                        @elseif($esSeminuevos)
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Modelo <span class="text-danger">*</span></label>
                                <input type="text" name="modelo" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Color</label>
                                <input type="text" name="color" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">VIN</label>
                                <input type="text" name="vin" class="form-control font-monospace">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Año</label>
                                <input type="text" name="anio" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">KM Recorridos</label>
                                <input type="number" step="0.01" name="km_recorridos" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Ubicación</label>
                                <input type="text" name="ubicacion" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Precio de Venta</label>
                                <input type="number" step="0.01" name="pvp" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Número de Placa</label>
                                <input type="text" name="numero_placa" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Condición de Venta</label>
                                <input type="text" name="condicion_venta" class="form-control">
                            </div>
                        @elseif($esTestDrive)
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha Compra</label>
                                <input type="date" name="fecha_compra" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">P.V.C</label>
                                <input type="number" step="0.01" name="pvc" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">N° de Factura</label>
                                <input type="text" name="nro_factura_compra" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">PVC sin IGV</label>
                                <input type="number" step="0.01" name="pvc_sin_igv" class="form-control">
                            </div>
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
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">VIN</label>
                                <input type="text" name="vin" class="form-control font-monospace">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">N° de Motor</label>
                                <input type="text" name="nro_motor" class="form-control font-monospace">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Kit de Herramientas</label>
                                <input type="text" name="kit_herramientas" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Libros</label>
                                <input type="text" name="libros" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">2da Llave</label>
                                <input type="text" name="segunda_llave" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Cargadores Eléctricos</label>
                                <input type="text" name="cargadores_electricos" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Ubicación</label>
                                <input type="text" name="ubicacion" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Status Unidad</label>
                                <input type="text" name="status_unidad" list="listaStatusUnidad" class="form-control" value="TEST DRIVE">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Asesor</label>
                                <input type="text" name="asesor" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">DUA</label>
                                <input type="text" name="dua" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha DUA</label>
                                <input type="date" name="fecha_entrega_duas" class="form-control">
                            </div>
                        @elseif($esMotos)
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Hoja / Mes</label>
                                <input type="text" name="hoja_mes" class="form-control" value="{{ trim(($mesSeleccionado ?? '') . ' ' . ($anioSeleccionado ?? '')) }}" placeholder="Ej. DICIEMBRE 2026">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Dealer - Tienda</label>
                                <input type="text" name="ubicacion" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Chasis / VIN</label>
                                <input type="text" name="vin" class="form-control font-monospace">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Modelo <span class="text-danger">*</span></label>
                                <input type="text" name="modelo" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Color</label>
                                <input type="text" name="color" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Año Fabricación</label>
                                <input type="text" name="anio_fabricacion" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Año Modelo</label>
                                <input type="text" name="anio" class="form-control" value="2026">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Estado</label>
                                <input type="text" name="status_unidad" list="listaStatusUnidad" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">N° Factura Compra</label>
                                <input type="text" name="nro_factura_compra" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha Compra</label>
                                <input type="date" name="fecha_compra" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Precio Compra</label>
                                <input type="number" step="0.01" name="pvc" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">ISC</label>
                                <input type="number" step="0.01" name="isc" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Comentario / Vendedor</label>
                                <input type="text" name="asesor" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">N° Bol/Fac Venta</label>
                                <input type="text" name="nro_factura_venta" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha Venta</label>
                                <input type="date" name="fecha_venta" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Precio Venta</label>
                                <input type="number" step="0.01" name="pvp" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Cliente</label>
                                <input type="text" name="nombre_cliente" class="form-control">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">DNI Cliente</label>
                                <input type="text" name="dni_cliente" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Celular</label>
                                <input type="text" name="celular_cliente" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Correo Cliente</label>
                                <input type="text" name="correo_cliente" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Dirección</label>
                                <input type="text" name="direccion_cliente" class="form-control">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">Fecha Entrega</label>
                                <input type="date" name="fecha_entrega" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Motor</label>
                                <input type="text" name="nro_motor" class="form-control font-monospace">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">N° Lote</label>
                                <input type="text" name="lote" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Baterías</label>
                                <input type="text" name="baterias" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Manuales</label>
                                <input type="text" name="manuales" class="form-control">
                            </div>
                        @else
                            {{-- Inventario Mensual / Camiones MSA --}}
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Hoja / Mes</label>
                                <input type="text" name="hoja_mes" class="form-control" value="{{ trim(($mesSeleccionado ?? '') . ' ' . ($anioSeleccionado ?? '')) }}" placeholder="Ej. DICIEMBRE 2026">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha Compra</label>
                                <input type="date" name="fecha_compra" class="form-control">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">P.V.C</label>
                                <input type="number" step="0.01" name="pvc" class="form-control">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">PVC sin IGV</label>
                                <input type="number" step="0.01" name="pvc_sin_igv" class="form-control">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">N° Fact. Compra</label>
                                <input type="text" name="nro_factura_compra" class="form-control">
                            </div>

                            @if($muestraIncapower)
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Marca</label>
                                <input type="text" name="marca_texto" class="form-control" placeholder="Ej. FOTON">
                            </div>
                            @endif
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Modelo <span class="text-danger">*</span></label>
                                <input type="text" name="modelo" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Color</label>
                                <input type="text" name="color" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Año</label>
                                <input type="text" name="anio" class="form-control" value="2026">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">VIN</label>
                                <input type="text" name="vin" class="form-control font-monospace">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">N° de Motor</label>
                                <input type="text" name="nro_motor" class="form-control font-monospace">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Ubicación</label>
                                <input type="text" name="ubicacion" class="form-control">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Status Unidad</label>
                                <input type="text" name="status_unidad" list="listaStatusUnidad" class="form-control" value="LIBRE">
                            </div>
                            @if($muestraOmoda)
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Status con la Marca</label>
                                <input type="text" name="status_marca" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Status con MSA</label>
                                <input type="text" name="status_msa" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Reportado ODIM</label>
                                <input type="text" name="reportado_odim" class="form-control">
                            </div>
                            @endif

                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Condición Venta</label>
                                <input type="text" name="condicion_venta" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Institución Financiera</label>
                                <input type="text" name="institucion_financiera" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Asesor</label>
                                <input type="text" name="asesor" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Nombre Cliente</label>
                                <input type="text" name="nombre_cliente" class="form-control">
                            </div>
                            @if($muestraIncapower)
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">Precio Cliente</label>
                                <input type="text" name="precio_cliente" class="form-control">
                            </div>
                            @endif
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Status Facturación</label>
                                <input type="text" name="status_facturacion" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">PVP</label>
                                <input type="number" step="0.01" name="pvp" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha de Venta</label>
                                <input type="date" name="fecha_venta" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">N° Factura Venta</label>
                                <input type="text" name="nro_factura_venta" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">DUA</label>
                                <input type="text" name="dua" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha Entrega DUAs</label>
                                <input type="date" name="fecha_entrega_duas" class="form-control">
                            </div>
                            @if($muestraGdvVenta)
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Reporte Venta GDV</label>
                                <input type="text" name="reporte_venta_gdv" class="form-control">
                            </div>
                            @endif
                            @if($muestraGdvEntrega)
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Entrega en GDV</label>
                                <input type="text" name="reporte_entrega_gdv" class="form-control">
                            </div>
                            @endif
                            @if($muestraFechaEntregaGdv)
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha Entrega GDV</label>
                                <input type="date" name="fecha_entrega_gdv" class="form-control">
                            </div>
                            @endif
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

<!-- Modal Editar Unidad (100% adaptado a la Marca y Plantilla activa) -->
<div class="modal fade" id="modalEditarStock" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form id="formEditarStock" method="POST" action="">
            @csrf
            @method('PUT')
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-edit text-primary me-2"></i>
                        Editar Unidad - {{ $marcasStock[$marcaSeleccionada]['nombre'] ?? $marcaSeleccionada }} ({{ $tiposStock[$tipoSeleccionado] ?? $tipoSeleccionado }})
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        @if($esSeparaciones)
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Modelo <span class="text-danger">*</span></label>
                                <input type="text" name="modelo" id="edit_modelo" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Color</label>
                                <input type="text" name="color" id="edit_color" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Status</label>
                                <input type="text" name="status_unidad" id="edit_status_unidad" list="listaStatusUnidad" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Cliente</label>
                                <input type="text" name="nombre_cliente" id="edit_nombre_cliente" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Pagos / Adelanto</label>
                                <input type="text" name="pagos" id="edit_pagos" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Fecha de Separación</label>
                                <input type="date" name="fecha_separacion" id="edit_fecha_separacion" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Asesor(a)</label>
                                <input type="text" name="asesor" id="edit_asesor" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Año</label>
                                <input type="text" name="anio" id="edit_anio" class="form-control">
                            </div>
                        @elseif($esSeminuevos)
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Modelo <span class="text-danger">*</span></label>
                                <input type="text" name="modelo" id="edit_modelo" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Color</label>
                                <input type="text" name="color" id="edit_color" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">VIN</label>
                                <input type="text" name="vin" id="edit_vin" class="form-control font-monospace">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Año</label>
                                <input type="text" name="anio" id="edit_anio" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">KM Recorridos</label>
                                <input type="number" step="0.01" name="km_recorridos" id="edit_km_recorridos" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Ubicación</label>
                                <input type="text" name="ubicacion" id="edit_ubicacion" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Precio de Venta</label>
                                <input type="number" step="0.01" name="pvp" id="edit_pvp" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Número de Placa</label>
                                <input type="text" name="numero_placa" id="edit_numero_placa" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Condición de Venta</label>
                                <input type="text" name="condicion_venta" id="edit_condicion_venta" class="form-control">
                            </div>
                        @elseif($esTestDrive)
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha Compra</label>
                                <input type="date" name="fecha_compra" id="edit_fecha_compra" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">P.V.C</label>
                                <input type="number" step="0.01" name="pvc" id="edit_pvc" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">N° de Factura</label>
                                <input type="text" name="nro_factura_compra" id="edit_nro_factura_compra" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">PVC sin IGV</label>
                                <input type="number" step="0.01" name="pvc_sin_igv" id="edit_pvc_sin_igv" class="form-control">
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
                                <label class="form-label small fw-semibold">VIN</label>
                                <input type="text" name="vin" id="edit_vin" class="form-control font-monospace">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">N° de Motor</label>
                                <input type="text" name="nro_motor" id="edit_nro_motor" class="form-control font-monospace">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Kit de Herramientas</label>
                                <input type="text" name="kit_herramientas" id="edit_kit_herramientas" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Libros</label>
                                <input type="text" name="libros" id="edit_libros" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">2da Llave</label>
                                <input type="text" name="segunda_llave" id="edit_segunda_llave" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Cargadores Eléctricos</label>
                                <input type="text" name="cargadores_electricos" id="edit_cargadores_electricos" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Ubicación</label>
                                <input type="text" name="ubicacion" id="edit_ubicacion" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Status Unidad</label>
                                <input type="text" name="status_unidad" id="edit_status_unidad" list="listaStatusUnidad" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Asesor</label>
                                <input type="text" name="asesor" id="edit_asesor" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">DUA</label>
                                <input type="text" name="dua" id="edit_dua" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha DUA</label>
                                <input type="date" name="fecha_entrega_duas" id="edit_fecha_entrega_duas" class="form-control">
                            </div>
                        @elseif($esMotos)
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Hoja / Mes</label>
                                <input type="text" name="hoja_mes" id="edit_hoja_mes" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Dealer - Tienda</label>
                                <input type="text" name="ubicacion" id="edit_ubicacion" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Chasis / VIN</label>
                                <input type="text" name="vin" id="edit_vin" class="form-control font-monospace">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Modelo <span class="text-danger">*</span></label>
                                <input type="text" name="modelo" id="edit_modelo" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Color</label>
                                <input type="text" name="color" id="edit_color" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Año Fabricación</label>
                                <input type="text" name="anio_fabricacion" id="edit_anio_fabricacion" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Año Modelo</label>
                                <input type="text" name="anio" id="edit_anio" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Estado</label>
                                <input type="text" name="status_unidad" id="edit_status_unidad" list="listaStatusUnidad" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">N° Factura Compra</label>
                                <input type="text" name="nro_factura_compra" id="edit_nro_factura_compra" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha Compra</label>
                                <input type="date" name="fecha_compra" id="edit_fecha_compra" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Precio Compra</label>
                                <input type="number" step="0.01" name="pvc" id="edit_pvc" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">ISC</label>
                                <input type="number" step="0.01" name="isc" id="edit_isc" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Comentario / Vendedor</label>
                                <input type="text" name="asesor" id="edit_asesor" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">N° Bol/Fac Venta</label>
                                <input type="text" name="nro_factura_venta" id="edit_nro_factura_venta" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha Venta</label>
                                <input type="date" name="fecha_venta" id="edit_fecha_venta" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Precio Venta</label>
                                <input type="number" step="0.01" name="pvp" id="edit_pvp" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Cliente</label>
                                <input type="text" name="nombre_cliente" id="edit_nombre_cliente" class="form-control">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">DNI Cliente</label>
                                <input type="text" name="dni_cliente" id="edit_dni_cliente" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Celular</label>
                                <input type="text" name="celular_cliente" id="edit_celular_cliente" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Correo Cliente</label>
                                <input type="text" name="correo_cliente" id="edit_correo_cliente" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Dirección</label>
                                <input type="text" name="direccion_cliente" id="edit_direccion_cliente" class="form-control">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">Fecha Entrega</label>
                                <input type="date" name="fecha_entrega" id="edit_fecha_entrega" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Motor</label>
                                <input type="text" name="nro_motor" id="edit_nro_motor" class="form-control font-monospace">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">N° Lote</label>
                                <input type="text" name="lote" id="edit_lote" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Baterías</label>
                                <input type="text" name="baterias" id="edit_baterias" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Manuales</label>
                                <input type="text" name="manuales" id="edit_manuales" class="form-control">
                            </div>
                        @else
                            {{-- Inventario Mensual / Camiones MSA --}}
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Hoja / Mes</label>
                                <input type="text" name="hoja_mes" id="edit_hoja_mes" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha Compra</label>
                                <input type="date" name="fecha_compra" id="edit_fecha_compra" class="form-control">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">P.V.C</label>
                                <input type="number" step="0.01" name="pvc" id="edit_pvc" class="form-control">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">PVC sin IGV</label>
                                <input type="number" step="0.01" name="pvc_sin_igv" id="edit_pvc_sin_igv" class="form-control">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">N° Fact. Compra</label>
                                <input type="text" name="nro_factura_compra" id="edit_nro_factura_compra" class="form-control">
                            </div>

                            @if($muestraIncapower)
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Marca</label>
                                <input type="text" name="marca_texto" id="edit_marca_texto" class="form-control">
                            </div>
                            @endif
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Modelo <span class="text-danger">*</span></label>
                                <input type="text" name="modelo" id="edit_modelo" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Color</label>
                                <input type="text" name="color" id="edit_color" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Año</label>
                                <input type="text" name="anio" id="edit_anio" class="form-control">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">VIN</label>
                                <input type="text" name="vin" id="edit_vin" class="form-control font-monospace">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">N° de Motor</label>
                                <input type="text" name="nro_motor" id="edit_nro_motor" class="form-control font-monospace">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Ubicación</label>
                                <input type="text" name="ubicacion" id="edit_ubicacion" class="form-control">
                            </div>

                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Status Unidad</label>
                                <input type="text" name="status_unidad" id="edit_status_unidad" list="listaStatusUnidad" class="form-control">
                            </div>
                            @if($muestraOmoda)
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Status con la Marca</label>
                                <input type="text" name="status_marca" id="edit_status_marca" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Status con MSA</label>
                                <input type="text" name="status_msa" id="edit_status_msa" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Reportado ODIM</label>
                                <input type="text" name="reportado_odim" id="edit_reportado_odim" class="form-control">
                            </div>
                            @endif

                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Condición Venta</label>
                                <input type="text" name="condicion_venta" id="edit_condicion_venta" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Institución Financiera</label>
                                <input type="text" name="institucion_financiera" id="edit_institucion_financiera" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Asesor</label>
                                <input type="text" name="asesor" id="edit_asesor" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Nombre Cliente</label>
                                <input type="text" name="nombre_cliente" id="edit_nombre_cliente" class="form-control">
                            </div>
                            @if($muestraIncapower)
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold">Precio Cliente</label>
                                <input type="text" name="precio_cliente" id="edit_precio_cliente" class="form-control">
                            </div>
                            @endif
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Status Facturación</label>
                                <input type="text" name="status_facturacion" id="edit_status_facturacion" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">PVP</label>
                                <input type="number" step="0.01" name="pvp" id="edit_pvp" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha de Venta</label>
                                <input type="date" name="fecha_venta" id="edit_fecha_venta" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">N° Factura Venta</label>
                                <input type="text" name="nro_factura_venta" id="edit_nro_factura_venta" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">DUA</label>
                                <input type="text" name="dua" id="edit_dua" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha Entrega DUAs</label>
                                <input type="date" name="fecha_entrega_duas" id="edit_fecha_entrega_duas" class="form-control">
                            </div>
                            @if($muestraGdvVenta)
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Reporte Venta GDV</label>
                                <input type="text" name="reporte_venta_gdv" id="edit_reporte_venta_gdv" class="form-control">
                            </div>
                            @endif
                            @if($muestraGdvEntrega)
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Entrega en GDV</label>
                                <input type="text" name="reporte_entrega_gdv" id="edit_reporte_entrega_gdv" class="form-control">
                            </div>
                            @endif
                            @if($muestraFechaEntregaGdv)
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha Entrega GDV</label>
                                <input type="date" name="fecha_entrega_gdv" id="edit_fecha_entrega_gdv" class="form-control">
                            </div>
                            @endif
                        @endif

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

        let item = {};
        try {
            item = JSON.parse(btn.dataset.item || '{}');
        } catch (err) {
            item = {};
        }

        Object.keys(item).forEach(function (campo) {
            const input = document.getElementById('edit_' + campo);
            if (input) {
                input.value = item[campo] ?? '';
            }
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
.stock-table-modern .stock-note-cell {
    max-width: 240px;
    overflow: hidden;
    text-overflow: ellipsis;
}
.stock-table-modern .sticky-col-right {
    position: sticky;
    right: 0;
    background-color: #ffffff;
    box-shadow: -4px 0 8px rgba(15, 23, 42, 0.05);
    z-index: 1;
}
.stock-table-modern .stock-thead th.sticky-col-right {
    background-color: #f8fafc;
    z-index: 3;
}
.stock-table-modern tbody tr:hover td.sticky-col-right {
    background-color: #f0f7ff;
}
</style>
