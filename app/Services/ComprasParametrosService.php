<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ComprasParametrosService
{
    /** @var array<string, mixed>|null */
    private ?array $cache = null;

    public function disponibles(): bool
    {
        return Schema::hasTable('tbl_compras_parametros');
    }

    /**
     * @return Collection<int, object>
     */
    public function todos(): Collection
    {
        if (! $this->disponibles()) {
            return collect();
        }

        return DB::table('tbl_compras_parametros')
            ->orderBy('grupo')
            ->orderBy('orden')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<string, Collection<int, object>>
     */
    public function porGrupo(): array
    {
        return $this->todos()->groupBy('grupo')->all();
    }

    public function get(string $clave, mixed $default = null): mixed
    {
        $mapa = $this->mapa();
        if (! array_key_exists($clave, $mapa)) {
            return $default;
        }

        return $this->cast($mapa[$clave]['tipo'], $mapa[$clave]['valor']);
    }

    public function getFloat(string $clave, float $default = 0.0): float
    {
        return (float) $this->get($clave, $default);
    }

    public function getInt(string $clave, int $default = 0): int
    {
        return (int) round((float) $this->get($clave, $default));
    }

    /**
     * @param  array<string, mixed>  $valores  clave => valor crudo del form
     */
    public function guardarMuchos(array $valores, ?string $usuario = null): void
    {
        if (! $this->disponibles()) {
            return;
        }

        $now = now();
        $known = DB::table('tbl_compras_parametros')->pluck('tipo', 'clave');

        foreach ($valores as $clave => $valor) {
            if (! $known->has($clave)) {
                continue;
            }
            $tipo = (string) $known[$clave];
            $normalizado = $this->normalizarEntrada($tipo, $valor);
            DB::table('tbl_compras_parametros')->where('clave', $clave)->update([
                'valor' => $normalizado,
                'updated_by' => $usuario,
                'updated_at' => $now,
            ]);
        }

        $this->cache = null;
    }

    /**
     * @return array<string, array{valor:?string,tipo:string}>
     */
    private function mapa(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        if (! $this->disponibles()) {
            return $this->cache = [];
        }

        $this->cache = [];
        foreach (DB::table('tbl_compras_parametros')->get(['clave', 'valor', 'tipo']) as $row) {
            $this->cache[$row->clave] = [
                'valor' => $row->valor,
                'tipo' => (string) $row->tipo,
            ];
        }

        return $this->cache;
    }

    private function cast(string $tipo, mixed $valor): mixed
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        return match ($tipo) {
            'integer' => (int) round((float) $valor),
            'money', 'number', 'percent' => (float) $valor,
            default => (string) $valor,
        };
    }

    private function normalizarEntrada(string $tipo, mixed $valor): string
    {
        if ($valor === null || $valor === '') {
            return '';
        }

        $num = (float) str_replace([',', ' '], ['', ''], (string) $valor);

        return match ($tipo) {
            'integer' => (string) (int) round($num),
            'money' => number_format($num, 2, '.', ''),
            'percent', 'number' => rtrim(rtrim(number_format($num, 4, '.', ''), '0'), '.') ?: '0',
            default => trim((string) $valor),
        };
    }
}
