<?php

namespace App\Http\Controllers\Admin\Ventas;

use App\Http\Controllers\Controller;
use App\Models\ValeDevolucionVenta;
use App\Models\DetalleValeDevolucionVenta;
use App\Models\Cliente;
use App\Models\Venta;
use App\Models\Parte;
use App\Models\Vehiculo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ValesDevolucionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $query = ValeDevolucionVenta::with(['cliente', 'venta', 'usuario', 'aprobadoPor']);

        // Búsqueda
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('numero', 'like', "%{$search}%")
                  ->orWhere('motivo', 'like', "%{$search}%")
                  ->orWhereHas('cliente', function ($qc) use ($search) {
                      $qc->where('nombres', 'like', "%{$search}%")
                         ->orWhere('apellido_paterno', 'like', "%{$search}%")
                         ->orWhere('apellido_materno', 'like', "%{$search}%")
                         ->orWhere('razon_social', 'like', "%{$search}%")
                         ->orWhere('documento_identidad', 'like', "%{$search}%");
                  });
            });
        }

        // Filtro estado
        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        // Filtro tipo reembolso
        if ($request->filled('tipo_reembolso')) {
            $query->where('tipo_reembolso', $request->tipo_reembolso);
        }

        // Filtro fecha
        if ($request->filled('fecha_desde')) {
            $query->whereDate('fecha', '>=', $request->fecha_desde);
        }
        if ($request->filled('fecha_hasta')) {
            $query->whereDate('fecha', '<=', $request->fecha_hasta);
        }

        $vales = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        // Estadísticas
        $totalVales = ValeDevolucionVenta::count();
        $totalPendientes = ValeDevolucionVenta::where('estado', 'pendiente')->count();
        $totalAprobados = ValeDevolucionVenta::where('estado', 'aprobado')->count();
        $montoTotalDevoluciones = ValeDevolucionVenta::whereIn('estado', ['aprobado', 'procesado'])->sum('total');

        return view('admin.ventas.ventas.vales-devolucion.index', compact(
            'vales',
            'totalVales',
            'totalPendientes',
            'totalAprobados',
            'montoTotalDevoluciones'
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

        return view('admin.ventas.ventas.vales-devolucion.create', compact(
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
            'motivo' => 'required|string|max:255',
            'tipo_reembolso' => 'required|in:nota_credito,devolucion_dinero,cambio_producto',
            'venta_id' => 'nullable|exists:ventas,id',
            'observaciones' => 'nullable|string',
            'productos' => 'required|array|min:1',
            'productos.*.nombre' => 'required|string|max:255',
            'productos.*.cantidad' => 'required|numeric|min:0.01',
            'productos.*.precio' => 'required|numeric|min:0'
        ]);

        DB::beginTransaction();
        try {
            $vale = ValeDevolucionVenta::create([
                'numero' => ValeDevolucionVenta::generarNumero(),
                'fecha' => $request->fecha,
                'venta_id' => $request->venta_id,
                'cliente_id' => $request->cliente_id,
                'motivo' => $request->motivo,
                'tipo_reembolso' => $request->tipo_reembolso,
                'observaciones' => $request->observaciones,
                'estado' => 'pendiente',
                'usuario_id' => Auth::id(),
                'total' => 0.00
            ]);

            $total = 0;
            foreach ($request->productos as $prod) {
                $cantidad = floatval($prod['cantidad']);
                $precio = floatval($prod['precio']);
                $subtotal = $cantidad * $precio;
                $total += $subtotal;

                DetalleValeDevolucionVenta::create([
                    'vale_devolucion_venta_id' => $vale->id,
                    'producto_id' => $prod['id'] ?? null,
                    'tipo_producto' => $prod['tipo'] ?? 'parte',
                    'codigo_producto' => $prod['codigo'] ?? 'S/C',
                    'nombre_producto' => $prod['nombre'],
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'subtotal' => $subtotal,
                    'estado_producto' => $prod['estado_producto'] ?? 'buen_estado',
                    'motivo_detalle' => $prod['motivo_detalle'] ?? null,
                    'observaciones_detalle' => $prod['observaciones'] ?? null
                ]);
            }

            $vale->update(['total' => $total]);

            DB::commit();

            return redirect()->route('admin.ventas.ventas.vales-devolucion.show', $vale->id)
                ->with('success', 'Vale de devolución N° ' . $vale->numero . ' registrado con éxito.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error al registrar el vale de devolución: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $vale = ValeDevolucionVenta::with(['cliente', 'venta', 'usuario', 'aprobadoPor', 'detalles'])->findOrFail($id);
        return view('admin.ventas.ventas.vales-devolucion.show', compact('vale'));
    }

    public function edit($id)
    {
        $vale = ValeDevolucionVenta::with(['cliente', 'detalles'])->findOrFail($id);

        if ($vale->estado !== 'pendiente') {
            return redirect()->route('admin.ventas.ventas.vales-devolucion.show', $id)
                ->with('error', 'Solo se pueden editar vales en estado pendiente.');
        }

        $clientes = Cliente::orderBy('apellido_paterno')->orderBy('razon_social')->get();
        $ventas = Venta::orderBy('created_at', 'desc')->take(50)->get();
        $partes = Parte::select('id', 'codigo', 'nombre', 'precio_venta')->orderBy('nombre')->get();
        $vehiculos = Vehiculo::select('id', 'nro_placa', 'color', 'serie_vim')->orderBy('id', 'desc')->get();

        return view('admin.ventas.ventas.vales-devolucion.edit', compact('vale', 'clientes', 'ventas', 'partes', 'vehiculos'));
    }

    public function update(Request $request, $id)
    {
        $vale = ValeDevolucionVenta::findOrFail($id);

        if ($vale->estado !== 'pendiente') {
            return redirect()->route('admin.ventas.ventas.vales-devolucion.show', $id)
                ->with('error', 'Solo se pueden editar vales en estado pendiente.');
        }

        $request->validate([
            'cliente_id' => 'required|exists:clientes,id',
            'fecha' => 'required|date',
            'motivo' => 'required|string|max:255',
            'tipo_reembolso' => 'required|in:nota_credito,devolucion_dinero,cambio_producto',
            'observaciones' => 'nullable|string',
            'productos' => 'required|array|min:1',
            'productos.*.nombre' => 'required|string|max:255',
            'productos.*.cantidad' => 'required|numeric|min:0.01',
            'productos.*.precio' => 'required|numeric|min:0'
        ]);

        DB::beginTransaction();
        try {
            $vale->update([
                'cliente_id' => $request->cliente_id,
                'fecha' => $request->fecha,
                'venta_id' => $request->venta_id,
                'motivo' => $request->motivo,
                'tipo_reembolso' => $request->tipo_reembolso,
                'observaciones' => $request->observaciones,
            ]);

            $vale->detalles()->delete();

            $total = 0;
            foreach ($request->productos as $prod) {
                $cantidad = floatval($prod['cantidad']);
                $precio = floatval($prod['precio']);
                $subtotal = $cantidad * $precio;
                $total += $subtotal;

                DetalleValeDevolucionVenta::create([
                    'vale_devolucion_venta_id' => $vale->id,
                    'producto_id' => $prod['id'] ?? null,
                    'tipo_producto' => $prod['tipo'] ?? 'parte',
                    'codigo_producto' => $prod['codigo'] ?? 'S/C',
                    'nombre_producto' => $prod['nombre'],
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'subtotal' => $subtotal,
                    'estado_producto' => $prod['estado_producto'] ?? 'buen_estado',
                    'motivo_detalle' => $prod['motivo_detalle'] ?? null,
                    'observaciones_detalle' => $prod['observaciones'] ?? null
                ]);
            }

            $vale->update(['total' => $total]);

            DB::commit();

            return redirect()->route('admin.ventas.ventas.vales-devolucion.show', $vale->id)
                ->with('success', 'Vale de devolución actualizado con éxito.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error al actualizar el vale: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $vale = ValeDevolucionVenta::findOrFail($id);

        if ($vale->estado === 'procesado') {
            return redirect()->route('admin.ventas.ventas.vales-devolucion.index')
                ->with('error', 'No se puede eliminar un vale que ya ha sido procesado.');
        }

        try {
            $numero = $vale->numero;
            $vale->delete();

            return redirect()->route('admin.ventas.ventas.vales-devolucion.index')
                ->with('success', "Vale de devolución {$numero} eliminado correctamente.");
        } catch (\Exception $e) {
            return redirect()->route('admin.ventas.ventas.vales-devolucion.index')
                ->with('error', 'Error al eliminar el vale: ' . $e->getMessage());
        }
    }

    public function cambiarEstado(Request $request, $id)
    {
        $vale = ValeDevolucionVenta::findOrFail($id);
        $request->validate(['estado' => 'required|in:pendiente,aprobado,rechazado,procesado']);

        $updates = ['estado' => $request->estado];
        if ($request->estado === 'aprobado' && empty($vale->aprobado_por)) {
            $updates['aprobado_por'] = Auth::id();
            $updates['fecha_aprobacion'] = now();
        }

        $vale->update($updates);

        return redirect()->route('admin.ventas.ventas.vales-devolucion.show', $id)
            ->with('success', 'Estado del vale actualizado a ' . ucfirst($request->estado) . '.');
    }
}

