<?php

namespace App\Http\Controllers\Admin\Ventas;

use App\Http\Controllers\Controller;
use App\Models\RecepcionVenta;
use App\Models\DetalleRecepcionVenta;
use App\Models\Cliente;
use App\Models\Venta;
use App\Models\Parte;
use App\Models\Vehiculo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class RecepcionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $query = RecepcionVenta::with(['cliente', 'venta', 'recibidoPor']);

        // Búsqueda
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('codigo', 'like', "%{$search}%")
                  ->orWhere('firma_o_documento', 'like', "%{$search}%")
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

        // Filtro tipo recepción
        if ($request->filled('tipo_recepcion')) {
            $query->where('tipo_recepcion', $request->tipo_recepcion);
        }

        // Filtro fechas
        if ($request->filled('fecha_desde')) {
            $query->whereDate('fecha_recepcion', '>=', $request->fecha_desde);
        }
        if ($request->filled('fecha_hasta')) {
            $query->whereDate('fecha_recepcion', '<=', $request->fecha_hasta);
        }

        $recepciones = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        // Estadísticas
        $totalRecepciones = RecepcionVenta::count();
        $totalRecibidas = RecepcionVenta::where('estado', 'recibido')->count();
        $totalEnRevision = RecepcionVenta::where('estado', 'en_revision')->count();
        $totalAprobadas = RecepcionVenta::where('estado', 'aprobado')->count();

        return view('admin.ventas.ventas.recepcion.index', compact(
            'recepciones',
            'totalRecepciones',
            'totalRecibidas',
            'totalEnRevision',
            'totalAprobadas'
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

        return view('admin.ventas.ventas.recepcion.create', compact(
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
            'fecha_recepcion' => 'required|date',
            'tipo_recepcion' => 'required|in:entrega_conforme,retorno_garantia,recepcion_taller,devolucion',
            'venta_id' => 'nullable|exists:ventas,id',
            'observaciones' => 'nullable|string',
            'firma_o_documento' => 'nullable|string|max:255',
            'productos' => 'required|array|min:1',
            'productos.*.nombre' => 'required|string|max:255',
            'productos.*.cantidad_recibida' => 'required|numeric|min:0'
        ]);

        DB::beginTransaction();
        try {
            $recepcion = RecepcionVenta::create([
                'codigo' => RecepcionVenta::generarCodigo(),
                'fecha_recepcion' => $request->fecha_recepcion,
                'venta_id' => $request->venta_id,
                'cliente_id' => $request->cliente_id,
                'tipo_recepcion' => $request->tipo_recepcion,
                'estado' => $request->estado ?? 'recibido',
                'observaciones' => $request->observaciones,
                'recibido_por' => Auth::id(),
                'conformidad_cliente' => $request->has('conformidad_cliente') ? true : false,
                'firma_o_documento' => $request->firma_o_documento
            ]);

            foreach ($request->productos as $prod) {
                DetalleRecepcionVenta::create([
                    'recepcion_venta_id' => $recepcion->id,
                    'producto_id' => $prod['id'] ?? null,
                    'tipo_producto' => $prod['tipo'] ?? 'parte',
                    'codigo_producto' => $prod['codigo'] ?? 'S/C',
                    'nombre_producto' => $prod['nombre'],
                    'cantidad_esperada' => floatval($prod['cantidad_esperada'] ?? $prod['cantidad_recibida']),
                    'cantidad_recibida' => floatval($prod['cantidad_recibida']),
                    'estado_conformidad' => $prod['estado_conformidad'] ?? 'conforme',
                    'observaciones_item' => $prod['observaciones'] ?? null
                ]);
            }

            DB::commit();

            return redirect()->route('admin.ventas.ventas.recepcion.show', $recepcion->id)
                ->with('success', 'Acta de recepción N° ' . $recepcion->codigo . ' registrada con éxito.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error al registrar la recepción: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $recepcion = RecepcionVenta::with(['cliente', 'venta', 'recibidoPor', 'detalles'])->findOrFail($id);
        return view('admin.ventas.ventas.recepcion.show', compact('recepcion'));
    }

    public function edit($id)
    {
        $recepcion = RecepcionVenta::with(['cliente', 'detalles'])->findOrFail($id);

        if ($recepcion->estado === 'anulado') {
            return redirect()->route('admin.ventas.ventas.recepcion.show', $id)
                ->with('error', 'No se puede editar una recepción anulada.');
        }

        $clientes = Cliente::orderBy('apellido_paterno')->orderBy('razon_social')->get();
        $ventas = Venta::orderBy('created_at', 'desc')->take(50)->get();
        $partes = Parte::select('id', 'codigo', 'nombre', 'precio_venta')->orderBy('nombre')->get();
        $vehiculos = Vehiculo::select('id', 'nro_placa', 'color', 'serie_vim')->orderBy('id', 'desc')->get();

        return view('admin.ventas.ventas.recepcion.edit', compact('recepcion', 'clientes', 'ventas', 'partes', 'vehiculos'));
    }

    public function update(Request $request, $id)
    {
        $recepcion = RecepcionVenta::findOrFail($id);

        if ($recepcion->estado === 'anulado') {
            return redirect()->route('admin.ventas.ventas.recepcion.show', $id)
                ->with('error', 'No se puede editar una recepción anulada.');
        }

        $request->validate([
            'cliente_id' => 'required|exists:clientes,id',
            'fecha_recepcion' => 'required|date',
            'tipo_recepcion' => 'required|in:entrega_conforme,retorno_garantia,recepcion_taller,devolucion',
            'estado' => 'required|in:recibido,en_revision,aprobado,observado,anulado',
            'observaciones' => 'nullable|string',
            'firma_o_documento' => 'nullable|string|max:255',
            'productos' => 'required|array|min:1',
            'productos.*.nombre' => 'required|string|max:255',
            'productos.*.cantidad_recibida' => 'required|numeric|min:0'
        ]);

        DB::beginTransaction();
        try {
            $recepcion->update([
                'cliente_id' => $request->cliente_id,
                'fecha_recepcion' => $request->fecha_recepcion,
                'venta_id' => $request->venta_id,
                'tipo_recepcion' => $request->tipo_recepcion,
                'estado' => $request->estado,
                'observaciones' => $request->observaciones,
                'conformidad_cliente' => $request->has('conformidad_cliente') ? true : false,
                'firma_o_documento' => $request->firma_o_documento
            ]);

            $recepcion->detalles()->delete();

            foreach ($request->productos as $prod) {
                DetalleRecepcionVenta::create([
                    'recepcion_venta_id' => $recepcion->id,
                    'producto_id' => $prod['id'] ?? null,
                    'tipo_producto' => $prod['tipo'] ?? 'parte',
                    'codigo_producto' => $prod['codigo'] ?? 'S/C',
                    'nombre_producto' => $prod['nombre'],
                    'cantidad_esperada' => floatval($prod['cantidad_esperada'] ?? $prod['cantidad_recibida']),
                    'cantidad_recibida' => floatval($prod['cantidad_recibida']),
                    'estado_conformidad' => $prod['estado_conformidad'] ?? 'conforme',
                    'observaciones_item' => $prod['observaciones'] ?? null
                ]);
            }

            DB::commit();

            return redirect()->route('admin.ventas.ventas.recepcion.show', $recepcion->id)
                ->with('success', 'Recepción actualizada con éxito.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error al actualizar la recepción: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $recepcion = RecepcionVenta::findOrFail($id);

        try {
            $codigo = $recepcion->codigo;
            $recepcion->delete();

            return redirect()->route('admin.ventas.ventas.recepcion.index')
                ->with('success', "Acta de recepción {$codigo} eliminada correctamente.");
        } catch (\Exception $e) {
            return redirect()->route('admin.ventas.ventas.recepcion.index')
                ->with('error', 'Error al eliminar la recepción: ' . $e->getMessage());
        }
    }

    public function cambiarEstado(Request $request, $id)
    {
        $recepcion = RecepcionVenta::findOrFail($id);
        $request->validate(['estado' => 'required|in:recibido,en_revision,aprobado,observado,anulado']);

        $recepcion->update(['estado' => $request->estado]);

        return redirect()->route('admin.ventas.ventas.recepcion.show', $id)
            ->with('success', 'Estado de la recepción actualizado a ' . ucfirst(str_replace('_', ' ', $request->estado)) . '.');
    }
}

