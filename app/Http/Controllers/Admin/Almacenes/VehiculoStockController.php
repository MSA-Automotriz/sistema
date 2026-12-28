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
                  ->orWhere('marca_texto', 'like', "%{$s}%")
                  ->orWhere('nombre_cliente', 'like', "%{$s}%")
                  ->orWhere('numero_placa', 'like', "%{$s}%")
                  ->orWhere('asesor', 'like', "%{$s}%")
                  ->orWhere('dua', 'like', "%{$s}%")
                  ->orWhere('nro_factura_compra', 'like', "%{$s}%")
                  ->orWhere('nro_factura_venta', 'like', "%{$s}%");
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
        $validated = $request->validate($this->validationRules(true));

        $data = $this->prepararMetadatosHoja($validated);
        $data['usuario_id'] = Auth::id();

        VehiculoStock::create($data);

        return redirect()->back()->with('success', 'Unidad registrada en el stock correctamente.');
    }

    public function update(Request $request, $id)
    {
        $item = VehiculoStock::findOrFail($id);

        $validated = $request->validate($this->validationRules(false));
        $data = $this->prepararMetadatosHoja($validated);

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
            $resultado = $this->importarDesdeRuta(
                $archivo->getRealPath(),
                $archivo->getClientOriginalName(),
                $marcaClave,
                $request->boolean('reemplazar_marca'),
                Auth::id()
            );

            return redirect()->route('admin.productos-servicios.vehiculos.index', [
                'tab' => 'stock',
                'marca' => $marcaClave,
                'tipo' => 'inventario',
            ])->with(
                'success',
                "Importación completada ({$resultado['hojas_procesadas']} hojas): {$resultado['importados']} unidades nuevas y {$resultado['actualizados']} actualizadas."
            );
        } catch (\Throwable $e) {
            return back()->with('error', 'Error al importar el archivo Excel: ' . $e->getMessage());
        }
    }

    public function importarDesdeRuta(
        string $rutaArchivo,
        string $nombreOriginal,
        string $marcaClave,
        bool $reemplazarMarca = false,
        ?int $userId = null
    ): array {
        $reader = IOFactory::createReaderForFile($rutaArchivo);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }
        $spreadsheet = $reader->load($rutaArchivo);

        $importados = 0;
        $actualizados = 0;
        $hojasProcesadas = 0;

        // Inferir año base desde el nombre del archivo o desde las hojas del libro
        $anioLibro = null;
        if (preg_match('/\b(20\d{2})\b/', $nombreOriginal, $m)) {
            $anioLibro = (int) $m[1];
        }
        $ultimoAnioDetectado = $anioLibro;
        if ($ultimoAnioDetectado === null) {
            foreach ($spreadsheet->getSheetNames() as $name) {
                if (preg_match('/\b(20\d{2})\b/', $name, $m)) {
                    $ultimoAnioDetectado = (int) $m[1];
                }
            }
        }

        $anioActualHojas = $anioLibro;

        DB::beginTransaction();
        try {
            if ($reemplazarMarca) {
                VehiculoStock::where('marca_clave', $marcaClave)->delete();
            }

            foreach ($spreadsheet->getWorksheetIterator() as $worksheet) {
                $sheetName = trim(preg_replace('/\s+/', ' ', $worksheet->getTitle()));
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

                $anioEnHoja = VehiculoStock::extraerAnioDeHoja($sheetName);
                if ($anioEnHoja !== null) {
                    $anioActualHojas = $anioEnHoja;
                }
                $anioHoja = $tipoPlantilla === 'inventario'
                    ? ($anioEnHoja ?? $anioActualHojas ?? $ultimoAnioDetectado)
                    : $anioEnHoja;
                $mesHoja = $tipoPlantilla === 'inventario'
                    ? VehiculoStock::extraerMesDeHoja($sheetName)
                    : null;

                $rows = $worksheet->toArray(null, true, false, false);
                if (count($rows) < 2) {
                    continue;
                }

                // Buscar fila de encabezados real
                $headerIdx = null;
                $headers = [];
                foreach ($rows as $idx => $row) {
                    if ($idx > 15) {
                        break;
                    }
                    $mappedRow = $this->mapearEncabezadosFila($row, $tipoPlantilla);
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

                $hojasProcesadas++;
                $enSubtabla = false;
                $dateFields = ['fecha_compra', 'fecha_venta', 'fecha_separacion', 'fecha_entrega_duas', 'fecha_entrega_gdv', 'fecha_entrega'];
                $decimalFields = ['pvc', 'pvc_sin_igv', 'pvp', 'km_recorridos', 'isc'];
                $maybeDateTextFields = ['reportado_odim', 'reporte_venta_gdv', 'reporte_entrega_gdv'];

                for ($i = $headerIdx + 1; $i < count($rows); $i++) {
                    $row = $rows[$i];
                    $nonEmpty = array_filter($row, fn($v) => trim((string) $v) !== '');
                    if (empty($nonEmpty)) {
                        continue;
                    }

                    // Detectar sub-tablas dentro de la misma hoja (ej. tabla de Ventas debajo del Stock en Motos MSA, BAIC o Dongfeng)
                    $possibleNewHeaders = $this->mapearEncabezadosFila($row, $tipoPlantilla);
                    $possibleMatchedCount = count(array_filter($possibleNewHeaders, fn($v) => $v !== null));
                    $hasBothKeys = in_array('modelo', $possibleNewHeaders, true) && in_array('vin', $possibleNewHeaders, true);
                    if (
                        ($possibleMatchedCount >= 4 && (in_array('modelo', $possibleNewHeaders, true) || in_array('vin', $possibleNewHeaders, true)))
                        || ($possibleMatchedCount >= 3 && $hasBothKeys)
                    ) {
                        $headers = $possibleNewHeaders;
                        $enSubtabla = true;
                        continue;
                    }

                    $mapped = [
                        'marca_clave' => $marcaClave,
                        'tipo_plantilla' => $tipoPlantilla,
                        'hoja_mes' => $sheetName,
                        'anio_hoja' => $anioHoja,
                        'mes_hoja' => $mesHoja,
                        'usuario_id' => $userId,
                    ];

                    foreach ($headers as $colIdx => $campo) {
                        if (!$campo || !array_key_exists($colIdx, $row)) {
                            continue;
                        }
                        $rawVal = $row[$colIdx];
                        $val = trim(preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{FEFF}]/u', '', (string) $rawVal));
                        if ($val === '') {
                            continue;
                        }

                        if (in_array($campo, $dateFields, true)) {
                            $parsed = $this->parseFecha($rawVal);
                            if ($parsed !== null && empty($mapped[$campo])) {
                                $mapped[$campo] = $parsed;
                            }
                        } elseif (in_array($campo, $decimalFields, true)) {
                            $parsed = $this->parseDecimal($val);
                            if ($parsed !== null && !isset($mapped[$campo])) {
                                $mapped[$campo] = $parsed;
                            }
                        } elseif (in_array($campo, $maybeDateTextFields, true)) {
                            $formatted = $this->parseTextoOFecha($rawVal);
                            if ($formatted !== null && empty($mapped[$campo])) {
                                $mapped[$campo] = mb_substr($formatted, 0, 150);
                            }
                        } elseif ($campo === 'notas') {
                            if (!empty($mapped['notas'])) {
                                if (!str_contains($mapped['notas'], $val)) {
                                    $mapped['notas'] .= ' | ' . $val;
                                }
                            } else {
                                $mapped['notas'] = $val;
                            }
                        } else {
                            if (empty($mapped[$campo])) {
                                $mapped[$campo] = mb_substr($val, 0, $this->limiteCampo($campo));
                            }
                        }
                    }

                    // En Incapower Setiembre si vino PRECIO CLIENTE numérico y PVP vacío, completar PVP solo si es número puro
                    if (empty($mapped['pvp']) && !empty($mapped['precio_cliente'])) {
                        $pcNum = $this->parseDecimal($mapped['precio_cliente']);
                        if ($pcNum !== null) {
                            $mapped['pvp'] = $pcNum;
                        }
                    }

                    // Corregir PVC sin IGV cuando Excel usó punto como separador de miles (ej. "18.019" -> 18019.00 frente a PVC 21262.42)
                    if (!empty($mapped['pvc']) && !empty($mapped['pvc_sin_igv']) && $mapped['pvc'] >= 1000 && $mapped['pvc_sin_igv'] < 100) {
                        $candidato = $mapped['pvc_sin_igv'] * 1000;
                        if ($candidato <= $mapped['pvc'] * 1.05 && $candidato >= $mapped['pvc'] * 0.5) {
                            $mapped['pvc_sin_igv'] = round($candidato, 2);
                        }
                    }

                    if ($tipoPlantilla === 'separaciones') {
                        if (empty($mapped['modelo']) && empty($mapped['nombre_cliente'])) {
                            continue;
                        }
                    } else {
                        $vinValido = !empty($mapped['vin']) && $this->esIdentificadorVehiculoValido($mapped['vin']);
                        $motorValido = !empty($mapped['nro_motor']) && $this->esIdentificadorVehiculoValido($mapped['nro_motor']);
                        if ((!$vinValido && !$motorValido) || empty($mapped['modelo'])) {
                            continue;
                        }
                        if (!$vinValido) {
                            unset($mapped['vin']);
                        }
                        if (!$motorValido) {
                            unset($mapped['nro_motor']);
                        }

                        // Ignorar filas de bloques de notas desplazadas al pie sin encabezado (ej. "Año" con nombre de asesor o "Color" con VIN de 17 chars)
                        if ($this->esFilaDesplazadaSinEncabezado($mapped)) {
                            continue;
                        }
                    }

                    if (!empty($mapped['vin'])) {
                        $existing = VehiculoStock::where('marca_clave', $marcaClave)
                            ->where('tipo_plantilla', $tipoPlantilla)
                            ->where('hoja_mes', $sheetName)
                            ->where('vin', $mapped['vin'])
                            ->first();

                        if ($existing) {
                            // Fusión no destructiva dentro de la misma hoja: solo completa campos vacíos sin pisar datos ya válidos de la tabla principal
                            $soloFaltantes = [];
                            foreach ($mapped as $k => $v) {
                                if (in_array($k, ['marca_clave', 'tipo_plantilla', 'hoja_mes', 'anio_hoja', 'mes_hoja', 'usuario_id', 'vin'], true)) {
                                    continue;
                                }
                                $actual = $existing->getAttribute($k);
                                if (($actual === null || trim((string) $actual) === '') && $v !== null && trim((string) $v) !== '') {
                                    $soloFaltantes[$k] = $v;
                                }
                            }
                            if (!empty($soloFaltantes)) {
                                $existing->update($soloFaltantes);
                                $actualizados++;
                            }
                        } else {
                            // Evitar crear filas fantasma desde anexos de referencia (como tablas de N° DAM o "compras:" al pie de BAIC sin estado/ubicación/venta)
                            if ($enSubtabla && $tipoPlantilla !== 'separaciones') {
                                $tieneContextoOperativo = !empty($mapped['ubicacion'])
                                    || !empty($mapped['status_unidad'])
                                    || !empty($mapped['fecha_venta'])
                                    || !empty($mapped['nombre_cliente'])
                                    || !empty($mapped['nro_factura_venta']);
                                if (empty($mapped['modelo']) || !$tieneContextoOperativo) {
                                    continue;
                                }
                            }
                            VehiculoStock::create($mapped);
                            $importados++;
                        }
                    } else {
                        if ($enSubtabla && $tipoPlantilla !== 'separaciones' && empty($mapped['modelo'])) {
                            continue;
                        }
                        VehiculoStock::create($mapped);
                        $importados++;
                    }
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        } finally {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }

        return [
            'importados' => $importados,
            'actualizados' => $actualizados,
            'hojas_procesadas' => $hojasProcesadas,
        ];
    }

    private function mapearEncabezadosFila(array $row, string $tipoPlantilla): array
    {
        $mapped = [];
        $yaTieneFechaCompra = false;

        foreach ($row as $idx => $cell) {
            $raw = trim((string) $cell);
            $campo = $this->normalizarColumna($raw);

            // En TEST DRIVE la última columna "FECHA" junto a DUA corresponde a fecha_entrega_duas, no a fecha_compra
            if ($tipoPlantilla === 'test_drive' && $campo === 'fecha_compra' && $yaTieneFechaCompra) {
                $campo = 'fecha_entrega_duas';
            }

            if ($campo === 'fecha_compra') {
                $yaTieneFechaCompra = true;
            }

            $mapped[$idx] = $campo;
        }

        // Corrección de encabezados rotos en la columna A de ciertos meses (|, }, JU, mar o vacío) justo antes de P.V.C
        if (!$yaTieneFechaCompra && array_key_exists(0, $mapped) && $mapped[0] === null && ($mapped[1] ?? null) === 'pvc') {
            $rawCol0 = mb_strtoupper(trim((string) ($row[0] ?? '')), 'UTF-8');
            if (in_array($rawCol0, ['', '|', '}', 'JU', 'MAR', 'FEB', 'ENE', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SET', 'SEP', 'OCT', 'NOV', 'DIC'], true)) {
                $mapped[0] = 'fecha_compra';
            }
        }

        // Corrección de columna "XX" en Chevrolet MAYO 2026 ubicada entre INSTITUCION FINANCIERA y NOMBRE CLIENTE
        if (!in_array('asesor', $mapped, true)) {
            foreach ($mapped as $idx => $campo) {
                if (
                    $campo === null
                    && ($mapped[$idx - 1] ?? null) === 'institucion_financiera'
                    && ($mapped[$idx + 1] ?? null) === 'nombre_cliente'
                ) {
                    $mapped[$idx] = 'asesor';
                    break;
                }
            }
        }

        // En TEST DRIVE, capturar columnas sin encabezado al lado de STATUS (col 15: notas/precio, col 16: asesor)
        if ($tipoPlantilla === 'test_drive') {
            $statusIdx = array_search('status_unidad', $mapped, true);
            if ($statusIdx !== false) {
                if (array_key_exists($statusIdx + 1, $mapped) && $mapped[$statusIdx + 1] === null) {
                    $mapped[$statusIdx + 1] = 'notas';
                }
                if (array_key_exists($statusIdx + 2, $mapped) && $mapped[$statusIdx + 2] === null && !in_array('asesor', $mapped, true)) {
                    $mapped[$statusIdx + 2] = 'asesor';
                }
            }
        }

        return $mapped;
    }

    private function normalizarColumna(string $col): ?string
    {
        $c = mb_strtoupper(trim($col), 'UTF-8');
        $c = str_replace(['Á', 'É', 'Í', 'Ó', 'Ú', 'Ñ'], ['A', 'E', 'I', 'O', 'U', 'N'], $c);
        $c = preg_replace('/\s+/', ' ', $c);

        return match (true) {
            in_array($c, ['FECHA DE COMPRA', 'FECHA DE COMMPRA', 'FECHA', 'FECHA DE FAC', 'F. DE COMPRA', 'FECHA COMPRA', 'FECHA DE FACTURACION', 'FECHA DE FACTURACION COMP.'], true) => 'fecha_compra',
            in_array($c, ['P.V.C', 'PVC', 'PC', 'PRECIO COMPRA', 'PRECIO DE COMPRA'], true) => 'pvc',
            $c === 'PVC SIN IGV' => 'pvc_sin_igv',
            in_array($c, ['N° DE FACTURA', 'N° DE FACTURA COMORA', 'N° FACTURA COMPRA', 'N° DE FACTURA DE COMPRA'], true) => 'nro_factura_compra',
            $c === 'MARCA' => 'marca_texto',
            in_array($c, ['MODELO', 'DESCRIPTION', 'DESCRIPCION'], true) => 'modelo',
            in_array($c, ['COLOR', 'COLOR DESCRIPCION'], true) => 'color',
            in_array($c, ['VIN', 'CHASIS/VIN', 'VIN.#', 'VIN#'], true) => 'vin',
            in_array($c, ['N° DE MOTOR', 'NRO DE MOTOR', 'MOTOR'], true) => 'nro_motor',
            in_array($c, ['ANO', 'ANO DE MODELO', 'ANO MODELO'], true) => 'anio',
            $c === 'ANO DE FABRICACION' => 'anio_fabricacion',
            in_array($c, ['UBICACION', 'DEALER - TIENDA', 'LUGAR'], true) => 'ubicacion',
            in_array($c, ['STATUS DE LA UNIDAD', 'STATUS', 'ESTADO'], true) => 'status_unidad',
            $c === 'STATUS CON LA MARCA' => 'status_marca',
            $c === 'STATUS CON MSA' => 'status_msa',
            $c === 'REPORTADO ODIM' => 'reportado_odim',
            $c === 'CONDICION DE VENTA' => 'condicion_venta',
            $c === 'INSTITUCION FINANCIERA' => 'institucion_financiera',
            in_array($c, ['ASESOR', 'ASESORA', 'VENDEDOR', 'COMENTARIO / VENDEDOR'], true) => 'asesor',
            in_array($c, ['NOMBRE CLIENTE', 'NOMBRE DEL CLIENTE', 'CLIENTE'], true) => 'nombre_cliente',
            $c === 'PRECIO CLIENTE' => 'precio_cliente',
            in_array($c, ['STATUS DE FACTURACION', 'FACTURACION CLIENTE'], true) => 'status_facturacion',
            in_array($c, ['PVP', 'PRECIO DE VENTA', 'PRECIO VENTA', 'PRECIO'], true) => 'pvp',
            in_array($c, ['FECHA DE VENTA', 'FECHA BOL/FAC VENTA'], true) => 'fecha_venta',
            in_array($c, ['NUMERO DE FACTURA', 'NUMERO DE FACTURA VENT.', 'N° BOLETA/FACTURA VENTA', 'N° BOLETA/FACTURA', 'N° BOLETA'], true) => 'nro_factura_venta',
            $c === 'PAGOS' => 'pagos',
            $c === 'FECHA DE SEPARACION' => 'fecha_separacion',
            in_array($c, ['DUA', 'N° DAM', 'DAM'], true) => 'dua',
            $c === 'FECHA DE ENTREGA DUAS' => 'fecha_entrega_duas',
            $c === 'REPORTE VENTA GDV' => 'reporte_venta_gdv',
            in_array($c, ['REPORTE ENTREGA GDV', 'ENTREGA EN GDV'], true) => 'reporte_entrega_gdv',
            $c === 'FECHA ENTREGA GDV' => 'fecha_entrega_gdv',
            $c === 'NUMERO DE PLACA' => 'numero_placa',
            $c === 'KM RECORRIDOS' => 'km_recorridos',
            in_array($c, ['KIR DE HERRAMIENTAS', 'KIT DE HERRAMIENTAS'], true) => 'kit_herramientas',
            $c === 'LIBROS' => 'libros',
            $c === '2DA LLAVE' => 'segunda_llave',
            $c === 'CARGADORES ELECTRICOS' => 'cargadores_electricos',
            in_array($c, ['LOTE', 'N° LOTE', 'PEDIDO'], true) => 'lote',
            $c === 'ISC' => 'isc',
            $c === 'BATERIAS' => 'baterias',
            $c === 'MANUALES' => 'manuales',
            in_array($c, ['CELULAR', 'TELF CLIENTE'], true) => 'celular_cliente',
            $c === 'CORREO CLIENTE' => 'correo_cliente',
            $c === 'DIRECCION' => 'direccion_cliente',
            $c === 'DNI CLIENTE' => 'dni_cliente',
            in_array($c, ['FECHA ENTREGA', 'FECHA DE ENTREGA'], true) => 'fecha_entrega',
            in_array($c, ['NOTAS', 'NOTA', 'OBSERVACIONES', 'COMENTARIOS', 'COMENTARIO', 'VERSION COMERCIAL'], true) => 'notas',
            default => null,
        };
    }

    private function esIdentificadorVehiculoValido(string $val): bool
    {
        $clean = trim($val);
        if (mb_strlen($clean) < 6) {
            return false;
        }
        // Rechazar textos tipo nota ("CARGA DE UNIDADES: 28/09")
        if (str_contains($clean, ':') || preg_match('/\b(CARGA|UNIDADES|TOTAL|PENDIENTE)\b/i', $clean)) {
            return false;
        }
        // Rechazar años (2026, 2027), fechas seriales de Excel (46207) o montos puros
        if (preg_match('/^\d{1,6}(?:[.,]\d+)?$/', $clean)) {
            return false;
        }
        // Debe contener al menos un dígito (evita nombres de personas o palabras sueltas desplazadas)
        return (bool) preg_match('/\d/', $clean);
    }

    private function esFilaDesplazadaSinEncabezado(array $mapped): bool
    {
        $sinDatosCompra = empty($mapped['fecha_compra']) && empty($mapped['pvc']) && empty($mapped['nro_factura_compra']);
        if (!$sinDatosCompra) {
            return false;
        }
        // Si en "color" cayó un VIN de 17 caracteres alfanuméricos
        if (!empty($mapped['color']) && preg_match('/^[A-HJ-NPR-Z0-9]{17}$/i', trim($mapped['color']))) {
            return true;
        }
        // Si en "anio" cayó un texto sin dígitos (ej. nombre de asesor como ADRIANA, JEAN, GABY)
        if (!empty($mapped['anio']) && !preg_match('/\d/', $mapped['anio'])) {
            return true;
        }
        return false;
    }

    private function validationRules(bool $creating): array
    {
        $rules = [
            'hoja_mes' => 'nullable|string|max:100',
            'anio_hoja' => 'nullable|integer|min:2000|max:2100',
            'mes_hoja' => 'nullable|string|max:20',
            'marca_texto' => 'nullable|string|max:150',
            'modelo' => 'required|string|max:200',
            'color' => 'nullable|string|max:120',
            'anio' => 'nullable|string|max:30',
            'anio_fabricacion' => 'nullable|string|max:30',
            'vin' => 'nullable|string|max:150',
            'nro_motor' => 'nullable|string|max:150',
            'ubicacion' => 'nullable|string|max:180',
            'status_unidad' => 'nullable|string|max:150',
            'status_marca' => 'nullable|string|max:120',
            'status_msa' => 'nullable|string|max:120',
            'reportado_odim' => 'nullable|string|max:120',
            'fecha_compra' => 'nullable|date',
            'pvc' => 'nullable|numeric',
            'pvc_sin_igv' => 'nullable|numeric',
            'nro_factura_compra' => 'nullable|string|max:120',
            'condicion_venta' => 'nullable|string|max:120',
            'institucion_financiera' => 'nullable|string|max:150',
            'asesor' => 'nullable|string|max:200',
            'nombre_cliente' => 'nullable|string|max:255',
            'precio_cliente' => 'nullable|string|max:100',
            'status_facturacion' => 'nullable|string|max:120',
            'pvp' => 'nullable|numeric',
            'fecha_venta' => 'nullable|date',
            'nro_factura_venta' => 'nullable|string|max:120',
            'pagos' => 'nullable|string|max:255',
            'fecha_separacion' => 'nullable|date',
            'dua' => 'nullable|string|max:180',
            'fecha_entrega_duas' => 'nullable|date',
            'reporte_venta_gdv' => 'nullable|string|max:150',
            'reporte_entrega_gdv' => 'nullable|string|max:150',
            'fecha_entrega_gdv' => 'nullable|date',
            'numero_placa' => 'nullable|string|max:60',
            'km_recorridos' => 'nullable|numeric',
            'kit_herramientas' => 'nullable|string|max:150',
            'libros' => 'nullable|string|max:150',
            'segunda_llave' => 'nullable|string|max:150',
            'cargadores_electricos' => 'nullable|string|max:150',
            'lote' => 'nullable|string|max:100',
            'isc' => 'nullable|numeric',
            'baterias' => 'nullable|string|max:120',
            'manuales' => 'nullable|string|max:120',
            'celular_cliente' => 'nullable|string|max:80',
            'correo_cliente' => 'nullable|string|max:180',
            'direccion_cliente' => 'nullable|string|max:255',
            'dni_cliente' => 'nullable|string|max:60',
            'fecha_entrega' => 'nullable|date',
            'notas' => 'nullable|string',
        ];

        if ($creating) {
            $rules['marca_clave'] = 'required|string|max:50';
            $rules['tipo_plantilla'] = 'required|string|max:30';
        }

        return $rules;
    }

    private function prepararMetadatosHoja(array $data): array
    {
        if (!empty($data['hoja_mes'])) {
            $data['hoja_mes'] = trim($data['hoja_mes']);
            if (empty($data['mes_hoja'])) {
                $data['mes_hoja'] = VehiculoStock::extraerMesDeHoja($data['hoja_mes']);
            }
            if (empty($data['anio_hoja'])) {
                $data['anio_hoja'] = VehiculoStock::extraerAnioDeHoja($data['hoja_mes']);
            }
        } elseif (!empty($data['mes_hoja']) || !empty($data['anio_hoja'])) {
            $data['hoja_mes'] = trim(($data['mes_hoja'] ?? '') . ' ' . ($data['anio_hoja'] ?? ''));
        }

        return $data;
    }

    private function limiteCampo(string $campo): int
    {
        return match ($campo) {
            'anio', 'anio_fabricacion' => 30,
            'numero_placa', 'dni_cliente' => 60,
            'celular_cliente' => 80,
            'lote', 'precio_cliente' => 100,
            'color', 'nro_factura_compra', 'condicion_venta', 'status_facturacion',
            'nro_factura_venta', 'status_marca', 'status_msa', 'reportado_odim',
            'baterias', 'manuales' => 120,
            'marca_texto', 'vin', 'nro_motor', 'status_unidad', 'institucion_financiera',
            'reporte_venta_gdv', 'reporte_entrega_gdv', 'kit_herramientas', 'libros',
            'segunda_llave', 'cargadores_electricos' => 150,
            'ubicacion', 'dua', 'correo_cliente' => 180,
            'modelo', 'asesor' => 200,
            default => 255,
        };
    }

    private function parseFecha($val): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }
        try {
            if (is_numeric($val)) {
                $num = (float) $val;
                // Rango válido de fechas seriales de Excel (~1954 a ~2091)
                if ($num < 20000 || $num > 70000) {
                    return null;
                }
                return Carbon::instance(ExcelDate::excelToDateTimeObject($num))->format('Y-m-d');
            }
            $str = trim((string) $val);
            if ($str === '' || is_numeric($str)) {
                return null;
            }
            // Normalizar errores de tipeo frecuentes en fechas de Excel (//, 7 en vez de /, falta de /, ceros extra)
            $str = preg_replace('/\/+/', '/', $str);
            $str = preg_replace('/\b(\d{1,2})\/(\d{1,2})7(20\d{2})\b/', '$1/$2/$3', $str);
            $str = preg_replace('/\b(\d{1,2})7(\d{2})\/(20\d{2})\b/', '$1/$2/$3', $str);
            $str = preg_replace('/\b(\d{1,2})\/(\d{2})(20\d{2})\b/', '$1/$2/$3', $str);
            $str = preg_replace('/\b(\d{1,2})\/0+(\d{1,2})\/(20\d{2})\b/', '$1/$2/$3', $str);

            // Formato dd/mm/yyyy (incluso si viene acompañado de texto como "7/04/2026 O 14/04")
            if (preg_match('/\b(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2,4})\b/', $str, $m)) {
                $year = (int) $m[3];
                if ($year < 100) {
                    $year += 2000;
                }
                if ($year >= 1990 && $year <= 2100 && checkdate((int) $m[2], (int) $m[1], $year)) {
                    return sprintf('%04d-%02d-%02d', $year, (int) $m[2], (int) $m[1]);
                }
            }
            $parsed = Carbon::parse($str);
            if ($parsed->year < 1990 || $parsed->year > 2100) {
                return null;
            }
            return $parsed->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseTextoOFecha($val): ?string
    {
        if ($val === null) {
            return null;
        }
        $str = trim((string) $val);
        if ($str === '') {
            return null;
        }
        if (is_numeric($val)) {
            $num = (float) $val;
            if ($num >= 20000 && $num <= 70000) {
                try {
                    return Carbon::instance(ExcelDate::excelToDateTimeObject($num))->format('d/m/Y');
                } catch (\Throwable) {
                    return $str;
                }
            }
        }
        return $str;
    }

    private function parseDecimal(string $val): ?float
    {
        $clean = trim($val);
        // Quitar moneda, espacios y caracteres invisibles Unicode (ej. U+202C)
        $clean = preg_replace('/[^\d.,\-]/u', '', $clean);
        if ($clean === '' || $clean === '-' || $clean === '.') {
            return null;
        }

        // Caso especial detectado en Excel: "71.000.00" (punto para miles y punto para decimales)
        if (!str_contains($clean, ',') && preg_match('/^(\-?\d{1,3}(?:\.\d{3})+)\.(\d{1,2})$/', $clean, $m)) {
            $clean = str_replace('.', '', $m[1]) . '.' . $m[2];
        // Caso especial detectado en Excel: "11,420,00" (dos comas y sin punto)
        } elseif (!str_contains($clean, '.') && preg_match('/^(\-?\d+(?:,\d{3})+),(\d{2})$/', $clean, $m)) {
            $clean = str_replace(',', '', $m[1]) . '.' . $m[2];
        } elseif (!str_contains($clean, '.') && preg_match('/^(\-?\d+),(\d{1,2})$/', $clean, $m)) {
            $clean = $m[1] . '.' . $m[2];
        } else {
            $clean = str_replace(',', '', $clean);
        }

        if (!is_numeric($clean)) {
            return null;
        }
        $num = (float) $clean;
        // Evitar desbordamientos en decimal(12,2) (ej. DNIs/RUCs mal ubicados)
        return abs($num) < 1000000000 ? $num : null;
    }
}
