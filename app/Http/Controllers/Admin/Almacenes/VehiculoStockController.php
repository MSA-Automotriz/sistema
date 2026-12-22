<?php

namespace App\Http\Controllers\Admin\Almacenes;

use App\Http\Controllers\Controller;
use App\Models\VehiculoStock;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class VehiculoStockController extends Controller
{
    public function index(Request $request)
    {
        $marca = $request->get('marca', 'CHEVROLET');
        $tipo = $request->get('tipo', 'inventario');

        $query = VehiculoStock::where('marca_clave', $marca)
            ->where('tipo_plantilla', $tipo);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('vin', 'like', "%{$s}%")
                  ->orWhere('nro_motor', 'like', "%{$s}%")
                  ->orWhere('modelo', 'like', "%{$s}%")
                  ->orWhere('nombre_cliente', 'like', "%{$s}%")
                  ->orWhere('numero_placa', 'like', "%{$s}%")
                  ->orWhere('asesor', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status_unidad', $request->status);
        }

        $items = $query->orderBy('id', 'desc')->paginate(25)->withQueryString();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'items' => $items,
            ]);
        }

        return redirect()->route('admin.productos-servicios.vehiculos.index', [
            'tab' => 'stock',
            'marca' => $marca,
            'tipo' => $tipo,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'marca_clave' => 'required|string|max:50',
            'tipo_plantilla' => 'required|string|max:30',
            'modelo' => 'required|string|max:150',
            'pvc' => 'nullable|numeric',
            'pvp' => 'nullable|numeric',
            'km_recorridos' => 'nullable|numeric',
            'fecha_compra' => 'nullable|date',
            'fecha_separacion' => 'nullable|date',
        ]);

        $data = $request->except(['_token', '_method']);
        $data['usuario_id'] = Auth::id();

        VehiculoStock::create($data);

        return redirect()->back()->with('success', 'Unidad registrada en el stock correctamente.');
    }

    public function update(Request $request, $id)
    {
        $item = VehiculoStock::findOrFail($id);

        $request->validate([
            'modelo' => 'required|string|max:150',
            'hoja_mes' => 'nullable|string|max:100',
            'color' => 'nullable|string|max:100',
            'anio' => 'nullable|string|max:20',
            'vin' => 'nullable|string|max:100',
            'nro_motor' => 'nullable|string|max:100',
            'ubicacion' => 'nullable|string|max:150',
            'status_unidad' => 'nullable|string|max:100',
            'condicion_venta' => 'nullable|string|max:150',
            'nombre_cliente' => 'nullable|string|max:200',
            'pvc' => 'nullable|numeric',
            'pvp' => 'nullable|numeric',
            'nro_factura_compra' => 'nullable|string|max:100',
            'dua' => 'nullable|string|max:100',
            'fecha_compra' => 'nullable|date',
            'notas' => 'nullable|string',
        ]);

        $data = $request->except(['_token', '_method']);
        $item->update($data);

        return redirect()->back()->with('success', 'Unidad actualizada correctamente.');
    }

    public function destroy($id)
    {
        $item = VehiculoStock::findOrFail($id);
        $item->delete();

        return redirect()->back()->with('success', 'Unidad eliminada del stock.');
    }

    public function importar(Request $request)
    {
        $request->validate([
            'marca_clave' => 'required|string|max:50',
            'archivo' => 'required|file|mimes:xlsx,xls,csv|max:20480',
        ]);

        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $marcaClave = $request->marca_clave;
        $archivo = $request->file('archivo');

        try {
            $reader = IOFactory::createReaderForFile($archivo->getRealPath());
            if (method_exists($reader, 'setReadDataOnly')) {
                $reader->setReadDataOnly(true);
            }
            $spreadsheet = $reader->load($archivo->getRealPath());
            $importados = 0;
            $actualizados = 0;

            DB::beginTransaction();

            if ($request->boolean('reemplazar_marca')) {
                VehiculoStock::where('marca_clave', $marcaClave)->delete();
            }

            foreach ($spreadsheet->getWorksheetIterator() as $worksheet) {
                $sheetName = trim($worksheet->getTitle());
                $upperSheet = mb_strtoupper($sheetName, 'UTF-8');

                $tipoPlantilla = 'inventario';
                if (str_contains($upperSheet, 'SEPARACION') || str_contains($upperSheet, 'PROFORMA')) {
                    $tipoPlantilla = 'separaciones';
                } elseif (str_contains($upperSheet, 'SEMINUEVO')) {
                    $tipoPlantilla = 'seminuevos';
                } elseif (str_contains($upperSheet, 'TEST DRIVE')) {
                    $tipoPlantilla = 'test_drive';
                } elseif (str_contains($upperSheet, 'CAMIONES MSA')) {
                    $tipoPlantilla = 'camiones_msa';
                }

                $rows = $worksheet->toArray(null, true, true, false);
                if (count($rows) < 2) {
                    continue;
                }

                // Buscar fila de encabezados real (la que contenga palabras clave como MODELO, VIN, COLOR, PVC)
                $headerIdx = null;
                $headers = [];
                foreach ($rows as $idx => $row) {
                    $mappedRow = array_map(fn($h) => $this->normalizarColumna((string) $h), $row);
                    $matchedCount = count(array_filter($mappedRow, fn($v) => $v !== null));
                    if ($matchedCount >= 3 && (in_array('modelo', $mappedRow, true) || in_array('vin', $mappedRow, true))) {
                        $headerIdx = $idx;
                        $headers = $mappedRow;
                        break;
                    }
                }

                if ($headerIdx === null) {
                    continue;
                }

                for ($i = $headerIdx + 1; $i < count($rows); $i++) {
                    $row = $rows[$i];
                    $nonEmpty = array_filter($row, fn($v) => trim((string) $v) !== '');
                    if (empty($nonEmpty)) {
                        continue;
                    }

                    $mapped = [
                        'marca_clave' => $marcaClave,
                        'tipo_plantilla' => $tipoPlantilla,
                        'hoja_mes' => $sheetName,
                        'usuario_id' => Auth::id(),
                    ];

                    foreach ($headers as $colIdx => $campo) {
                        if (!$campo || !isset($row[$colIdx])) {
                            continue;
                        }
                        $val = trim((string) $row[$colIdx]);
                        if ($val === '') {
                            continue;
                        }

                        if (in_array($campo, ['fecha_compra', 'fecha_venta', 'fecha_separacion', 'fecha_entrega_duas', 'fecha_entrega'])) {
                            $mapped[$campo] = $this->parseFecha($row[$colIdx]);
                        } elseif (in_array($campo, ['pvc', 'pvc_sin_igv', 'pvp', 'km_recorridos', 'isc'])) {
                            $mapped[$campo] = $this->parseDecimal($val);
                        } else {
                            $mapped[$campo] = mb_substr($val, 0, 200);
                        }
                    }

                    if ($tipoPlantilla === 'separaciones') {
                        if (empty($mapped['modelo']) && empty($mapped['nombre_cliente'])) {
                            continue;
                        }
                    } else {
                        // En inventario, seminuevos, test_drive, camiones_msa, ignorar filas de notas/totales sin VIN ni Motor
                        if (empty($mapped['vin']) && empty($mapped['nro_motor'])) {
                            continue;
                        }
                    }

                    if (!empty($mapped['vin'])) {
                        $existing = VehiculoStock::where('marca_clave', $marcaClave)
                            ->where('tipo_plantilla', $tipoPlantilla)
                            ->where('vin', $mapped['vin'])
                            ->first();

                        if ($existing) {
                            $existing->update($mapped);
                            $actualizados++;
                        } else {
                            VehiculoStock::create($mapped);
                            $importados++;
                        }
                    } else {
                        VehiculoStock::create($mapped);
                        $importados++;
                    }
                }
            }

            DB::commit();

            return redirect()->route('admin.productos-servicios.vehiculos.index', [
                'tab' => 'stock',
                'marca' => $marcaClave,
                'tipo' => 'inventario',
            ])->with('success', "Importación completada: {$importados} unidades nuevas y {$actualizados} actualizadas.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Error al importar el archivo Excel: ' . $e->getMessage());
        }
    }

    private function normalizarColumna(string $col): ?string
    {
        $c = mb_strtoupper(trim($col), 'UTF-8');
        $c = str_replace(['Á', 'É', 'Í', 'Ó', 'Ú', 'Ñ'], ['A', 'E', 'I', 'O', 'U', 'N'], $c);
        $c = preg_replace('/\s+/', ' ', $c);

        return match (true) {
            in_array($c, ['FECHA DE COMPRA', 'FECHA DE COMMPRA', 'FECHA', 'FECHA DE FAC', 'F. DE COMPRA', 'FECHA COMPRA', 'FECHA DE FACTURACION', 'FECHA DE FACTURACION COMP.']) => 'fecha_compra',
            in_array($c, ['P.V.C', 'PVC', 'PC', 'PRECIO COMPRA']) => 'pvc',
            $c === 'PVC SIN IGV' => 'pvc_sin_igv',
            in_array($c, ['N° DE FACTURA', 'N° DE FACTURA COMORA', 'N° FACTURA COMPRA']) => 'nro_factura_compra',
            $c === 'MARCA' => 'marca_texto',
            $c === 'MODELO' => 'modelo',
            $c === 'COLOR' => 'color',
            in_array($c, ['VIN', 'CHASIS/VIN']) => 'vin',
            in_array($c, ['N° DE MOTOR', 'NRO DE MOTOR', 'MOTOR']) => 'nro_motor',
            in_array($c, ['ANO', 'ANO DE MODELO']) => 'anio',
            $c === 'ANO DE FABRICACION' => 'anio_fabricacion',
            in_array($c, ['UBICACION', 'DEALER - TIENDA']) => 'ubicacion',
            in_array($c, ['STATUS DE LA UNIDAD', 'STATUS', 'ESTADO']) => 'status_unidad',
            $c === 'STATUS CON LA MARCA' => 'status_marca',
            $c === 'STATUS CON MSA' => 'status_msa',
            $c === 'REPORTADO ODIM' => 'reportado_odim',
            $c === 'CONDICION DE VENTA' => 'condicion_venta',
            $c === 'INSTITUCION FINANCIERA' => 'institucion_financiera',
            in_array($c, ['ASESOR', 'ASESORA', 'COMENTARIO / VENDEDOR']) => 'asesor',
            in_array($c, ['NOMBRE CLIENTE', 'NOMBRE DEL CLIENTE', 'CLIENTE']) => 'nombre_cliente',
            in_array($c, ['STATUS DE FACTURACION', 'FACTURACION CLIENTE']) => 'status_facturacion',
            in_array($c, ['PVP', 'PRECIO DE VENTA', 'PRECIO VENTA', 'PRECIO CLIENTE']) => 'pvp',
            in_array($c, ['FECHA DE VENTA', 'FECHA BOL/FAC VENTA']) => 'fecha_venta',
            in_array($c, ['NUMERO DE FACTURA', 'NUMERO DE FACTURA VENT.', 'N° BOLETA/FACTURA VENTA']) => 'nro_factura_venta',
            $c === 'PAGOS' => 'pagos',
            $c === 'FECHA DE SEPARACION' => 'fecha_separacion',
            $c === 'DUA' => 'dua',
            $c === 'FECHA DE ENTREGA DUAS' => 'fecha_entrega_duas',
            $c === 'REPORTE VENTA GDV' => 'reporte_venta_gdv',
            in_array($c, ['REPORTE ENTREGA GDV', 'ENTREGA EN GDV']) => 'reporte_entrega_gdv',
            $c === 'NUMERO DE PLACA' => 'numero_placa',
            $c === 'KM RECORRIDOS' => 'km_recorridos',
            in_array($c, ['KIR DE HERRAMIENTAS', 'KIT DE HERRAMIENTAS']) => 'kit_herramientas',
            $c === 'LIBROS' => 'libros',
            $c === '2DA LLAVE' => 'segunda_llave',
            $c === 'CARGADORES ELECTRICOS' => 'cargadores_electricos',
            in_array($c, ['LOTE', 'N° LOTE']) => 'lote',
            $c === 'ISC' => 'isc',
            $c === 'BATERIAS' => 'baterias',
            $c === 'MANUALES' => 'manuales',
            $c === 'CELULAR' => 'celular_cliente',
            $c === 'CORREO CLIENTE' => 'correo_cliente',
            $c === 'DIRECCION' => 'direccion_cliente',
            $c === 'DNI CLIENTE' => 'dni_cliente',
            $c === 'FECHA ENTREGA' => 'fecha_entrega',
            in_array($c, ['NOTAS', 'NOTA', 'OBSERVACIONES', 'COMENTARIOS', 'COMENTARIO']) => 'notas',
            default => null,
        };
    }

    private function parseFecha($val): ?string
    {
        if (empty($val)) {
            return null;
        }
        try {
            if (is_numeric($val)) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $val))->format('Y-m-d');
            }
            return Carbon::parse((string) $val)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseDecimal(string $val): ?float
    {
        $clean = preg_replace('/[^0-9.\-]/', '', str_replace(',', '', $val));
        return $clean !== '' && is_numeric($clean) ? (float) $clean : null;
    }
}
