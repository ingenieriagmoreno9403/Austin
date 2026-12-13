@extends('layouts.app')
@section('content')
<link href="{{ asset('css/vistas.css') }}" rel="stylesheet">
<style>
    .docs-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
        margin-top: 0.4rem;
    }
    .docs-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        border-radius: 999px;
        padding: 0.18rem 0.55rem;
        font-size: 0.72rem;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
    }
    .docs-pill--ok { background: #dcfce7; color: #166534; }
    .docs-pill--warn { background: #fef3c7; color: #92400e; }
    .docs-pill--bad { background: #fee2e2; color: #991b1b; }
    .docs-pill--muted { background: #f1f5f9; color: #475569; }
    .docs-pill--dark { background: #0f172a; color: #fff; }
    .docs-pill--yes { background: #e2e8f0; color: #0f172a; }
    .docs-note {
        display: flex;
        align-items: flex-start;
        gap: 0.6rem;
        background: #f0f9ff;
        border: 1px solid #e0f2fe;
        color: #0c4a6e;
        border-radius: 14px;
        padding: 0.75rem 0.95rem;
        font-size: 0.84rem;
        margin-bottom: 1rem;
    }
    .docs-note i { margin-top: 0.15rem; color: #0284c7; }
    .docs-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .docs-card__body { padding: 0.35rem 0.35rem 0.85rem; }
    .docs-table { width: 100%; margin: 0; border-collapse: collapse; }
    .docs-table th {
        background: #f8fafc;
        color: #64748b;
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        padding: 0.75rem 0.7rem;
        border-bottom: 1px solid #e5e7eb;
        white-space: nowrap;
    }
    .docs-table td {
        padding: 0.7rem;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        font-size: 0.88rem;
        color: #0f172a;
    }
    .docs-table tbody tr:last-child td { border-bottom: 0; }
    .docs-table tbody tr.is-missing { background: #fff7f7; }
    .docs-name { font-weight: 700; }
    .docs-table .form-control {
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        min-height: 34px;
        font-size: 0.8rem;
        background: #fff;
    }
    .docs-ver {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        color: #0369a1;
        font-weight: 700;
        font-size: 0.82rem;
        text-decoration: none;
    }
    .docs-ver:hover { color: #0c4a6e; }
    .docs-dash { color: #cbd5e1; }
    .docs-foot {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        flex-wrap: wrap;
        padding: 0.85rem 0.7rem 0.2rem;
    }
    .docs-foot small { color: #64748b; }
    .docs-page .compras-kpi__value.is-date {
        font-size: 1.05rem;
        letter-spacing: 0;
    }
    @media (max-width: 768px) {
        .docs-foot { align-items: stretch; }
    }
</style>

@php
    $totalDocs = $matriz->count();
    $cargados = $matriz->where('cargado', true)->count();
    $faltan = $matriz->filter(fn ($row) => $row->obligatorio && ! $row->cargado)->count();
    $pillClase = 'docs-pill--bad';
    if (! empty($estado['completo'])) {
        $pillClase = 'docs-pill--ok';
    } elseif (str_contains((string) ($estado['clase'] ?? ''), 'warning')) {
        $pillClase = 'docs-pill--warn';
    }
    $contratoClase = 'docs-pill--muted';
    if (($estado['contrato_estado'] ?? '') === 'ok') {
        $contratoClase = 'docs-pill--ok';
    } elseif (($estado['contrato_estado'] ?? '') === 'por_vencer') {
        $contratoClase = 'docs-pill--warn';
    } elseif (in_array($estado['contrato_estado'] ?? '', ['vencido', 'sin_contrato'], true)) {
        $contratoClase = 'docs-pill--bad';
    }
@endphp

<div class="container-fluid format_page docs-page">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center header flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <div class="header-icon me-3">
                        <i class="fa-solid fa-file-lines"></i>
                    </div>
                    <div>
                        <h2 class="mb-0 text-marino fw-bold">Mis documentos</h2>
                        <p class="text-muted mb-0">{{ $proveedor->nombre ?? 'Carga la documentación de tu empresa.' }}</p>
                        <div class="docs-pills">
                            <span class="docs-pill {{ $pillClase }}">{{ $estado['etiqueta'] }}</span>
                            @if(!empty($estado['contrato_fin']))
                                <span class="docs-pill {{ $contratoClase }}">
                                    Contrato vence: {{ \Carbon\Carbon::parse($estado['contrato_fin'])->format('d/m/Y') }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="header-actions d-flex align-items-center gap-2">
                    <a href="{{ route('ext_licitaciones') }}" class="btn btn-outline-secondary">
                        <i class="fa-solid fa-scale-balanced"></i> Mis licitaciones
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success py-2">{{ session('success') }}</div> @endif
    @if(session('warningBD')) <div class="alert alert-warning py-2">{{ session('warningBD') }}</div> @endif

    <div class="row g-3 compras-kpi-row">
        <div class="col-6 col-md-3">
            <div class="compras-kpi compras-kpi--info">
                <div class="compras-kpi__body">
                    <span class="compras-kpi__label">Documentos</span>
                    <span class="compras-kpi__value">{{ $totalDocs }}</span>
                </div>
                <div class="compras-kpi__icon" aria-hidden="true"><i class="fa-solid fa-folder-open"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="compras-kpi compras-kpi--success">
                <div class="compras-kpi__body">
                    <span class="compras-kpi__label">Cargados</span>
                    <span class="compras-kpi__value">{{ $cargados }}</span>
                </div>
                <div class="compras-kpi__icon" aria-hidden="true"><i class="fa-solid fa-circle-check"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="compras-kpi {{ $faltan > 0 ? 'compras-kpi--danger' : 'compras-kpi--success' }}">
                <div class="compras-kpi__body">
                    <span class="compras-kpi__label">Obligatorios faltantes</span>
                    <span class="compras-kpi__value">{{ $faltan }}</span>
                </div>
                <div class="compras-kpi__icon" aria-hidden="true"><i class="fa-solid fa-triangle-exclamation"></i></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="compras-kpi {{ $contratoClase === 'docs-pill--ok' ? 'compras-kpi--success' : ($contratoClase === 'docs-pill--warn' ? 'compras-kpi--warning' : 'compras-kpi--secondary') }}">
                <div class="compras-kpi__body">
                    <span class="compras-kpi__label">Vigencia del contrato</span>
                    <span class="compras-kpi__value is-date">
                        {{ !empty($estado['contrato_fin']) ? \Carbon\Carbon::parse($estado['contrato_fin'])->format('d/m/Y') : '—' }}
                    </span>
                </div>
                <div class="compras-kpi__icon" aria-hidden="true"><i class="fa-solid fa-file-contract"></i></div>
            </div>
        </div>
    </div>

    <div class="docs-note">
        <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
        <span>
            Debes tener la documentación obligatoria y el contrato vigente para poder ser invitado a licitaciones.
            La vigencia del <strong>Contrato</strong> la define Compras al editar el proveedor.
        </span>
    </div>

    <div class="docs-card">
        <div class="docs-card__body">
            <form method="post" action="{{ route('ext_documentos.store') }}" enctype="multipart/form-data" id="formDocsLote">
                @csrf
                <input type="hidden" name="modo" value="lote">
                <div class="table-responsive">
                    <table class="docs-table">
                        <thead>
                            <tr>
                                <th>Documento</th>
                                <th>Obligatorio</th>
                                <th>Estado</th>
                                <th>Vigencia actual</th>
                                <th>Archivo</th>
                                <th>Nueva vigencia</th>
                                <th>Archivo a subir</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($matriz as $row)
                                <tr class="{{ ($row->obligatorio && ! $row->cargado) ? 'is-missing' : '' }}">
                                    <td>
                                        <span class="docs-name">{{ $row->nombre }}</span>
                                        @if($row->es_contrato) <span class="docs-pill docs-pill--dark ms-1">Contrato</span> @endif
                                    </td>
                                    <td>
                                        @if($row->obligatorio)
                                            <span class="docs-pill docs-pill--yes">Sí</span>
                                        @else
                                            <span class="docs-pill docs-pill--muted">No</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($row->cargado)
                                            <span class="docs-pill docs-pill--ok">Cargado</span>
                                        @elseif($row->obligatorio)
                                            <span class="docs-pill docs-pill--bad">Falta</span>
                                        @else
                                            <span class="docs-pill docs-pill--muted">Opcional</span>
                                        @endif
                                    </td>
                                    <td>{{ $row->vigencia ? \Carbon\Carbon::parse($row->vigencia)->format('d/m/Y') : '—' }}</td>
                                    <td>
                                        @if($row->archivo)
                                            <a class="docs-ver" href="{{ asset($row->archivo) }}" target="_blank">
                                                <i class="fa-solid fa-eye"></i> Ver
                                            </a>
                                        @else
                                            <span class="docs-dash">—</span>
                                        @endif
                                    </td>
                                    <td style="min-width:150px">
                                        @if($row->es_contrato)
                                            <span class="small text-muted">Definida por Compras</span>
                                        @else
                                            <input type="date"
                                                   name="vigencias[{{ $row->tipo_id }}]"
                                                   id="vigencia_{{ $row->tipo_id }}"
                                                   class="form-control form-control-sm"
                                                   value="{{ $row->vigencia }}"
                                                   form="formDocsLote"
                                                   title="Vigencia">
                                        @endif
                                    </td>
                                    <td style="min-width:220px">
                                        <input type="file"
                                               name="archivos[{{ $row->tipo_id }}]"
                                               id="archivo_{{ $row->tipo_id }}"
                                               class="form-control form-control-sm"
                                               accept=".pdf,.jpg,.jpeg,.png"
                                               form="formDocsLote">
                                    </td>
                                    <td>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-secondary js-subir-uno"
                                                data-tipo="{{ $row->tipo_id }}"
                                                data-contrato="{{ $row->es_contrato ? 1 : 0 }}">
                                            Subir
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">No hay tipos de documento configurados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="docs-foot">
                    <small>Puedes cargar varios y usar «Guardar todos», o «Subir» en cada línea.</small>
                    <button type="submit" class="btn btn-baseColor">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Guardar todos los seleccionados
                    </button>
                </div>
            </form>

            <form method="post" action="{{ route('ext_documentos.store') }}" enctype="multipart/form-data" id="formDocsUno" class="d-none">
                @csrf
                <input type="hidden" name="modo" value="uno">
                <input type="hidden" name="tipo_id" id="uno_tipo_id">
                <input type="date" name="vigencia" id="uno_vigencia">
                <input type="file" name="archivo" id="uno_archivo">
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const formUno = document.getElementById('formDocsUno');
    const tipoInput = document.getElementById('uno_tipo_id');
    const vigenciaInput = document.getElementById('uno_vigencia');
    const archivoInput = document.getElementById('uno_archivo');

    document.querySelectorAll('.js-subir-uno').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const tipoId = btn.getAttribute('data-tipo');
            const esContrato = btn.getAttribute('data-contrato') === '1';
            const fileEl = document.getElementById('archivo_' + tipoId);
            const vigEl = document.getElementById('vigencia_' + tipoId);

            if (!fileEl || !fileEl.files || !fileEl.files.length) {
                alert('Selecciona un archivo en esa línea antes de subir.');
                return;
            }

            const dt = new DataTransfer();
            dt.items.add(fileEl.files[0]);
            archivoInput.files = dt.files;
            tipoInput.value = tipoId;
            vigenciaInput.value = (!esContrato && vigEl) ? vigEl.value : '';
            formUno.submit();
        });
    });
})();
</script>
@endsection
