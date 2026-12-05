<?php

namespace App\Http\Controllers\Admin\Ventas;

use App\Http\Controllers\Controller;
use App\Models\GuiaEntregaVenta;
use App\Models\DetalleGuiaEntregaVenta;
use App\Models\Cliente;
use App\Models\Venta;
use App\Models\Parte;
use App\Models\Vehiculo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class GuiaEntregaController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $query = GuiaEntregaVenta::with(['cliente', 'venta', 'usuario']);

        // Filtro de búsqueda
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('numero', 'like', "%{$search}%")
                  ->orWhere('transportista', 'like', "%{$search}%")
                  ->orWhere('placa_vehiculo', 'like', "%{$search}%")
                  ->orWhere('conductor', 'like', "%{$search}%")
                  ->orWhereHas('cliente', function ($qc) use ($search) {
                      $qc->where('nombres', 'like', "%{$search}%")
                         ->orWhere('apellido_paterno', 'like', "%{$search}%")
                         ->orWhere('apellido_materno', 'like', "%{$search}%")
                         ->orWhere('razon_social', 'like', "%{$search}%")
                         ->orWhere('documento_identidad', 'like', "%{$search}%");
                  });
            });
        }

        // Filtro de estado
        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        // Filtro de fechas
        if ($request->filled('fecha_desde')) {
            $query->whereDate('fecha', '>=', $request->fecha_desde);
        }
        if ($request->filled('fecha_hasta')) {
            $query->whereDate('fecha', '<=', $request->fecha_hasta);
        }

        $guias = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        // Resumen estadístico
        $totalGuias = GuiaEntregaVenta::count();
        $totalPendientes = GuiaEntregaVenta::where('estado', 'pendiente')->count();
        $totalEnTransito = GuiaEntregaVenta::where('estado', 'en_transito')->count();
        $totalEntregadas = GuiaEntregaVenta::where('estado', 'entregado')->count();

        return view('admin.ventas.ventas.guias-entrega.index', compact(
            'guias',
            'totalGuias',
            'totalPendientes',
            'totalEnTransito',
            'totalEntregadas'
        ));
    }

    public function create(Request $request)
    {
        $clientes = Cliente::orderBy('apellido_paterno')->orderBy('razon_social')->get();
        $ventas = Venta::with('cliente')->orderBy('created_at', 'desc')->take(50)->get();
        $partes = Parte::select('id', 'codigo', 'nombre', 'precio_venta')->orderBy('nombre')->get();
        $vehiculos = Vehiculo::select('id', 'nro_placa', 'color', 'serie_vim')->orderBy('id', 'desc')->get();

        $ventaSeleccionada = null;
        if ($request->filled('venta_id')) {
            $ventaSeleccionada = Venta::with(['cliente', 'detalles.parte', 'detalles.vehiculo'])->find($request->venta_id);
        }

        return view('admin.ventas.ventas.guias-entrega.create', compact(
            'clientes',
            'ventas',
            'partes',
            'vehiculos',
            'ventaSeleccionada'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'cliente_id' => 'required|exists:clientes,id',
            'fecha' => 'required|date',
            'venta_id' => 'nullable|exists:ventas,id',
            'motivo_traslado' => 'required|string|max:100',
            'punto_partida' => 'nullable|string|max:255',
            'punto_llegada' => 'nullable|string|max:255',
            'transportista' => 'nullable|string|max:255',
            'placa_vehiculo' => 'nullable|string|max:30',
            'conductor' => 'nullable|string|max:255',
            'dni_conductor' => 'nullable|string|max:20',
            'observaciones' => 'nullable|string',
            'productos' => 'required|array|min:1',
            'productos.*.nombre' => 'required|string|max:255',
            'productos.*.cantidad' => 'required|numeric|min:0.01',
            'productos.*.precio' => 'nullable|numeric|min:0'
        ]);

        DB::beginTransaction();
        try {
            $guia = GuiaEntregaVenta::create([
                'numero' => GuiaEntregaVenta::generarNumero(),
                'fecha' => $request->fecha,
                'venta_id' => $request->venta_id,
                'cliente_id' => $request->cliente_id,
                'transportista' => $request->transportista,
                'placa_vehiculo' => $request->placa_vehiculo,
                'conductor' => $request->conductor,
                'dni_conductor' => $request->dni_conductor,
                'punto_partida' => $request->punto_partida,
                'punto_llegada' => $request->punto_llegada,
                'motivo_traslado' => $request->motivo_traslado,
                'observaciones' => $request->observaciones,
                'estado' => 'pendiente',
                'usuario_id' => Auth::id(),
                'total' => 0.00
            ]);

            $total = 0;
            foreach ($request->productos as $prod) {
                $cantidad = floatval($prod['cantidad']);
                $precio = floatval($prod['precio'] ?? 0);
                $subtotal = $cantidad * $precio;
                $total += $subtotal;

                DetalleGuiaEntregaVenta::create([
                    'guia_entrega_venta_id' => $guia->id,
                    'producto_id' => $prod['id'] ?? null,
                    'tipo_producto' => $prod['tipo'] ?? 'parte',
                    'codigo_producto' => $prod['codigo'] ?? 'S/C',
                    'nombre_producto' => $prod['nombre'],
                    'unidad_medida' => $prod['unidad'] ?? 'UND',
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'subtotal' => $subtotal,
                    'observaciones_detalle' => $prod['observaciones'] ?? null
                ]);
            }

            $guia->update(['total' => $total]);

            DB::commit();

            return redirect()->route('admin.ventas.ventas.guias-entrega.show', $guia->id)
                ->with('success', 'Guía de entrega de venta N° ' . $guia->numero . ' creada correctamente.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error al crear la guía de entrega: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $guia = GuiaEntregaVenta::with(['cliente', 'venta', 'usuario', 'detalles'])->findOrFail($id);
        return view('admin.ventas.ventas.guias-entrega.show', compact('guia'));
    }

    public function edit($id)
    {
        $guia = GuiaEntregaVenta::with(['cliente', 'detalles'])->findOrFail($id);

        if ($guia->estado === 'anulado') {
            return redirect()->route('admin.ventas.ventas.guias-entrega.show', $id)
                ->with('error', 'No se puede editar una guía anulada.');
        }

        $clientes = Cliente::orderBy('apellido_paterno')->orderBy('razon_social')->get();
        $ventas = Venta::orderBy('created_at', 'desc')->take(50)->get();
        $partes = Parte::select('id', 'codigo', 'nombre', 'precio_venta')->orderBy('nombre')->get();
        $vehiculos = Vehiculo::select('id', 'nro_placa', 'color', 'serie_vim')->orderBy('id', 'desc')->get();

        return view('admin.ventas.ventas.guias-entrega.edit', compact('guia', 'clientes', 'ventas', 'partes', 'vehiculos'));
    }

    public function update(Request $request, $id)
    {
        $guia = GuiaEntregaVenta::findOrFail($id);

        if ($guia->estado === 'anulado') {
            return redirect()->route('admin.ventas.ventas.guias-entrega.show', $id)
                ->with('error', 'No se puede editar una guía anulada.');
        }

        $request->validate([
            'cliente_id' => 'required|exists:clientes,id',
            'fecha' => 'required|date',
            'motivo_traslado' => 'required|string|max:100',
            'punto_partida' => 'nullable|string|max:255',
            'punto_llegada' => 'nullable|string|max:255',
            'transportista' => 'nullable|string|max:255',
            'placa_vehiculo' => 'nullable|string|max:30',
            'conductor' => 'nullable|string|max:255',
            'dni_conductor' => 'nullable|string|max:20',
            'estado' => 'required|in:pendiente,en_transito,entregado,anulado',
            'observaciones' => 'nullable|string',
            'productos' => 'required|array|min:1',
            'productos.*.nombre' => 'required|string|max:255',
            'productos.*.cantidad' => 'required|numeric|min:0.01'
        ]);

        DB::beginTransaction();
        try {
            $dataToUpdate = [
                'cliente_id' => $request->cliente_id,
                'fecha' => $request->fecha,
                'venta_id' => $request->venta_id,
                'motivo_traslado' => $request->motivo_traslado,
                'punto_partida' => $request->punto_partida,
                'punto_llegada' => $request->punto_llegada,
                'transportista' => $request->transportista,
                'placa_vehiculo' => $request->placa_vehiculo,
                'conductor' => $request->conductor,
                'dni_conductor' => $request->dni_conductor,
                'estado' => $request->estado,
                'observaciones' => $request->observaciones,
            ];

            if ($request->estado === 'entregado' && empty($guia->fecha_entrega)) {
                $dataToUpdate['fecha_entrega'] = now();
                $dataToUpdate['recibido_por'] = $request->recibido_por ?? 'Cliente';
            }

            $guia->update($dataToUpdate);

            // Reemplazar detalles
            $guia->detalles()->delete();

            $total = 0;
            foreach ($request->productos as $prod) {
                $cantidad = floatval($prod['cantidad']);
                $precio = floatval($prod['precio'] ?? 0);
                $subtotal = $cantidad * $precio;
                $total += $subtotal;

                DetalleGuiaEntregaVenta::create([
                    'guia_entrega_venta_id' => $guia->id,
                    'producto_id' => $prod['id'] ?? null,
                    'tipo_producto' => $prod['tipo'] ?? 'parte',
                    'codigo_producto' => $prod['codigo'] ?? 'S/C',
                    'nombre_producto' => $prod['nombre'],
                    'unidad_medida' => $prod['unidad'] ?? 'UND',
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'subtotal' => $subtotal,
                    'observaciones_detalle' => $prod['observaciones'] ?? null
                ]);
            }

            $guia->update(['total' => $total]);

            DB::commit();

            return redirect()->route('admin.ventas.ventas.guias-entrega.show', $guia->id)
                ->with('success', 'Guía de entrega actualizada correctamente.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error al actualizar la guía: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $guia = GuiaEntregaVenta::findOrFail($id);

        try {
            $numero = $guia->numero;
            $guia->delete();

            return redirect()->route('admin.ventas.ventas.guias-entrega.index')
                ->with('success', "Guía de entrega {$numero} eliminada correctamente.");
        } catch (\Exception $e) {
            return redirect()->route('admin.ventas.ventas.guias-entrega.index')
                ->with('error', 'Error al eliminar la guía: ' . $e->getMessage());
        }
    }

    public function cambiarEstado(Request $request, $id)
    {
        $guia = GuiaEntregaVenta::findOrFail($id);
        $request->validate(['estado' => 'required|in:pendiente,en_transito,entregado,anulado']);

        $updates = ['estado' => $request->estado];
        if ($request->estado === 'entregado') {
            $updates['fecha_entrega'] = now();
            if ($request->filled('recibido_por')) {
                $updates['recibido_por'] = $request->recibido_por;
            }
        }

        $guia->update($updates);

        return redirect()->route('admin.ventas.ventas.guias-entrega.show', $id)
            ->with('success', 'Estado de la guía actualizado a ' . ucfirst(str_replace('_', ' ', $request->estado)) . '.');
    }
}

