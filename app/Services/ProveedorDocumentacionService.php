<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProveedorDocumentacionService
{
    /** Días de anticipación para considerar contrato “por vencer”. */
    public const DIAS_POR_VENCER = 30;

    private ?Collection $tiposCache = null;

    public function tiposActivos(): Collection
    {
        if ($this->tiposCache === null) {
            $this->tiposCache = DB::table('tbl_prov_doc_tipos')
                ->where('activo', 1)
                ->orderBy('orden')
                ->orderBy('id')
                ->get();
        }

        return $this->tiposCache;
    }

    public function tiposObligatorios(): Collection
    {
        return $this->tiposActivos()->where('obligatorio', 1)->values();
    }

    /**
     * Estado documental de un proveedor para elegibilidad.
     *
     * @return array{
     *   completo: bool,
     *   puede_invitar: bool,
     *   faltantes: array<int, string>,
     *   contrato_fin: ?string,
     *   contrato_estado: string,
     *   etiqueta: string,
     *   clase: string
     * }
     */
    public function estado(int $proveedorId): array
    {
        return $this->mapaEstados([$proveedorId])[$proveedorId];
    }

    /**
     * @param  Collection<int, object>  $docs
     */
    private function evaluarEstado(Collection $tipos, Collection $docs, ?object $ficha): array
    {
        $faltantes = [];
        foreach ($tipos->where('obligatorio', 1) as $tipo) {
            $doc = $this->docDeTipo($docs, (int) $tipo->id, (string) $tipo->clave, (string) $tipo->nombre);
            $tieneArchivo = $doc && ! empty($doc->archivo);
            if (! $tieneArchivo) {
                if ((int) $tipo->es_contrato === 1 && $ficha && ! empty($ficha->contrato_archivo)) {
                    continue;
                }
                $faltantes[] = $tipo->nombre;
            }
        }

        $contratoFin = ($ficha && ! empty($ficha->contrato_fin)) ? (string) $ficha->contrato_fin : null;
        if (! $contratoFin) {
            $tipoContrato = $tipos->first(fn ($t) => (int) $t->es_contrato === 1);
            if ($tipoContrato) {
                $doc = $this->docDeTipo($docs, (int) $tipoContrato->id, (string) $tipoContrato->clave, (string) $tipoContrato->nombre);
                if ($doc && ! empty($doc->vigencia)) {
                    $contratoFin = (string) $doc->vigencia;
                }
            }
        }
        $contratoEstado = $this->estadoContrato($contratoFin);

        // sin_contrato solo bloquea si hay tipo contrato obligatorio
        $tieneContratoObligatorio = $tipos->contains(fn ($t) => (int) $t->obligatorio === 1 && (int) $t->es_contrato === 1);
        if ($contratoEstado === 'sin_contrato' && ! $tieneContratoObligatorio) {
            $contratoEstado = 'ok';
        }

        $contratoBloquea = in_array($contratoEstado, ['vencido', 'por_vencer', 'sin_contrato'], true);
        $completo = $faltantes === [] && ! $contratoBloquea;
        $puedeInvitar = $completo;

        if ($faltantes !== []) {
            $etiqueta = 'Docs incompletos';
            $clase = 'bg-danger';
        } elseif ($contratoEstado === 'vencido') {
            $etiqueta = 'Contrato vencido';
            $clase = 'bg-danger';
        } elseif ($contratoEstado === 'por_vencer') {
            $etiqueta = 'Contrato por vencer';
            $clase = 'bg-warning text-dark';
        } elseif ($contratoEstado === 'sin_contrato') {
            $etiqueta = 'Sin contrato';
            $clase = 'bg-danger';
        } else {
            $etiqueta = 'Documentación completa';
            $clase = 'bg-success';
        }

        return [
            'completo' => $completo,
            'puede_invitar' => $puedeInvitar,
            'faltantes' => $faltantes,
            'contrato_fin' => $contratoFin,
            'contrato_estado' => $contratoEstado,
            'etiqueta' => $etiqueta,
            'clase' => $clase,
        ];
    }

    /**
     * @return array<int, array>
     */
    public function mapaEstados(array $proveedorIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $proveedorIds))));
        if ($ids === []) {
            return [];
        }

        $tipos = $this->tiposActivos();
        $docsPorProv = DB::table('tblproveedor_documentos')
            ->whereIn('proveedor_id', $ids)
            ->get()
            ->groupBy(fn ($doc) => (int) $doc->proveedor_id);
        $fichas = DB::table('tblprovedores')
            ->whereIn('id', $ids)
            ->get(['id', 'contrato_fin', 'contrato_archivo'])
            ->keyBy(fn ($ficha) => (int) $ficha->id);

        $out = [];
        foreach ($ids as $id) {
            $out[$id] = $this->evaluarEstado(
                $tipos,
                $docsPorProv->get($id, collect()),
                $fichas->get($id)
            );
        }

        return $out;
    }

    public function matrizDocumentos(int $proveedorId): Collection
    {
        $tipos = $this->tiposActivos();
        $docs = DB::table('tblproveedor_documentos')
            ->where('proveedor_id', $proveedorId)
            ->get();

        return $tipos->map(function ($tipo) use ($docs, $proveedorId) {
            $doc = $this->docDeTipo($docs, (int) $tipo->id, (string) $tipo->clave, (string) $tipo->nombre);
            $archivo = $doc->archivo ?? null;
            $vigencia = $doc->vigencia ?? null;

            if ((int) $tipo->es_contrato === 1) {
                $prov = DB::table('tblprovedores')->where('id', $proveedorId)->first(['contrato_archivo', 'contrato_fin']);
                if ($prov) {
                    if (empty($archivo) && ! empty($prov->contrato_archivo)) {
                        $archivo = $prov->contrato_archivo;
                    }
                    // Siempre la fecha de Editar proveedor.
                    $vigencia = ! empty($prov->contrato_fin) ? $prov->contrato_fin : null;
                }
            }

            return (object) [
                'tipo_id' => (int) $tipo->id,
                'nombre' => $tipo->nombre,
                'obligatorio' => (bool) $tipo->obligatorio,
                'es_contrato' => (bool) $tipo->es_contrato,
                'doc_id' => $doc->id ?? null,
                'archivo' => $archivo,
                'vigencia' => $vigencia,
                'cargado' => ! empty($archivo),
            ];
        });
    }

    public function guardarDocumento(
        int $proveedorId,
        int $tipoId,
        $archivo,
        ?string $vigencia,
        ?int $userId
    ): void {
        $tipo = DB::table('tbl_prov_doc_tipos')->where('id', $tipoId)->where('activo', 1)->first();
        if (! $tipo) {
            throw new \InvalidArgumentException('Tipo de documento no válido.');
        }

        $ruta = $this->guardarArchivo($archivo, $proveedorId, (string) ($tipo->clave ?: 'doc'));
        if (! $ruta) {
            throw new \InvalidArgumentException('Archivo no válido (PDF/JPG/PNG).');
        }

        // La vigencia del contrato se captura en Editar proveedor (contrato_fin).
        if ((int) $tipo->es_contrato === 1) {
            $contratoFin = DB::table('tblprovedores')->where('id', $proveedorId)->value('contrato_fin');
            $vigencia = $contratoFin ?: null;
        }

        $existente = DB::table('tblproveedor_documentos')
            ->where('proveedor_id', $proveedorId)
            ->where('tipo_id', $tipoId)
            ->first();

        $payload = [
            'nombre' => $tipo->nombre,
            'tipo_id' => $tipoId,
            'vigencia' => $vigencia ?: null,
            'archivo' => $ruta,
            'uploaded_by' => $userId,
            'updated_at' => now(),
        ];

        if ($existente) {
            if (! empty($existente->archivo)) {
                $old = public_path($existente->archivo);
                if (is_file($old)) {
                    @unlink($old);
                }
            }
            DB::table('tblproveedor_documentos')->where('id', $existente->id)->update($payload);
        } else {
            $payload['proveedor_id'] = $proveedorId;
            $payload['created_at'] = now();
            DB::table('tblproveedor_documentos')->insert($payload);
        }

        if ((int) $tipo->es_contrato === 1) {
            // Solo actualiza el archivo; la fecha se mantiene desde Editar proveedor.
            DB::table('tblprovedores')->where('id', $proveedorId)->update([
                'contrato_archivo' => $ruta,
            ]);
        }
    }

    /**
     * Guarda varios documentos en una sola operación.
     * $archivos: [tipo_id => UploadedFile], $vigencias: [tipo_id => date|null]
     *
     * @return array{ok:int, errores:string[]}
     */
    public function guardarDocumentosLote(
        int $proveedorId,
        array $archivos,
        array $vigencias,
        ?int $userId
    ): array {
        $ok = 0;
        $errores = [];

        foreach ($archivos as $tipoId => $archivo) {
            if (! $archivo || ! method_exists($archivo, 'isValid') || ! $archivo->isValid()) {
                continue;
            }

            $tipoId = (int) $tipoId;
            $vigencia = $vigencias[$tipoId] ?? ($vigencias[(string) $tipoId] ?? null);
            $vigencia = $vigencia !== '' ? $vigencia : null;

            $tipo = DB::table('tbl_prov_doc_tipos')->where('id', $tipoId)->where('activo', 1)->first();
            if (! $tipo) {
                $errores[] = "Tipo #{$tipoId} no válido.";
                continue;
            }

            try {
                $this->guardarDocumento($proveedorId, $tipoId, $archivo, $vigencia, $userId);
                $ok++;
            } catch (\InvalidArgumentException $e) {
                $errores[] = "{$tipo->nombre}: {$e->getMessage()}";
            }
        }

        return ['ok' => $ok, 'errores' => $errores];
    }

    private function docDeTipo(Collection $docs, int $tipoId, string $clave, string $nombre)
    {
        $byTipo = $docs->first(fn ($d) => (int) ($d->tipo_id ?? 0) === $tipoId);
        if ($byTipo) {
            return $byTipo;
        }

        return $docs->first(function ($d) use ($clave, $nombre) {
            $n = mb_strtolower(trim((string) ($d->nombre ?? '')));

            return $n === mb_strtolower($nombre)
                || ($clave !== '' && str_contains($n, mb_strtolower($clave)));
        });
    }

    private function fechaContrato(int $proveedorId, Collection $tipos, Collection $docs): ?string
    {
        // Fuente de verdad: Editar proveedor (contrato_fin).
        $fin = DB::table('tblprovedores')->where('id', $proveedorId)->value('contrato_fin');
        if ($fin) {
            return (string) $fin;
        }

        $tipoContrato = $tipos->first(fn ($t) => (int) $t->es_contrato === 1);
        if ($tipoContrato) {
            $doc = $this->docDeTipo($docs, (int) $tipoContrato->id, (string) $tipoContrato->clave, (string) $tipoContrato->nombre);
            if ($doc && ! empty($doc->vigencia)) {
                return (string) $doc->vigencia;
            }
        }

        return null;
    }

    /**
     * Sincroniza la vigencia del documento-contrato con contrato_fin de la ficha.
     */
    public function sincronizarVigenciaContrato(int $proveedorId): void
    {
        $fin = DB::table('tblprovedores')->where('id', $proveedorId)->value('contrato_fin');
        $tipoContrato = DB::table('tbl_prov_doc_tipos')
            ->where('activo', 1)
            ->where('es_contrato', 1)
            ->first();

        if (! $tipoContrato) {
            return;
        }

        DB::table('tblproveedor_documentos')
            ->where('proveedor_id', $proveedorId)
            ->where('tipo_id', $tipoContrato->id)
            ->update([
                'vigencia' => $fin ?: null,
                'updated_at' => now(),
            ]);
    }

    /**
     * Secuencia de órdenes de compra generadas bajo el acuerdo/contrato vigente del proveedor.
     *
     * @return array{
     *   tiene_periodo: bool,
     *   inicio: ?string,
     *   fin: ?string,
     *   tope: ?float,
     *   oc_max: ?int,
     *   total_oc: int,
     *   consumo: float,
     *   disponible: ?float,
     *   pct_consumo: ?float,
     *   excede_tope: bool,
     *   ordenes: list<object>
     * }
     */
    public function secuenciaAcuerdo(int $proveedorId): array
    {
        $cols = ['contrato_inicio', 'contrato_fin', 'contrato_valor'];
        if (\Illuminate\Support\Facades\Schema::hasColumn('tblprovedores', 'contrato_oc_max')) {
            $cols[] = 'contrato_oc_max';
        }
        $prov = DB::table('tblprovedores')->where('id', $proveedorId)->first($cols);

        $inicio = $prov->contrato_inicio ?? null;
        $fin = $prov->contrato_fin ?? null;
        $tope = $prov && $prov->contrato_valor !== null && $prov->contrato_valor !== ''
            ? round((float) $prov->contrato_valor, 2)
            : null;
        $ocMax = ($prov && isset($prov->contrato_oc_max) && $prov->contrato_oc_max !== null)
            ? (int) $prov->contrato_oc_max
            : null;

        $q = DB::table('tblordencompra_enc as e')
            ->leftJoin('tblordencompra_det as d', 'd.orden_compra_id', '=', 'e.id')
            ->where('e.proveedor_id', $proveedorId)
            ->where(function ($w) {
                $w->whereNull('e.estado')
                    ->orWhere('e.estado', '!=', 'rechazado');
            });

        if ($inicio) {
            $q->whereDate('e.fecha_creacion', '>=', $inicio);
        }
        if ($fin) {
            $q->whereDate('e.fecha_creacion', '<=', $fin);
        }

        $filas = $q
            ->selectRaw('e.id, e.folio, e.nombre, e.estado, e.fecha_creacion, e.referencia_licitacion_id')
            ->selectRaw('COALESCE(SUM(IFNULL(d.cantidad, 0) * IFNULL(d.costo, 0)), 0) as importe')
            ->groupBy('e.id', 'e.folio', 'e.nombre', 'e.estado', 'e.fecha_creacion', 'e.referencia_licitacion_id')
            ->orderBy('e.fecha_creacion')
            ->orderBy('e.id')
            ->get();

        $ordenes = [];
        $consumo = 0.0;
        $seq = 0;
        foreach ($filas as $fila) {
            $seq++;
            $importe = round((float) $fila->importe, 2);
            $consumo += $importe;
            $ordenes[] = (object) [
                'secuencia' => $seq,
                'id' => (int) $fila->id,
                'folio' => $fila->folio,
                'nombre' => $fila->nombre,
                'estado' => $fila->estado,
                'fecha' => $fila->fecha_creacion,
                'importe' => $importe,
                'licitacion_id' => $fila->referencia_licitacion_id,
            ];
        }

        $consumo = round($consumo, 2);
        $disponible = $tope !== null ? round($tope - $consumo, 2) : null;
        $pct = ($tope !== null && $tope > 0) ? round(($consumo / $tope) * 100, 1) : null;

        return [
            'tiene_periodo' => (bool) ($inicio || $fin || $tope !== null),
            'inicio' => $inicio ? (string) $inicio : null,
            'fin' => $fin ? (string) $fin : null,
            'tope' => $tope,
            'oc_max' => $ocMax,
            'total_oc' => $seq,
            'consumo' => $consumo,
            'disponible' => $disponible,
            'pct_consumo' => $pct,
            'excede_tope' => $tope !== null && $tope > 0 && $consumo > $tope,
            'ordenes' => $ordenes,
        ];
    }

    private function estadoContrato(?string $fechaFin): string
    {
        if (! $fechaFin) {
            return 'sin_contrato';
        }

        $fin = Carbon::parse($fechaFin)->startOfDay();
        $hoy = Carbon::today();
        if ($fin->lt($hoy)) {
            return 'vencido';
        }
        if ($fin->lte($hoy->copy()->addDays(self::DIAS_POR_VENCER))) {
            return 'por_vencer';
        }

        return 'vigente';
    }

    private function guardarArchivo($archivo, int $id, string $prefijo): ?string
    {
        if (! $archivo || ! method_exists($archivo, 'isValid') || ! $archivo->isValid()) {
            return null;
        }

        $ext = strtolower($archivo->getClientOriginalExtension() ?: '');
        if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            return null;
        }

        $dir = public_path('archivos/proveedores/'.$id);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $nombre = $prefijo.'_'.date('YmdHis').'.'.$ext;
        $archivo->move($dir, $nombre);

        return 'archivos/proveedores/'.$id.'/'.$nombre;
    }
}
