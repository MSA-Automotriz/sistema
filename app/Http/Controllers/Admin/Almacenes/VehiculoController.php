<?php

namespace App\Http\Controllers\Admin\Almacenes;

use App\Http\Controllers\Controller;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\Version;
use App\Models\AnioModelo;
use App\Models\Vehiculo;
use App\Models\Color;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VehiculoController extends Controller
{
    // Vista principal con pestañas
    public function vehiculosIndex(Request $request)
    {
        $Vehiculos = Vehiculo::with(['marca', 'modelo', 'version', 'anioModelo'])->paginate(10);
        $marcas = Marca::paginate(10);
        $modelos = Modelo::paginate(10);
        $versiones = Version::paginate(10);
        $aniosModelo = AnioModelo::paginate(10);
        $colores = Color::paginate(10);

        $marcasStock = auth()->user()->marcasPermitidas();
        $tiposStock = \App\Models\VehiculoStock::tiposDisponibles();
        $primeraMarca = array_key_first($marcasStock) ?? 'CHEVROLET';
        $marcaSeleccionada = $request->get('marca', $primeraMarca);
        if (!array_key_exists($marcaSeleccionada, $marcasStock)) {
            $marcaSeleccionada = $primeraMarca;
        }
        $tipoSeleccionado = $request->get('tipo', 'inventario');
        $tabActivo = $request->get('tab', 'catalogo');

        $baseStock = \App\Models\VehiculoStock::where('marca_clave', $marcaSeleccionada)
            ->where('tipo_plantilla', $tipoSeleccionado);

        $hojasInfo = (clone $baseStock)
            ->select('hoja_mes', 'anio_hoja', 'mes_hoja')
            ->distinct()
            ->get();

        $aniosStock = $hojasInfo->map(function ($row) {
            return $row->anio_hoja ?: \App\Models\VehiculoStock::extraerAnioDeHoja($row->hoja_mes);
        })->filter()->unique()->sortDesc()->values();

        $mesesOrden = \App\Models\VehiculoStock::mesesOrden();
        $mesesPresentes = $hojasInfo->map(function ($row) {
            return $row->mes_hoja ?: \App\Models\VehiculoStock::extraerMesDeHoja($row->hoja_mes);
        })->filter()->unique();

        $mesesStock = collect($mesesOrden)->filter(function ($mes) use ($mesesPresentes) {
            return $mesesPresentes->contains($mes);
        })->values();

        $anioSeleccionado = $request->get('anio_stock', '');
        $mesSeleccionado = $request->get('mes_stock', '');

        $stockQuery = clone $baseStock;

        if ($request->filled('anio_stock')) {
            $anioFiltro = (int) $request->anio_stock;
            $stockQuery->where(function ($q) use ($anioFiltro) {
                $q->where('anio_hoja', $anioFiltro)
                  ->orWhere(function ($q2) use ($anioFiltro) {
                      $q2->whereNull('anio_hoja')
                         ->where('hoja_mes', 'like', '%' . $anioFiltro . '%');
                  });
            });
        }
        if ($request->filled('mes_stock')) {
            $mesFiltro = strtoupper(trim($request->mes_stock));
            $stockQuery->where(function ($q) use ($mesFiltro) {
                $q->where('mes_hoja', $mesFiltro)
                  ->orWhere(function ($q2) use ($mesFiltro) {
                      $q2->whereNull('mes_hoja')
                         ->where(function ($q3) use ($mesFiltro) {
                             $q3->where('hoja_mes', 'like', '%' . $mesFiltro . '%');
                             if ($mesFiltro === 'SEPTIEMBRE') {
                                 $q3->orWhere('hoja_mes', 'like', '%SETIEMBRE%');
                             }
                         });
                  });
            });
        }

        if ($request->filled('search_stock')) {
            $s = $request->search_stock;
            $stockQuery->where(function ($q) use ($s) {
                $q->where('vin', 'like', "%{$s}%")
                  ->orWhere('nro_motor', 'like', "%{$s}%")
                  ->orWhere('modelo', 'like', "%{$s}%")
                  ->orWhere('marca_texto', 'like', "%{$s}%")
                  ->orWhere('nombre_cliente', 'like', "%{$s}%")
                  ->orWhere('numero_placa', 'like', "%{$s}%")
                  ->orWhere('asesor', 'like', "%{$s}%")
                  ->orWhere('dua', 'like', "%{$s}%")
                  ->orWhere('nro_factura_compra', 'like', "%{$s}%")
                  ->orWhere('nro_factura_venta', 'like', "%{$s}%")
                  ->orWhere('ubicacion', 'like', "%{$s}%");
            });
        }
        if ($request->filled('status_stock')) {
            $stockQuery->where('status_unidad', $request->status_stock);
        }

        $stockItems = $stockQuery->orderBy('id', 'desc')->paginate(25, ['*'], 'stock_page')->withQueryString();

        return view('admin.productos-servicios.vehiculos.pestanas', compact(
            'Vehiculos', 'marcas', 'modelos', 'versiones', 'aniosModelo', 'colores',
            'marcasStock', 'tiposStock', 'marcaSeleccionada', 'tipoSeleccionado', 'tabActivo', 'stockItems',
            'aniosStock', 'anioSeleccionado', 'mesesStock', 'mesSeleccionado'
        ));
    }

    // CRUD para Vehículos Catálogo (dentro de la pestaña)
    public function index()
    {
        $Vehiculos = Vehiculo::with(['marca', 'modelo', 'version', 'anioModelo'])->paginate(10);

        return view('admin.productos-servicios.vehiculos.caracteristicas.vehiculo.index', compact('Vehiculos'));
    }

    public function create()
    {
        $marcas = Marca::all();
        $modelos = Modelo::all();
        $versiones = Version::all();
        $aniosModelo = AnioModelo::all();

        return view('admin.productos-servicios.vehiculos.caracteristicas.vehiculo.create', compact(
            'marcas', 'modelos', 'versiones', 'aniosModelo'
        ));
    }

    public function store(Request $request)
    {
        // Validación
        $request->validate([
            'marca_id' => 'required|exists:marcas,id',
            'modelo_id' => 'required|exists:modelos,id',
            'version_id' => 'required|exists:versiones,id',
            'anio_modelo_id' => 'required|exists:anios_modelo,id',
            'fotografia' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);
    
        $data = $request->only(['marca_id', 'modelo_id', 'version_id', 'anio_modelo_id']);
    
        // Manejar la subida de archivo
        if ($request->hasFile('fotografia')) {
            $file = $request->file('fotografia');
            
            // Verifica si el archivo es válido
            if ($file->isValid()) {
                $path = $file->store('vehiculos', 'public');
                $data['fotografia'] = $path;
            } else {
                return back()->with('error', 'El archivo de imagen no es válido.');
            }
        }
    
        Vehiculo::create($data);
    
        return redirect()->route('admin.productos-servicios.vehiculos.index')
                        ->with('success', 'Vehículo catálogo creado exitosamente.');
    }

    public function edit(Vehiculo $Vehiculo)
    {
        $marcas = Marca::all();
        $modelos = Modelo::all();
        $versiones = Version::all();
        $aniosModelo = AnioModelo::all();

        return view('admin.productos-servicios.vehiculos.caracteristicas.vehiculo.edit', compact(
            'Vehiculo', 'marcas', 'modelos', 'versiones', 'aniosModelo'
        ));
    }

    public function update(Request $request, Vehiculo $Vehiculo)
    {
        // Validación
        $request->validate([
            'marca_id' => 'required|exists:marcas,id',
            'modelo_id' => 'required|exists:modelos,id',
            'version_id' => 'required|exists:versiones,id',
            'anio_modelo_id' => 'required|exists:anios_modelo,id',
            'fotografia' => 'nullable|image|mimes:jpeg,png,jpg|max:2048', // Máximo 2MB
        ]);

        $data = $request->only(['marca_id', 'modelo_id', 'version_id', 'anio_modelo_id']);

        // Manejar la subida de archivo
        if ($request->hasFile('fotografia')) {
            // Eliminar la imagen anterior si existe
            if ($Vehiculo->fotografia) {
                Storage::disk('public')->delete($Vehiculo->fotografia);
            }
            $path = $request->file('fotografia')->store('vehiculos', 'public');
            $data['fotografia'] = $path;
        }

        $Vehiculo->update($data);

        return redirect()->route('admin.productos-servicios.vehiculos.index')
                        ->with('success', 'Vehículo catálogo actualizado exitosamente.');
    }

    public function destroy(Vehiculo $Vehiculo)
    {
        try {
            // Eliminar la imagen si existe
            if ($Vehiculo->fotografia) {
                Storage::disk('public')->delete($Vehiculo->fotografia);
            }
            $Vehiculo->delete();
            return redirect()->route('admin.productos-servicios.vehiculos.index')
                            ->with('success', 'Vehículo catálogo eliminado exitosamente.');
        } catch (\Exception $e) {
            return redirect()->route('admin.productos-servicios.vehiculos.index')
                            ->with('error', 'No se pudo eliminar el vehículo catálogo.');
        }
    }
}