{{-- resources/views/admin/ventas/pos/partials/scripts.blade.php --}}
<script>
/**
 * Sistema de Punto de Venta - JavaScript Principal
 * Archivo separado para facilitar el mantenimiento
 */

// Incluir meta token CSRF si no existe
if (!$('meta[name="csrf-token"]').length) {
    $('head').append('<meta name="csrf-token" content="{{ csrf_token() }}">');
}

$(document).ready(function() {
    // Configuración global
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });
    
    // Variables globales
    let selectedCategoriaParteId = '';
    let selectedCategoriaServicioId = '';
    let itemsSeleccionados = [];
    let tipoActivo = 'todo';
    let generarRequerimiento = false;
    let porcentajeAbono = 100;
    let searchTimeout;
    let clienteSearchTimeout;
    
    const SEARCH_DELAY = 300;
    
    // Inicialización
    init();
    
    function init() {
        configurarEventos();
        cargarItemsPopulares();
        actualizarReloj();
        setInterval(actualizarReloj, 60000);
        
        // Mostrar mensaje inicial
        mostrarMensajeInicial();
    }
    
    function mostrarMensajeInicial() {
        $('#search-results').html(`
            <div class="d-flex justify-content-center align-items-center" style="min-height: 300px;">
                <div class="text-center text-muted">
                    <i class="fas fa-search fa-4x mb-3 text-primary opacity-50"></i>
                    <h5>Busque productos o servicios</h5>
                    <p>Use la barra de búsqueda para encontrar items o navegue por categorías</p>
                </div>
            </div>
        `);
    }
    
function configurarEventos() {
    // Eventos de filtro por tipo
    $('#btn-todo, #btn-partes, #btn-servicios').off('click').on('click', cambiarTipoFiltro);
    
    // Eventos de búsqueda
    $('#search-items').off('input').on('input', manejarBusquedaEnTiempoReal);
    $('#search-items').off('keypress').on('keypress', manejarEnterBusqueda);
    $('#btn-search').off('click').on('click', ejecutarBusqueda);
    
    // Eventos de configuración
    $('#generar-requerimiento').off('change').on('change', toggleGenerarRequerimiento);
    $('#porcentaje-abono').off('input').on('input', actualizarPorcentajeAbono);
    $('#almacen, #moneda').off('change').on('change', function() {
        calcularTotales();
        cargarItemsPopulares();
    });
    
    // Botones de acción
    $('#btn-cancelar').off('click').on('click', cancelarVenta);
    $('#btn-procesar').off('click').on('click', procesarVenta);
    
    // Eventos de cliente
    configurarEventosCliente();
    
    // Eventos dinámicos
    configurarEventosDinamicos();
    
    // Eventos del modal de item
    configurarEventosModalItem();
}

function configurarEventosDinamicos() {
    $(document).off('click', '.item-card').on('click', '.item-card', seleccionarItem);
    $(document).off('click', '.popular-item').on('click', '.popular-item', seleccionarItem);
    $(document).off('click', '.btn-edit-item').on('click', '.btn-edit-item', editarItem);
    $(document).off('click', '.btn-remove-item').on('click', '.btn-remove-item', removerItem);
    $(document).off('click', '.btn-select-cliente').on('click', '.btn-select-cliente', seleccionarCliente);
    $(document).off('click', '.categoria-parte').on('click', '.categoria-parte', filtrarPorCategoriaParte);
    $(document).off('click', '.categoria-servicio').on('click', '.categoria-servicio', filtrarPorCategoriaServicio);
    $(document).off('click', '#btn-nueva-venta').on('click', '#btn-nueva-venta', function() {
        location.reload();
    });
}

// =============================================
// FUNCIONES DE BÚSQUEDA
// =============================================

function cambiarTipoFiltro() {
    $('#btn-todo, #btn-partes, #btn-servicios').removeClass('active');
    $(this).addClass('active');
    
    tipoActivo = $(this).attr('id').replace('btn-', '');
    mostrarFiltrosSegunTipo();
    
    const searchText = $('#search-items').val().trim();
    if (searchText) {
        ejecutarBusqueda();
    } else {
        mostrarMensajeInicial();
    }
}

function mostrarFiltrosSegunTipo() {
    if (tipoActivo === 'todo') {
        $('#filter-categorias-partes, #filter-categorias-servicios').show();
    } else if (tipoActivo === 'partes') {
        $('#filter-categorias-partes').show();
        $('#filter-categorias-servicios').hide();
    } else if (tipoActivo === 'servicios') {
        $('#filter-categorias-partes').hide();
        $('#filter-categorias-servicios').show();
    }
}

function manejarBusquedaEnTiempoReal() {
    const query = $(this).val().trim();
    clearTimeout(searchTimeout);
    
    if (query.length >= 2) {
        searchTimeout = setTimeout(() => {
            ejecutarBusqueda();
        }, SEARCH_DELAY);
    } else if (query.length === 0) {
        mostrarMensajeInicial();
    }
}

function manejarEnterBusqueda(e) {
    if (e.which === 13) {
        e.preventDefault();
        ejecutarBusqueda();
    }
}

function ejecutarBusqueda() {
    const query = $('#search-items').val().trim();
    
    if (!query) {
        mostrarMensajeInicial();
        return;
    }
    
    mostrarCargandoResultados();
    realizarBusqueda(query);
}

function mostrarCargandoResultados() {
    $('#search-results').html(`
        <div class="d-flex justify-content-center align-items-center" style="min-height: 300px;">
            <div class="text-center">
                <div class="spinner-border text-primary mb-3" role="status">
                    <span class="visually-hidden">Buscando...</span>
                </div>
                <h5>Buscando productos...</h5>
                <p class="text-muted">Por favor espere</p>
            </div>
        </div>
    `);
}

function realizarBusqueda(query) {
    let resultados = [];
    let solicitudesCompletadas = 0;
    let totalSolicitudes = 0;
    
    // Determinar qué tipos buscar
    const buscarPartes = tipoActivo === 'todo' || tipoActivo === 'partes';
    const buscarServicios = tipoActivo === 'todo' || tipoActivo === 'servicios';
    
    if (buscarPartes) totalSolicitudes++;
    if (buscarServicios) totalSolicitudes++;
    
    function verificarFinalizacion() {
        solicitudesCompletadas++;
        if (solicitudesCompletadas >= totalSolicitudes) {
            mostrarResultadosBusqueda(resultados, query);
        }
    }
    
    // Buscar partes
    if (buscarPartes) {
        $.ajax({
            url: '/admin/ventas/pos/buscar-partes',
            method: 'GET',
            data: {
                query: query,
                categoria_id: selectedCategoriaParteId,
                almacen_id: $('#almacen').val()
            },
            timeout: 10000,
            success: function(response) {
                if (response && Array.isArray(response)) {
                    const partes = response.map(item => ({
                        ...item,
                        tipo: 'parte'
                    }));
                    resultados = resultados.concat(partes);
                }
                verificarFinalizacion();
            },
            error: function(xhr, status, error) {
                console.error("Error al buscar partes:", error);
                verificarFinalizacion();
            }
        });
    }
    
    // Buscar servicios
    if (buscarServicios) {
        $.ajax({
            url: '/admin/ventas/pos/buscar-servicios',
            method: 'GET',
            data: {
                query: query,
                categoria_id: selectedCategoriaServicioId
            },
            timeout: 10000,
            success: function(response) {
                if (response && Array.isArray(response)) {
                    const servicios = response.map(item => ({
                        ...item,
                        tipo: 'servicio'
                    }));
                    resultados = resultados.concat(servicios);
                }
                verificarFinalizacion();
            },
            error: function(xhr, status, error) {
                console.error("Error al buscar servicios:", error);
                verificarFinalizacion();
            }
        });
    }
}

function mostrarResultadosBusqueda(items, query = '') {
    let html = '';
    
    if (!items || items.length === 0) {
        html = mostrarMensajeSinResultados(query);
    } else {
        html = generarHTMLResultados(items);
    }
    
    $('#search-results').html(html);
}

function mostrarMensajeSinResultados(query) {
    const mensaje = query ? 
        `No se encontraron resultados para "${query}"` : 
        'No hay productos disponibles';
        
    return `
        <div class="text-center text-muted p-5">
            <i class="fas fa-box-open fa-4x mb-3 opacity-50"></i>
            <h5>${mensaje}</h5>
            <p>Intente con otros términos de búsqueda o verifique los filtros aplicados</p>
            ${query ? '<button class="btn btn-outline-primary btn-sm" onclick="$(\'#search-items\').val(\'\').trigger(\'input\')">Limpiar búsqueda</button>' : ''}
        </div>
    `;
}

function generarHTMLResultados(items) {
    let html = '';
    
    if (tipoActivo === 'todo') {
        // Separar por tipo
        const partes = items.filter(item => item.tipo === 'parte');
        const servicios = items.filter(item => item.tipo === 'servicio');
        
        if (partes.length > 0) {
            html += '<h6 class="mb-3"><i class="fas fa-cogs me-2 text-info"></i>Partes y Repuestos</h6>';
            html += '<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3 mb-4">';
            partes.forEach(item => {
                html += generarCardItem(item);
            });
            html += '</div>';
        }
        
        if (servicios.length > 0) {
            html += '<h6 class="mb-3"><i class="fas fa-tools me-2 text-success"></i>Servicios</h6>';
            html += '<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">';
            servicios.forEach(item => {
                html += generarCardItem(item);
            });
            html += '</div>';
        }
    } else {
        html += '<div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">';
        items.forEach(item => {
            html += generarCardItem(item);
        });
        html += '</div>';
    }
    
    return html;
}

function generarCardItem(item) {
    const badgeClass = item.tipo === 'parte' ? 'bg-info' : 'bg-success';
    const badgeText = item.tipo === 'parte' ? 'Parte' : 'Servicio';
    const iconoTipo = item.tipo === 'parte' ? 'fas fa-cog' : 'fas fa-tools';
    const simboloMoneda = obtenerSimboloMoneda(item.moneda);
    const precio = parseFloat(item.precio || 0).toFixed(2);
    
    return `
        <div class="col">
            <div class="card h-100 shadow-sm item-card cursor-pointer" 
                 data-id="${item.id}" 
                 data-tipo="${item.tipo}" 
                 data-nombre="${item.nombre || ''}" 
                 data-codigo="${item.codigo || ''}" 
                 data-precio="${item.precio || 0}"
                 data-moneda="${item.moneda || 'SOL'}" 
                 data-unidad="${item.unidad || 'UND'}"
                 data-categoria="${item.categoria || ''}">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="card-title mb-0 flex-grow-1">${item.nombre || 'Sin nombre'}</h6>
                        <span class="badge ${badgeClass} ms-2">${badgeText}</span>
                    </div>
                    <div class="d-flex align-items-center mb-2">
                        <i class="${iconoTipo} text-primary me-2"></i>
                        <span class="price-badge">${simboloMoneda}${precio}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted">
                            <i class="fas fa-barcode me-1"></i>${item.codigo || 'Sin código'}
                        </small>
                        ${item.unidad ? `<small class="text-muted">${item.unidad}</small>` : ''}
                    </div>
                    ${item.categoria ? `<div class="mt-2"><span class="category-badge">${item.categoria}</span></div>` : ''}
                    ${item.tipo === 'parte' && item.stock !== undefined ? 
                        `<div class="mt-2">
                            <small class="badge badge-stock ${item.stock > 0 ? 'bg-success' : 'bg-danger'}">
                                Stock: ${item.stock}
                            </small>
                        </div>` : ''}
                </div>
            </div>
        </div>
    `;
}

function filtrarPorCategoriaParte() {
    selectedCategoriaParteId = $(this).data('id') || '';
    const categoriaTexto = $(this).text();
    $('#filter-categorias-partes .dropdown-toggle').html(`<i class="fas fa-filter me-1"></i>${categoriaTexto}`);
    
    const query = $('#search-items').val().trim();
    if (query) {
        ejecutarBusqueda();
    }
    mostrarFiltrosActivos();
}

function filtrarPorCategoriaServicio() {
    selectedCategoriaServicioId = $(this).data('id') || '';
    const categoriaTexto = $(this).text();
    $('#filter-categorias-servicios .dropdown-toggle').html(`<i class="fas fa-filter me-1"></i>${categoriaTexto}`);
    
    const query = $('#search-items').val().trim();
    if (query) {
        ejecutarBusqueda();
    }
    mostrarFiltrosActivos();
}

function mostrarFiltrosActivos() {
    const hayFiltros = selectedCategoriaParteId || selectedCategoriaServicioId;
    $('#active-filters').toggleClass('d-none', !hayFiltros);
}

// =============================================
// FUNCIONES DE ITEMS
// =============================================

function seleccionarItem() {
    const $card = $(this);
    const itemData = {
        id: $card.data('id') || 'demo-' + Date.now(),
        tipo: $card.data('tipo') || 'parte',
        nombre: $card.data('nombre') || $card.find('.card-title').text() || 'Producto Demo',
        codigo: $card.data('codigo') || 'DEMO-001',
        precio: parseFloat($card.data('precio')) || 100.00,
        moneda: $card.data('moneda') || 'SOL',
        unidad: $card.data('unidad') || 'UND'
    };
    
    abrirModalAgregarItem(itemData);
}

function abrirModalAgregarItem(itemData) {
    if (!itemData.id) {
        mostrarNotificacion('Error: Datos del item incompletos', 'error');
        return;
    }
    
    // Llenar campos del modal
    $('#item-id').val(itemData.id);
    $('#item-tipo').val(itemData.tipo);
    $('#item-nombre').val(itemData.nombre);
    $('#item-codigo').val(itemData.codigo);
    $('#item-precio').val(itemData.precio.toFixed(2));
    
    // Actualizar título del modal
    const titulo = itemData.tipo === 'parte' ? 'Agregar Parte' : 'Agregar Servicio';
    $('#modal-item-title').html(`<i class="fas fa-plus me-2"></i>${titulo}`);
    
    // Configurar símbolo de moneda
    const simboloMoneda = obtenerSimboloMoneda(itemData.moneda);
    $('#span-moneda').text(simboloMoneda);
    
    // Manejar stock para partes
    if (itemData.tipo === 'parte') {
        $('#stock-container').show();
        obtenerStockParte(itemData.id);
    } else {
        $('#stock-container').hide();
    }
    
    // Reiniciar valores
    $('#item-cantidad').val(1);
    $('#item-descuento').val(0);
    $('#descuento-valor').text('0%');
    
    // Calcular resumen inicial
    actualizarResumenModal();
    
    // Mostrar modal
    $('#agregarItemModal').modal('show');
}

function obtenerStockParte(parteId) {
    $('#item-stock').val('Cargando...');
    
    $.ajax({
        url: '/admin/ventas/pos/get-stock-parte',
        method: 'GET',
        data: {
            parte_id: parteId,
            almacen_id: $('#almacen').val()
        },
        success: function(response) {
            const stock = response.stock || 0;
            $('#item-stock').val(stock);
            
            // Validar cantidad según stock
            const cantidad = parseInt($('#item-cantidad').val());
            if (cantidad > stock) {
                $('#item-cantidad').val(Math.max(1, stock));
                actualizarResumenModal();
            }
        },
        error: function(xhr, status, error) {
            console.error("Error al obtener stock:", error);
            $('#item-stock').val('No disponible');
        }
    });
}

function configurarEventosModalItem() {
    $('#form-agregar-item').off('submit').on('submit', agregarItemAVenta);
    $('#item-cantidad, #item-precio, #item-descuento').off('input').on('input', actualizarResumenModal);
    
    $('#agregarItemModal').on('shown.bs.modal', function() {
        actualizarResumenModal();
    });
    
    // Validación de cantidad
    $('#item-cantidad').on('input', function() {
        let cantidad = parseInt($(this).val()) || 1;
        
        // Validar mínimo
        if (cantidad < 1) {
            cantidad = 1;
            $(this).val(cantidad);
        }
        
        // Validar stock para partes
        const tipo = $('#item-tipo').val();
        if (tipo === 'parte') {
            const stock = parseInt($('#item-stock').val()) || 0;
            if (cantidad > stock && !generarRequerimiento) {
                cantidad = stock;
                $(this).val(cantidad);
                mostrarNotificacion('Cantidad ajustada al stock disponible', 'warning');
            }
        }
        
        actualizarResumenModal();
    });
    
    // Validación de precio
    $('#item-precio').on('input', function() {
        let precio = parseFloat($(this).val()) || 0;
        if (precio < 0) {
            precio = 0;
            $(this).val(precio.toFixed(2));
        }
        actualizarResumenModal();
    });
    
    // Actualización de descuento
    $('#item-descuento').on('input', function() {
        const descuento = $(this).val();
        $('#descuento-valor').text(descuento + '%');
        actualizarResumenModal();
    });
}

function agregarItemAVenta(e) {
    e.preventDefault();
    
    const itemData = {
        id: $('#item-id').val(),
        tipo: $('#item-tipo').val(),
        nombre: $('#item-nombre').val(),
        codigo: $('#item-codigo').val(),
        cantidad: parseInt($('#item-cantidad').val()) || 1,
        precio: parseFloat($('#item-precio').val()) || 0,
        descuento: parseFloat($('#item-descuento').val()) || 0
    };
    
    // Validaciones
    if (!validarItemParaAgregar(itemData)) {
        return;
    }
    
    // Verificar si el item ya existe en la venta
    const existeIndex = itemsSeleccionados.findIndex(item => 
        item.id === itemData.id && item.tipo === itemData.tipo
    );
    
    if (existeIndex >= 0) {
        // Actualizar item existente
        itemsSeleccionados[existeIndex].cantidad += itemData.cantidad;
        itemsSeleccionados[existeIndex].total = calcularTotalItem(itemsSeleccionados[existeIndex]);
        mostrarNotificacion(`Cantidad actualizada para "${itemData.nombre}"`, 'success');
    } else {
        // Agregar nuevo item
        itemData.total = calcularTotalItem(itemData);
        itemsSeleccionados.push(itemData);
        mostrarNotificacion(`"${itemData.nombre}" agregado al carrito`, 'success');
    }
    
    // Actualizar UI
    actualizarListaItems();
    calcularTotales();
    verificarEstadoProcesar();
    
    // Cerrar modal
    $('#agregarItemModal').modal('hide');
}

function validarItemParaAgregar(itemData) {
    if (!itemData.id || !itemData.nombre) {
        mostrarNotificacion('Error: Datos del item incompletos', 'error');
        return false;
    }
    
    if (itemData.cantidad <= 0) {
        mostrarNotificacion('La cantidad debe ser mayor a 0', 'error');
        return false;
    }
    
    if (itemData.precio <= 0) {
        mostrarNotificacion('El precio debe ser mayor a 0', 'error');
        return false;
    }
    
    // Validar stock para partes
    if (itemData.tipo === 'parte' && !generarRequerimiento) {
        const stock = parseInt($('#item-stock').val()) || 0;
        if (itemData.cantidad > stock) {
            mostrarNotificacion('La cantidad supera el stock disponible', 'error');
            return false;
        }
    }
    
    return true;
}

function calcularTotalItem(item) {
    const subtotal = item.cantidad * item.precio;
    const descuentoMonto = subtotal * (item.descuento / 100);
    return subtotal - descuentoMonto;
}

function actualizarListaItems() {
    if (itemsSeleccionados.length === 0) {
        $('#items-placeholder').removeClass('d-none');
        $('#items-list').addClass('d-none');
        $('#item-count').text('0');
        return;
    }
    
    $('#items-placeholder').addClass('d-none');
    $('#items-list').removeClass('d-none');
    $('#item-count').text(itemsSeleccionados.length);
    
    let html = '';
    const simboloMoneda = obtenerSimboloMonedaActual();
    
    itemsSeleccionados.forEach((item, index) => {
        html += generarHTMLItemVenta(item, index, simboloMoneda);
    });
    
    $('#items-list').html(html);
}

function generarHTMLItemVenta(item, index, simboloMoneda) {
    const iconoTipo = item.tipo === 'parte' ? 'fas fa-cog text-info' : 'fas fa-tools text-success';
    const subtotal = item.cantidad * item.precio;
    const descuentoMonto = subtotal * (item.descuento / 100);
    
    return `
        <div class="item-row p-3 mb-2 border rounded">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center mb-1">
                        <i class="${iconoTipo} me-2"></i>
                        <h6 class="mb-0">${item.nombre}</h6>
                    </div>
                    <small class="text-muted">Código: ${item.codigo}</small>
                </div>
                <div class="d-flex">
                    <button type="button" class="btn btn-sm btn-outline-primary btn-edit-item me-1" 
                            data-index="${index}" title="Editar">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-remove-item" 
                            data-index="${index}" title="Eliminar">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
            
            <div class="row g-2 small">
                <div class="col-4">
                    <span class="text-muted d-block">Cantidad</span>
                    <span class="fw-bold">${item.cantidad}</span>
                </div>
                <div class="col-4">
                    <span class="text-muted d-block">Precio Unit.</span>
                    <span>${simboloMoneda}${item.precio.toFixed(2)}</span>
                </div>
                <div class="col-4">
                    <span class="text-muted d-block">Total</span>
                    <span class="fw-bold text-primary">${simboloMoneda}${item.total.toFixed(2)}</span>
                </div>
            </div>
            
            ${item.descuento > 0 ? `
                <div class="mt-2">
                    <small class="text-success">
                        <i class="fas fa-tag me-1"></i>
                        Descuento: ${item.descuento}% (-${simboloMoneda}${descuentoMonto.toFixed(2)})
                    </small>
                </div>
            ` : ''}
        </div>
    `;
}

function editarItem() {
    const index = $(this).data('index');
    const item = itemsSeleccionados[index];
    
    if (!item) {
        mostrarNotificacion('Error: Item no encontrado', 'error');
        return;
    }
    
    // Llenar modal con datos del item
    $('#item-id').val(item.id);
    $('#item-tipo').val(item.tipo);
    $('#item-nombre').val(item.nombre);
    $('#item-codigo').val(item.codigo);
    $('#item-cantidad').val(item.cantidad);
    $('#item-precio').val(item.precio.toFixed(2));
    $('#item-descuento').val(item.descuento);
    $('#descuento-valor').text(item.descuento + '%');
    
    // Actualizar título del modal
    const titulo = item.tipo === 'parte' ? 'Editar Parte' : 'Editar Servicio';
    $('#modal-item-title').html(`<i class="fas fa-edit me-2"></i>${titulo}`);
    
    // Configurar moneda
    const simboloMoneda = obtenerSimboloMonedaActual();
    $('#span-moneda').text(simboloMoneda);
    
    // Manejar stock para partes
    if (item.tipo === 'parte') {
        $('#stock-container').show();
        obtenerStockParte(item.id);
    } else {
        $('#stock-container').hide();
    }
    
    // Remover item de la lista temporalmente
    itemsSeleccionados.splice(index, 1);
    actualizarListaItems();
    calcularTotales();
    verificarEstadoProcesar();
    
    // Calcular resumen
    actualizarResumenModal();
    
    // Mostrar modal
    $('#agregarItemModal').modal('show');
}

function removerItem() {
    const index = $(this).data('index');
    const item = itemsSeleccionados[index];
    
    if (!item) {
        mostrarNotificacion('Error: Item no encontrado', 'error');
        return;
    }
    
    if (confirm(`¿Está seguro de eliminar "${item.nombre}" del carrito?`)) {
        itemsSeleccionados.splice(index, 1);
        actualizarListaItems();
        calcularTotales();
        verificarEstadoProcesar();
        mostrarNotificacion('Item eliminado del carrito', 'info');
    }
}

function calcularTotales() {
    if (itemsSeleccionados.length === 0) {
        const simboloMoneda = obtenerSimboloMonedaActual();
        $('#subtotal').text(`${simboloMoneda} 0.00`);
        $('#igv').text(`${simboloMoneda} 0.00`);
        $('#total').text(`${simboloMoneda} 0.00`);
        $('#abono-info').addClass('d-none');
        return;
    }
    
    let subtotal = 0;
    itemsSeleccionados.forEach(item => {
        subtotal += item.total;
    });
    
    const igv = subtotal * 0.18;
    const total = subtotal + igv;
    
    const simboloMoneda = obtenerSimboloMonedaActual();
    $('#subtotal').text(`${simboloMoneda} ${subtotal.toFixed(2)}`);
    $('#igv').text(`${simboloMoneda} ${igv.toFixed(2)}`);
    $('#total').text(`${simboloMoneda} ${total.toFixed(2)}`);
    
    // Calcular información de abono si aplica
    calcularInfoAbono(total, simboloMoneda);
}

function calcularInfoAbono(total, simboloMoneda) {
    if (porcentajeAbono < 100) {
        const abonoMonto = total * (porcentajeAbono / 100);
        const saldoPendiente = total - abonoMonto;
        
        $('#abono-monto').text(`${simboloMoneda} ${abonoMonto.toFixed(2)}`);
        $('#saldo-pendiente').text(`${simboloMoneda} ${saldoPendiente.toFixed(2)}`);
        $('#abono-info').removeClass('d-none');
    } else {
        $('#abono-info').addClass('d-none');
    }
}

// =============================================
// FUNCIONES DE ITEMS POPULARES
// =============================================

function cargarItemsPopulares() {
    $.ajax({
        url: '/admin/ventas/pos/items-populares',
        method: 'GET',
        data: {
            almacen_id: $('#almacen').val()
        },
        success: function(response) {
            if (response && Array.isArray(response) && response.length > 0) {
                mostrarItemsPopulares(response);
            } else {
                mostrarItemsPopularesPorDefecto();
            }
        },
        error: function(xhr, status, error) {
            console.error("Error al cargar items populares:", error);
            mostrarItemsPopularesPorDefecto();
        }
    });
}

function mostrarItemsPopulares(items) {
    let html = '';
    
    items.slice(0, 8).forEach(item => {
        const iconoTipo = item.tipo === 'parte' ? 'fas fa-cog' : 'fas fa-tools';
        const colorIcono = item.tipo === 'parte' ? 'text-info' : 'text-success';
        const simboloMoneda = obtenerSimboloMoneda(item.moneda);
        const precio = parseFloat(item.precio || 0).toFixed(2);
        
        html += `
            <div class="col">
                <div class="card h-100 border-0 shadow-sm popular-item cursor-pointer" 
                     data-id="${item.id}" 
                     data-tipo="${item.tipo}" 
                     data-nombre="${item.nombre}" 
                     data-codigo="${item.codigo}" 
                     data-precio="${item.precio}"
                     data-moneda="${item.moneda}" 
                     data-unidad="${item.unidad || 'UND'}">
                    <div class="card-body text-center p-3">
                        <div class="mb-3">
                            <i class="${iconoTipo} fa-2x ${colorIcono}"></i>
                        </div>
                        <h6 class="card-title mb-2" style="font-size: 0.9rem;">${item.nombre}</h6>
                        <p class="card-text text-primary fw-bold mb-1">${simboloMoneda}${precio}</p>
                        <small class="text-muted">Cód: ${item.codigo}</small>
                    </div>
                </div>
            </div>
        `;
    });
    
    $('#popular-items').html(html);
}

function mostrarItemsPopularesPorDefecto() {
    // Items demo cuando no hay conexión con el backend
    const itemsDemo = [
        {
            id: 'pop-1',
            tipo: 'parte',
            nombre: 'Filtro de Aceite',
            codigo: 'FLT-001',
            precio: 25.50,
            moneda: 'SOL'
        },
        {
            id: 'pop-2',
            tipo: 'parte',
            nombre: 'Pastillas de Freno',
            codigo: 'PAD-002',
            precio: 85.00,
            moneda: 'SOL'
        },
        {
            id: 'pop-3',
            tipo: 'servicio',
            nombre: 'Cambio de Aceite',
            codigo: 'SRV-001',
            precio: 45.00,
            moneda: 'SOL'
        },
        {
            id: 'pop-4',
            tipo: 'servicio',
            nombre: 'Revisión General',
            codigo: 'SRV-002',
            precio: 150.00,
            moneda: 'SOL'
        }
    ];
    
    mostrarItemsPopulares(itemsDemo);
}

// =============================================
// FUNCIONES AUXILIARES
// =============================================

function obtenerSimboloMoneda(moneda) {
    if (!moneda || moneda === 'SOL' || moneda === 'Soles') {
        return 'S/';
    } else if (moneda === 'USD' || moneda === 'Dólares') {
        return 'US$';
    }
    return 'S/';
}

function obtenerSimboloMonedaActual() {
    const monedaSeleccionada = $('#moneda').val();
    return obtenerSimboloMoneda(monedaSeleccionada);
}

function calcularSubtotal() {
    return itemsSeleccionados.reduce((sum, item) => sum + item.total, 0);
}

function calcularIGV() {
    return calcularSubtotal() * 0.18;
}

function calcularTotalVenta() {
    return calcularSubtotal() + calcularIGV();
}

function verificarEstadoProcesar() {
    const tieneCliente = $('#cliente-id').val() !== '';
    const tieneItems = itemsSeleccionados && itemsSeleccionados.length > 0;
    
    $('#btn-procesar').prop('disabled', !(tieneCliente && tieneItems));
}

function mostrarNotificacion(mensaje, tipo = 'info') {
    const toastId = 'toast-' + Date.now();
    const iconos = {
        'success': 'fas fa-check-circle',
        'error': 'fas fa-exclamation-circle',
        'warning': 'fas fa-exclamation-triangle',
        'info': 'fas fa-info-circle'
    };
    
    const colores = {
        'success': 'success',
        'error': 'danger',
        'warning': 'warning',
        'info': 'info'
    };
    
    const toastHtml = `
        <div id="${toastId}" class="toast align-items-center text-white bg-${colores[tipo]} border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="${iconos[tipo]} me-2"></i>
                    ${mensaje}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    `;
    
    if ($('#toast-container').length === 0) {
        $('body').append('<div id="toast-container" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1060;"></div>');
    }
    
    $('#toast-container').append(toastHtml);
    
    const toastElement = document.getElementById(toastId);
    const toast = new bootstrap.Toast(toastElement, {
        autohide: true,
        delay: tipo === 'error' ? 8000 : 5000
    });
    toast.show();
    
    toastElement.addEventListener('hidden.bs.toast', function() {
        $(this).remove();
    });
}

function actualizarReloj() {
    const ahora = new Date();
    const tiempo = ahora.toLocaleTimeString('es-PE', {
        hour: '2-digit',
        minute: '2-digit'
    });
    if ($('#current-time').length) {
        $('#current-time').text(tiempo);
    }
}

function mostrarMensajeInicial() {
    $('#search-results').html(`
        <div class="d-flex justify-content-center align-items-center" style="min-height: 300px;">
            <div class="text-center text-muted">
                <i class="fas fa-search fa-4x mb-3 text-primary opacity-50"></i>
                <h5>Busque productos o servicios</h5>
                <p>Use la barra de búsqueda para encontrar items o navegue por categorías</p>
            </div>
        </div>
    `);
}

// =============================================
// FUNCIONES GLOBALES EXPUESTAS
// =============================================

// Función global para actualizar el resumen del modal
window.actualizarResumenModal = function() {
    const cantidad = parseInt($('#item-cantidad').val()) || 1;
    const precio = parseFloat($('#item-precio').val()) || 0;
    const descuento = parseFloat($('#item-descuento').val()) || 0;
    
    const subtotal = cantidad * precio;
    const descuentoMonto = subtotal * (descuento / 100);
    const total = subtotal - descuentoMonto;
    
    const moneda = $('#span-moneda').text();
    
    $('#modal-subtotal').text(`${moneda} ${subtotal.toFixed(2)}`);
    $('#modal-descuento').text(`${moneda} ${descuentoMonto.toFixed(2)}`);
    $('#modal-total').text(`${moneda} ${total.toFixed(2)}`);
    $('#descuento-valor').text(`${descuento}%`);
};

// Función global para cambiar cantidad desde botones
window.cambiarCantidad = function(delta) {
    const cantidadInput = $('#item-cantidad');
    let cantidad = parseInt(cantidadInput.val()) || 1;
    cantidad = Math.max(1, cantidad + delta);
    
    // Validar stock para partes
    const tipo = $('#item-tipo').val();
    if (tipo === 'parte' && !generarRequerimiento) {
        const stock = parseInt($('#item-stock').val()) || 0;
        if (cantidad > stock) {
            cantidad = stock;
            mostrarNotificacion('Cantidad ajustada al stock disponible', 'warning');
        }
    }
    
    cantidadInput.val(cantidad);
    actualizarResumenModal();
};

// Función global para cargar items populares desde HTML
window.cargarItemsPopulares = function() {
    cargarItemsPopulares();
};

// Función global para recargar clientes recientes
window.cargarClientesRecientes = function() {
    cargarClientesRecientes();
};

// Funciones globales para limpieza
window.limpiarBusqueda = function() {
    $('#search-items').val('').trigger('input');
};

window.aplicarFiltroRapido = function(filtro) {
    $('#search-items').val(filtro).trigger('input');
};

window.mostrarTodosLosProductos = function() {
    $('#search-items').val('');
    $('#btn-todo').trigger('click');
};

});
// =============================================
// CONFIGURACIÓN FINAL Y VALIDACIONES
// =============================================

// Configurar eventos adicionales cuando el DOM esté listo
$(function() {
    // Eventos para el modal de agregar item
    if ($('#item-cantidad').length) {
        $('#item-cantidad').on('input change', function() {
            actualizarResumenModal();
        });
    }
    
    if ($('#item-precio').length) {
        $('#item-precio').on('input change', function() {
            actualizarResumenModal();
        });
    }
    
    if ($('#item-descuento').length) {
        $('#item-descuento').on('input change', function() {
            actualizarResumenModal();
        });
    }
    
    // Actualizar resumen cuando se muestre el modal
    $('#agregarItemModal').on('shown.bs.modal', function() {
        setTimeout(actualizarResumenModal, 100);
    });
    
    // Configurar eventos para limpiar modal al cerrarlo
    $('#agregarItemModal').on('hidden.bs.modal', function() {
        $(this).find('form')[0]?.reset();
        $('#descuento-valor').text('0%');
    });
    
    // Eventos para el modal de cliente
    $('#clienteModal').on('hidden.bs.modal', function() {
        limpiarFormularioCliente();

        // Limpieza automática del modal
        setTimeout(() => {
            $('body').removeClass('modal-open');
            $('body').css({
                'padding-right': '',
                'overflow': ''
            });

            // Remover cualquier focus residual de elementos del modal
            $('.select-cliente-btn').blur();
            $(document.activeElement).blur();

            // Enfocar algo seguro fuera del modal
            $('#search-items').focus();
        }, 100);
    });

    // Función de limpieza general de modales
    window.limpiarModalEstado = function() {
        $('body').removeClass('modal-open');
        $('body').css({
            'padding-right': '',
            'overflow': ''
        });

        // Limpiar cualquier foco problemático
        $('.select-cliente-btn').blur();
        $(document.activeElement).blur();
        $('#search-items').focus();

        console.log('Estado de modales limpiado');
    };
    
    // Focus automático en búsqueda de clientes
    $('#clienteModal').on('shown.bs.modal', function() {
        setTimeout(() => {
            $('#cliente-search').focus();
        }, 300);
    });
    
    // Validar estado del botón procesar al cambiar configuración
    $('#almacen, #moneda, #condicion, #forma-pago').on('change', function() {
        verificarEstadoProcesar();
    });
    
    // Evento para limpiar filtros
    $(document).on('click', '.limpiar-filtros', function() {
        selectedCategoriaParteId = '';
        selectedCategoriaServicioId = '';
        $('#filter-categorias-partes .dropdown-toggle').html('<i class="fas fa-filter me-1"></i>Categorías de Partes');
        $('#filter-categorias-servicios .dropdown-toggle').html('<i class="fas fa-filter me-1"></i>Categorías de Servicios');
        $('#active-filters').addClass('d-none');
        
        const query = $('#search-items').val().trim();
        if (query) {
            ejecutarBusqueda();
        }
    });
    
    // Prevenir envío de formularios con Enter accidental
    $('form').on('keypress', function(e) {
        if (e.which === 13 && e.target.type !== 'submit' && e.target.type !== 'textarea') {
            e.preventDefault();
        }
    });
    
    // Confirmar antes de salir si hay datos sin guardar
    window.addEventListener('beforeunload', function(e) {
        if (itemsSeleccionados.length > 0 || $('#cliente-id').val()) {
            e.preventDefault();
            e.returnValue = '¿Está seguro de salir? Se perderán los datos no guardados.';
            return e.returnValue;
        }
    });
    
    // Restaurar estado del botón procesar después de errores
    $(document).ajaxError(function(event, jqXHR, ajaxSettings, thrownError) {
        if (ajaxSettings.url && ajaxSettings.url.includes('/procesar')) {
            $('#btn-procesar').prop('disabled', false)
                              .html('<i class="fas fa-check-circle me-2"></i>Procesar Venta');
        }
    });
});

// =============================================
// LOGGING Y DEBUG (Solo en desarrollo)
// =============================================

// Función para debugging (remover en producción)
window.debugPOS = function() {
    return {
        itemsSeleccionados: itemsSeleccionados,
        tipoActivo: tipoActivo,
        generarRequerimiento: generarRequerimiento,
        porcentajeAbono: porcentajeAbono,
        selectedCategoriaParteId: selectedCategoriaParteId,
        selectedCategoriaServicioId: selectedCategoriaServicioId,
        clienteId: $('#cliente-id').val(),
        almacenId: $('#almacen').val(),
        moneda: $('#moneda').val()
    };
};

// Validación final del sistema
console.log('POS System: JavaScript cargado correctamente');

// Verificar elementos críticos
const elementosCriticos = [
    '#search-items',
    '#btn-search',
    '#items-container',
    '#cliente-id',
    '#btn-procesar',
    '#popular-items',
    '#almacen',
    '#moneda'
];

elementosCriticos.forEach(selector => {
    if ($(selector).length === 0) {
        console.warn(`POS System: Elemento no encontrado: ${selector}`);
    }
});

// Mensaje de estado del sistema
if (typeof $ !== 'undefined' && typeof bootstrap !== 'undefined') {
    console.log('POS System: Todas las dependencias cargadas correctamente');
} else {
    console.error('POS System: Faltan dependencias (jQuery o Bootstrap)');
}
</script>