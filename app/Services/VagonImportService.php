<?php

namespace App\Services;

use App\Models\Vagon;
use App\Models\VagonEstatus;
use App\Models\VagonHistorial;
use App\Models\VagonImportacion;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VagonImportService
{
    /** Mapeo encabezado CSV Ferromex -> columna BD */
    private const COLUMN_MAP = [
        'Equipo' => 'equipo',
        'Estación' => 'estacion',
        'Estacion' => 'estacion',
        'Vía' => 'via',
        'Via' => 'via',
        'Sec' => 'sec',
        'Tipo de Embarque' => 'tipo_embarque',
        'Entregar A' => 'entregar_a',
        'Número de Guía' => 'numero_guia',
        'Numero de Guía' => 'numero_guia',
        'Numero de Guia' => 'numero_guia',
        'Numero de BOL' => 'numero_bol',
        'Número de BOL' => 'numero_bol',
        'Tipo Específico de Equipo' => 'tipo_especifico_equipo',
        'Tipo Especifico de Equipo' => 'tipo_especifico_equipo',
        'Tipo Genérico de Equipo' => 'tipo_generico_equipo',
        'Tipo Generico de Equipo' => 'tipo_generico_equipo',
        'L/E' => 'l_e',
        'Producto' => 'producto',
        'Grupo de Producto' => 'grupo_producto',
        'Ferrocarril Actual' => 'ferrocarril_actual',
        'Último Movimiento' => 'ultimo_movimiento',
        'Ultimo Movimiento' => 'ultimo_movimiento',
        'Estacion de Último Movimiento' => 'estacion_ultimo_movimiento',
        'Estacion de Ultimo Movimiento' => 'estacion_ultimo_movimiento',
        'Fecha de Último Movimiento' => 'fecha_ultimo_movimiento',
        'Fecha de Ultimo Movimiento' => 'fecha_ultimo_movimiento',
        'ETA' => 'eta',
        'ETI' => 'eti',
        'Estatus del Viaje' => 'estatus_viaje',
        'Excepción' => 'excepcion',
        'Excepcion' => 'excepcion',
        'Ferrocarril' => 'ferrocarril',
        'Día Remitido' => 'dia_remitido',
        'Dia Remitido' => 'dia_remitido',
        'Estacion de Origen' => 'estacion_origen',
        'Remitente' => 'remitente',
        'Estacion de Destino' => 'estacion_destino',
        'Consignatario' => 'consignatario',
        'Ruta' => 'ruta',
        'Indicador de Actividad' => 'indicador_actividad',
        'Disponible' => 'disponible',
        'Destino en línea' => 'destino_en_linea',
        'Destino en linea' => 'destino_en_linea',
        'Estatus de Situado' => 'estatus_situado',
        'Fecha de Situado' => 'fecha_situado',
        'Fecha de Descarga' => 'fecha_descarga',
        'Fecha Descarga' => 'fecha_descarga',
        'Fecha descarga' => 'fecha_descarga',
        'Longitud de Carro' => 'longitud_carro',
        'Ton Neta' => 'ton_neta',
        'Peso Tara' => 'peso_tara',
        'Peso Bruto' => 'peso_bruto',
        'Sobrepeso' => 'sobrepeso',
        'Límite de Carga' => 'limite_carga',
        'Limite de Carga' => 'limite_carga',
        'Peso Total del Carro' => 'peso_total_carro',
        'ID de Tren' => 'id_tren',
    ];

    private const DATETIME_FIELDS = [
        'fecha_ultimo_movimiento',
        'eta',
        'eti',
        'dia_remitido',
        'fecha_situado',
        'fecha_descarga',
    ];

    private const NUMERIC_FIELDS = [
        'ton_neta',
        'peso_tara',
        'peso_bruto',
        'limite_carga',
        'peso_total_carro',
    ];

    /**
     * @return array{importacion:VagonImportacion,insertados:int,actualizados:int,sin_cambio:int,errores:int,filas_leidas:int}
     */
    public function importarDesdeArchivo(UploadedFile $file, ?int $usuarioId = null): array
    {
        $path = $file->getRealPath();
        if ($path === false || ! is_file($path)) {
            throw new \RuntimeException('No se pudo leer el archivo.');
        }

        $hashArchivo = hash_file('sha256', $path) ?: null;
        $ext = strtolower($file->getClientOriginalExtension() ?: pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));
        $rows = in_array($ext, ['xlsx', 'xls'], true)
            ? $this->leerFilasExcel($path)
            : $this->leerFilasCsv($path);

        if (count($rows) < 2) {
            throw new \RuntimeException('El archivo está vacío o no trae datos.');
        }

        $headerRaw = array_shift($rows);
        $header = array_map(fn ($h) => $this->normalizarEncabezado((string) $h), $headerRaw);
        $mapIndices = $this->resolverMapaColumnas($header);

        if (! isset($mapIndices['equipo'])) {
            throw new \RuntimeException('El archivo no trae la columna Equipo.');
        }

        $importacion = VagonImportacion::query()->create([
            'archivo_nombre' => $file->getClientOriginalName(),
            'archivo_hash' => $hashArchivo,
            'usuario_id' => $usuarioId,
        ]);

        $insertados = 0;
        $actualizados = 0;
        $sinCambio = 0;
        $errores = 0;
        $filas = 0;
        $detalleErrores = [];

        $existentes = Vagon::query()->get()->keyBy(fn (Vagon $v) => strtoupper(trim($v->equipo)));

        DB::beginTransaction();
        try {
            foreach ($rows as $row) {
                if ($this->filaVacia($row)) {
                    continue;
                }
                $filas++;

                try {
                    $payload = $this->mapearFila($row, $mapIndices);
                    $equipo = strtoupper(trim((string) ($payload['equipo'] ?? '')));
                    if ($equipo === '') {
                        $errores++;
                        $detalleErrores[] = "Fila {$filas}: sin Equipo";
                        continue;
                    }
                    $payload['equipo'] = $equipo;
                    if (! empty($payload['estatus_viaje'])) {
                        VagonEstatus::asegurar((string) $payload['estatus_viaje']);
                    }
                    $payload['contenido_hash'] = $this->hashContenido($payload);
                    $payload['ultima_importacion_id'] = $importacion->id;

                    /** @var Vagon|null $actual */
                    $actual = $existentes->get($equipo);
                    if (! $actual) {
                        $payload['ultima_actualizacion_at'] = now();
                        $nuevo = Vagon::query()->create($payload);
                        $existentes->put($equipo, $nuevo);
                        $insertados++;
                        continue;
                    }

                    if (($actual->contenido_hash ?? '') === $payload['contenido_hash']) {
                        // Marca que siguió viniendo en esta importación sin alterar ultima_actualizacion_at
                        Vagon::query()
                            ->where('id', $actual->id)
                            ->update(['ultima_importacion_id' => $importacion->id]);
                        $sinCambio++;
                        continue;
                    }

                    // Campos que el usuario editó a mano: no se sobrescriben con el archivo
                    foreach ((array) ($actual->campos_manuales ?? []) as $campoManual) {
                        unset($payload[$campoManual]);
                    }

                    // Una sola línea por vagón: guarda el estado anterior en historial y luego actualiza
                    VagonHistorial::registrar(
                        $actual,
                        $payload,
                        'importacion',
                        (int) $importacion->id,
                        $usuarioId
                    );

                    $payload['ultima_actualizacion_at'] = now();
                    $actual->fill($payload);
                    $actual->save();
                    $existentes->put($equipo, $actual);
                    $actualizados++;
                } catch (\Throwable $e) {
                    $errores++;
                    $detalleErrores[] = "Fila {$filas}: ".$e->getMessage();
                }
            }

            $importacion->update([
                'filas_leidas' => $filas,
                'insertados' => $insertados,
                'actualizados' => $actualizados,
                'sin_cambio' => $sinCambio,
                'errores' => $errores,
                'detalle_errores' => $detalleErrores ? implode("\n", array_slice($detalleErrores, 0, 50)) : null,
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return [
            'importacion' => $importacion->fresh(),
            'insertados' => $insertados,
            'actualizados' => $actualizados,
            'sin_cambio' => $sinCambio,
            'errores' => $errores,
            'filas_leidas' => $filas,
        ];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function leerFilasCsv(string $path): array
    {
        $fh = fopen($path, 'r');
        if ($fh === false) {
            throw new \RuntimeException('No se pudo leer el CSV.');
        }

        $firstLine = fgets($fh);
        if ($firstLine === false) {
            fclose($fh);
            throw new \RuntimeException('El archivo está vacío.');
        }
        rewind($fh);

        $delim = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
        $rows = [];
        while (($row = fgetcsv($fh, 0, $delim)) !== false) {
            $rows[] = $row;
        }
        fclose($fh);

        return $rows;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function leerFilasExcel(string $path): array
    {
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $sheet = $reader->load($path)->getActiveSheet();
        $rows = [];
        foreach ($sheet->toArray(null, true, true, false) as $row) {
            $rows[] = array_map(fn ($c) => $c === null ? '' : $c, $row);
        }

        return $rows;
    }

    private function normalizarEncabezado(string $h): string
    {
        $h = trim($h);
        $h = preg_replace('/^\xEF\xBB\xBF/', '', $h) ?? $h;
        // NBSP y espacios raros
        $h = str_replace(["\xc2\xa0", "\u{00A0}"], ' ', $h);
        $h = preg_replace('/\s+/', ' ', $h) ?? $h;

        return trim($h);
    }

    /**
     * @param  array<int,string>  $header
     * @return array<string,int>
     */
    private function resolverMapaColumnas(array $header): array
    {
        $map = [];
        $tipoEspecificoCount = 0;

        foreach ($header as $i => $nombre) {
            $key = self::COLUMN_MAP[$nombre] ?? null;
            if ($key === null) {
                // Fuzzy: quitar acentos
                $sinAcentos = Str::ascii($nombre);
                $key = self::COLUMN_MAP[$sinAcentos] ?? self::COLUMN_MAP[$nombre] ?? null;
                if ($key === null) {
                    foreach (self::COLUMN_MAP as $label => $col) {
                        if (strcasecmp(Str::ascii($label), $sinAcentos) === 0) {
                            $key = $col;
                            break;
                        }
                    }
                }
            }

            if ($key === 'tipo_especifico_equipo') {
                $tipoEspecificoCount++;
                if ($tipoEspecificoCount > 1) {
                    $key = 'tipo_especifico_equipo_2';
                }
            }

            // Estatus del Viaje puede venir con NBSP
            if ($key === null && str_contains(mb_strtolower($nombre), 'estatus') && str_contains(mb_strtolower($nombre), 'viaje')) {
                $key = 'estatus_viaje';
            }

            if ($key !== null && ! isset($map[$key])) {
                $map[$key] = $i;
            }
        }

        return $map;
    }

    /**
     * @param  array<int,mixed>  $row
     * @param  array<string,int>  $mapIndices
     * @return array<string,mixed>
     */
    private function mapearFila(array $row, array $mapIndices): array
    {
        $out = [];
        foreach ($mapIndices as $col => $idx) {
            $raw = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
            if ($raw === '') {
                $out[$col] = null;
                continue;
            }

            if (in_array($col, self::DATETIME_FIELDS, true)) {
                $out[$col] = $this->parseFecha($raw);
                continue;
            }
            if (in_array($col, self::NUMERIC_FIELDS, true)) {
                $out[$col] = $this->parseNumero($raw);
                continue;
            }
            $out[$col] = mb_substr($raw, 0, 160);
        }

        return $out;
    }

    private function parseFecha(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        $formats = [
            'M d, Y H:i',
            'M d, Y H:i:s',
            'Y-m-d H:i:s',
            'Y-m-d H:i',
            'Y-m-d',
            'd/m/Y H:i',
            'd/m/Y',
        ];

        foreach ($formats as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $raw);
                if ($dt !== false) {
                    return $dt->format('Y-m-d H:i:s');
                }
            } catch (\Throwable $e) {
                // continue
            }
        }

        try {
            return Carbon::parse($raw)->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function parseNumero(string $raw): ?float
    {
        $raw = str_replace([',', ' '], ['', ''], trim($raw));
        if ($raw === '' || ! is_numeric($raw)) {
            return null;
        }

        return (float) $raw;
    }

    /**
     * @param  array<int,mixed>  $row
     */
    private function filaVacia(array $row): bool
    {
        foreach ($row as $c) {
            if (trim((string) $c) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string,mixed>  $payload
     */
    private function hashContenido(array $payload): string
    {
        $copy = $payload;
        unset($copy['contenido_hash'], $copy['ultima_importacion_id'], $copy['ultima_actualizacion_at']);
        ksort($copy);

        return hash('sha256', json_encode($copy, JSON_UNESCAPED_UNICODE));
    }
}
