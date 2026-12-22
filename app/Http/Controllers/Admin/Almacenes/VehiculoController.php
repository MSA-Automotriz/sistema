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

        $hojasMes = \App\Models\VehiculoStock::where('marca_clave', $marcaSeleccionada)
            ->where('tipo_plantilla', $tipoSeleccionado)
            ->whereNotNull('hoja_mes')
            ->where('hoja_mes', '!=', '')
            ->distinct()
            ->pluck('hoja_mes');

        $aniosStock = $hojasMes->map(function ($hm) {
            return preg_match('/\b(20\d{2})\b/', (string) $hm, $m) ? $m[1] : null;
        })->filter()->unique()->sortDesc()->values();

        $mesesOrden = [
            'ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO',
            'JULIO', 'AGOSTO', 'SEPTIEMBRE', 'OCTUBRE', 'NOVIEMBRE', 'DICIEMBRE',
        ];
        $mesesStock = collect($mesesOrden)->filter(function ($mes) use ($hojasMes) {
            return $hojasMes->contains(fn ($hm) => str_contains(strtoupper((string) $hm), $mes));
        })->values();

        $anioSeleccionado = $request->get('anio_stock', '');
        $mesSeleccionado = $request->get('mes_stock', '');

        $stockQuery = \App\Models\VehiculoStock::where('marca_clave', $marcaSeleccionada)
            ->where('tipo_plantilla', $tipoSeleccionado);

        if ($request->filled('anio_stock')) {
            $stockQuery->where('hoja_mes', 'like', '%' . $request->anio_stock . '%');
        }
        if ($request->filled('mes_stock')) {
            $stockQuery->where('hoja_mes', 'like', '%' . $request->mes_stock . '%');
        }

        if ($request->filled('search_stock')) {
            $s = $request->search_stock;
            $stockQuery->where(function ($q) use ($s) {
                $q->where('vin', 'like', "%{$s}%")
                  ->orWhere('nro_motor', 'like', "%{$s}%")
                  ->orWhere('modelo', 'like', "%{$s}%")
                  ->orWhere('nombre_cliente', 'like', "%{$s}%")
                  ->orWhere('numero_placa', 'like', "%{$s}%");
            });
        }
        if ($request->filled('status_stock')) {
            $stockQuery->where('status_unidad', $request->status_stock);
        }

        $stockItems = $stockQuery->orderBy('id', 'desc')->paginate(15, ['*'], 'stock_page')->withQueryString();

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