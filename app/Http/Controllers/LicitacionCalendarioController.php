<?php

namespace App\Http\Controllers;

use App\Traits\MenuTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LicitacionCalendarioController extends Controller
{
    use MenuTrait;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        if (! Schema::hasTable('tbllicitacion_enc')) {
            return redirect()->route('licitaciones.index')
                ->with('warningBD', 'No existe el catálogo de licitaciones.');
        }

        $anioInicio = (int) ($request->input('desde') ?: Carbon::today()->year);
        $anioFin = (int) ($request->input('hasta') ?: ($anioInicio + 2));
        if ($anioFin < $anioInicio) {
            $anioFin = $anioInicio;
        }
        if (($anioFin - $anioInicio) > 4) {
            $anioFin = $anioInicio + 2;
        }

        $hoy = Carbon::today();
        $categorias = $this->categorias();
        $licitaciones = $this->licitacionesRango($anioInicio, $anioFin);
        $planes = $this->planes($anioInicio, $anioFin);

        $filas = [];
        foreach ($categorias as $cat) {
            if ($cat->padre_id === null) {
                $filas[] = [
                    'tipo' => 'grupo',
                    'codigo' => $cat->codigo,
                    'nombre' => $cat->nombre,
                    'id' => $cat->id,
                ];
                continue;
            }

            $celdas = [];
            for ($y = $anioInicio; $y <= $anioFin; $y++) {
                for ($m = 1; $m <= 12; $m++) {
                    $eventos = $this->eventosCelda($cat, $y, $m, $licitaciones, $planes);
                    $celdas[$y][$m] = $eventos;
                }
            }

            $filas[] = [
                'tipo' => 'item',
                'id' => $cat->id,
                'codigo' => $cat->codigo,
                'nombre' => $cat->nombre,
                'badge' => $this->badgeFila($celdas, $hoy),
                'celdas' => $celdas,
            ];
        }

        $anios = range($anioInicio, $anioFin);
        $meses = ['E', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'];

        return view('Licitacion.calendario', [
            'varpantallas' => $this->Traermenuenc(),
            'varsubmenus' => $this->Traermenudet(),
            'anioInicio' => $anioInicio,
            'anioFin' => $anioFin,
            'anios' => $anios,
            'meses' => $meses,
            'hoy' => $hoy,
            'filas' => $filas,
            'resumen' => $this->resumen($filas, $hoy),
        ]);
    }

    public function storePlan(Request $request)
    {
        if (! Schema::hasTable('tbl_lic_calendario_plan')) {
            return back()->with('error', 'No existe la tabla de plan del calendario.');
        }

        $data = $request->validate([
            'categoria_id' => 'required|integer',
            'anio' => 'required|integer|min:2020|max:2100',
            'mes' => 'required|integer|min:1|max:12',
            'etiqueta' => 'nullable|string|max:120',
            'licitacion_id' => 'nullable|integer',
        ]);

        $exists = DB::table('tbl_lic_calendario_plan')
            ->where('categoria_id', $data['categoria_id'])
            ->where('anio', $data['anio'])
            ->where('mes', $data['mes'])
            ->when(! empty($data['licitacion_id']), fn ($q) => $q->where('licitacion_id', $data['licitacion_id']))
            ->when(empty($data['licitacion_id']), fn ($q) => $q->whereNull('licitacion_id'))
            ->exists();

        if (! $exists) {
            DB::table('tbl_lic_calendario_plan')->insert([
                'categoria_id' => $data['categoria_id'],
                'anio' => $data['anio'],
                'mes' => $data['mes'],
                'etiqueta' => $data['etiqueta'] ?? null,
                'licitacion_id' => $data['licitacion_id'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()
            ->route('licitaciones.calendario', [
                'desde' => $data['anio'],
                'hasta' => $data['anio'] + 2,
            ])
            ->with('success', 'Mes programado en el calendario plurianual.');
    }

    /**
     * @return Collection<int, object>
     */
    private function categorias(): Collection
    {
        if (! Schema::hasTable('tbl_lic_calendario_categorias')) {
            // Fallback: tipos de parámetros como filas planas
            if (! Schema::hasTable('tbl_lic_param_tipos')) {
                return collect();
            }

            return DB::table('tbl_lic_param_tipos')
                ->where('activo', 1)
                ->orderBy('id')
                ->get()
                ->map(function ($t, $i) {
                    return (object) [
                        'id' => $t->id,
                        'codigo' => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                        'nombre' => $t->nombre,
                        'padre_id' => 0, // treat as items
                        'tipo_param_id' => $t->id,
                    ];
                });
        }

        return DB::table('tbl_lic_calendario_categorias')
            ->where('activo', 1)
            ->orderBy('orden')
            ->orderBy('codigo')
            ->get();
    }

    /**
     * @return Collection<int, object>
     */
    private function licitacionesRango(int $anioInicio, int $anioFin): Collection
    {
        return DB::table('tbllicitacion_enc')
            ->where(function ($q) use ($anioInicio, $anioFin) {
                $q->whereBetween(DB::raw('YEAR(fecha_limite)'), [$anioInicio, $anioFin])
                    ->orWhereBetween(DB::raw('YEAR(fecha_creacion)'), [$anioInicio, $anioFin]);
            })
            ->get([
                'id', 'folio', 'nombre', 'estado', 'fecha_creacion', 'fecha_limite',
                'tipo_param_id', 'proveedor_adjudicado_id',
            ]);
    }

    /**
     * @return Collection<int, object>
     */
    private function planes(int $anioInicio, int $anioFin): Collection
    {
        if (! Schema::hasTable('tbl_lic_calendario_plan')) {
            return collect();
        }

        return DB::table('tbl_lic_calendario_plan')
            ->whereBetween('anio', [$anioInicio, $anioFin])
            ->get();
    }

    /**
     * @param  Collection<int, object>  $licitaciones
     * @param  Collection<int, object>  $planes
     * @return list<object>
     */
    private function eventosCelda(object $cat, int $anio, int $mes, Collection $licitaciones, Collection $planes): array
    {
        $eventos = [];

        foreach ($planes as $p) {
            if ((int) $p->categoria_id !== (int) $cat->id) {
                continue;
            }
            if ((int) $p->anio !== $anio || (int) $p->mes !== $mes) {
                continue;
            }

            if ($p->licitacion_id) {
                $lic = $licitaciones->firstWhere('id', (int) $p->licitacion_id);
                if ($lic) {
                    $eventos[] = $this->eventoDesdeLic($lic);
                    continue;
                }
            }

            $eventos[] = (object) [
                'kind' => 'planeado',
                'icon' => 'square',
                'tone' => 'neutral',
                'title' => $p->etiqueta ?: 'Planeada',
                'url' => null,
                'folio' => null,
            ];
        }

        // Licitaciones reales del tipo ligado a la categoría, en ese mes (por fecha límite)
        if ($cat->tipo_param_id) {
            foreach ($licitaciones as $lic) {
                if ((int) ($lic->tipo_param_id ?? 0) !== (int) $cat->tipo_param_id) {
                    continue;
                }
                $fecha = $lic->fecha_limite ?: $lic->fecha_creacion;
                if (! $fecha) {
                    continue;
                }
                $f = Carbon::parse($fecha);
                if ((int) $f->year !== $anio || (int) $f->month !== $mes) {
                    continue;
                }
                // evitar duplicar si ya viene del plan
                $ya = false;
                foreach ($eventos as $ev) {
                    if (($ev->folio ?? null) === $lic->folio) {
                        $ya = true;
                        break;
                    }
                }
                if (! $ya) {
                    $eventos[] = $this->eventoDesdeLic($lic);
                }
            }
        }

        return $eventos;
    }

    private function eventoDesdeLic(object $lic): object
    {
        $estado = strtolower((string) $lic->estado);
        $hecha = in_array($estado, ['adjudicada', 'cerrada'], true);
        $cancelada = in_array($estado, ['cancelada', 'cancelado'], true);
        $limite = $lic->fecha_limite ? Carbon::parse($lic->fecha_limite)->startOfDay() : null;
        $hoy = Carbon::today();

        if ($cancelada) {
            $kind = 'cancelada';
            $icon = 'x';
            $tone = 'cancel';
        } elseif ($hecha) {
            $kind = 'hecha';
            $icon = 'check';
            $tone = 'ok';
        } elseif ($limite && $hoy->gt($limite)) {
            $kind = 'critico';
            $icon = 'play';
            $tone = 'bad';
        } elseif (in_array($estado, ['publicada', 'activa', 'en_proceso', 'cotizando', 'abierta'], true)
            || ($limite && $hoy->between($limite->copy()->subDays(7), $limite))) {
            $kind = 'en_curso';
            $icon = 'play';
            $tone = 'info';
        } else {
            $kind = 'a_tiempo';
            $icon = 'play';
            $tone = 'ok';
        }

        return (object) [
            'kind' => $kind,
            'icon' => $icon,
            'tone' => $tone,
            'title' => ($lic->folio ?: '').' · '.($lic->nombre ?: $estado),
            'url' => url('/licitaciones/comparar/'.$lic->id),
            'folio' => $lic->folio,
            'estado' => $estado,
        ];
    }

    /**
     * @param  array<int, array<int, list<object>>>  $celdas
     */
    private function badgeFila(array $celdas, Carbon $hoy): array
    {
        $hasCritico = false;
        $hasCurso = false;
        $hasOk = false;
        $hasPlaneado = false;

        foreach ($celdas as $anio => $meses) {
            foreach ($meses as $mes => $eventos) {
                foreach ($eventos as $ev) {
                    if ($ev->kind === 'critico') {
                        $hasCritico = true;
                    } elseif ($ev->kind === 'en_curso') {
                        $hasCurso = true;
                    } elseif (in_array($ev->kind, ['hecha', 'a_tiempo'], true)) {
                        $hasOk = true;
                    } elseif ($ev->kind === 'planeado') {
                        $hasPlaneado = true;
                    }
                }
            }
        }

        if ($hasCritico) {
            return ['tone' => 'bad', 'label' => 'Crítico', 'icon' => 'fa-triangle-exclamation'];
        }
        if ($hasCurso) {
            return ['tone' => 'info', 'label' => 'En curso', 'icon' => 'fa-clock'];
        }
        if ($hasOk) {
            return ['tone' => 'ok', 'label' => 'En tiempo', 'icon' => 'fa-check'];
        }
        if ($hasPlaneado) {
            return ['tone' => 'neutral', 'label' => 'Planeada', 'icon' => 'fa-square'];
        }

        return ['tone' => 'neutral', 'label' => 'Sin eventos', 'icon' => 'fa-minus'];
    }

    private function resumen(array $filas, Carbon $hoy): array
    {
        $critico = 0;
        $curso = 0;
        $ok = 0;
        foreach ($filas as $f) {
            if (($f['tipo'] ?? '') !== 'item') {
                continue;
            }
            $t = $f['badge']['tone'] ?? '';
            if ($t === 'bad') {
                $critico++;
            } elseif ($t === 'info') {
                $curso++;
            } elseif ($t === 'ok') {
                $ok++;
            }
        }

        return compact('critico', 'curso', 'ok');
    }
}
