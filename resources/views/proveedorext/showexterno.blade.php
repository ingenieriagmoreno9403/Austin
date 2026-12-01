@extends('layouts.app')
@section('content')

    <div class="container-fluid format_page">
        <div class="row mb-4">
            <div class="col-md-8">
                <h3 class="mt-1 animate_animated animate_backInLeft">
                    Responder a Licitación &nbsp;
                    <span class="badge bg-orange fs-6"> Folio: {{ $licitacion->folio }}</span>
                </h3>
                <p class="text-muted fs-8">Captura costos por producto y los parámetros de evaluación de esta licitación.</p>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="{{ route('licitaciones.editar',[$licitacion->id]) }}" class="btn btn-baseColor-light">
                    <i class="fa-solid fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="card mb-4">
                    <div class="card-header bg-light text-white">
                        <h6 class="text-dark mb-0">Información de la Licitación</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <p class="fs-8">
                                        <b>Nombre de la Licitación </b><br>
                                        {{ $licitacion->nombre }}
                                    </p>
                                </div>
                                <div class="mb-3">
                                    <p class="fs-8">
                                        <b>Descripción</b><br>
                                        {{ $licitacion->descripcion_detalle }}
                                    </p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <p class="fs-8">
                                                <b>Fecha de Creación</b><br>
                                                {{ \Carbon\Carbon::parse($licitacion->fecha_creacion)->format('d/m/Y') }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3 fs-8">
                                            <b>Fecha Límite</b><br>
                                            <p class="{{ \Carbon\Carbon::parse($licitacion->fecha_limite)->isPast() ? 'text-danger' : '' }}">
                                                {{ \Carbon\Carbon::parse($licitacion->fecha_limite)->format('d/m/Y') }}
                                                @php
                                                    $fechaLimite = \Carbon\Carbon::parse($licitacion->fecha_limite);
                                                    $diasRestantes = now()->diffInDays($fechaLimite, false);
                                                @endphp
                                                
                                                @if($diasRestantes < 0)
                                                    <span class="badge bg-danger">Vencida ({{ abs($diasRestantes) }} días)</span>
                                                @elseif($diasRestantes <= 3)
                                                    <span class="badge bg-warning text-dark">{{ $diasRestantes }} días restantes</span>
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3 fs-8">
                                    <b class="fw-bold">Estado Adjudicación</b>
                                    @php
                                        $estado = DB::table('tbllicitacion_proveedor')
                                            ->where('licitacion_id', $licitacion->id)
                                            ->where('proveedor_id', $proveedor_id)
                                            ->value('estado_provext');
                                            
                                        // Verificar si la licitación está adjudicada a este proveedor
                                        $isAdjudicada = ($licitacion->estado == 'adjudicada');
                                        $isAdjudicadaToThisProvider = $isAdjudicada && 
                                            ($licitacion->proveedor_adjudicado == $proveedor_id);
                                    @endphp
                                    <p class="fs-8">
                                        @if($estado == 'Enviada')
                                            <span class="badge bg-success">Enviada</span>
                                        @else
                                            <span class="badge bg-primary">Pendiente</span>
                                        @endif
                                        
                                        @if($isAdjudicadaToThisProvider)
                                            <span class="badge bg-success">Adjudicada a tu empresa</span>
                                        @elseif($isAdjudicada)
                                            <span class="badge bg-secondary">Adjudicada a otro proveedor</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @php
            $condicionesTexto = trim((string) ($condicionesTexto ?? $licitacion->condiciones ?? ''));
            $condicionesAceptadas = !empty($condicionesAceptadas);
            $condicionesRechazadas = !empty($condicionesRechazadas);
            $bloqueoPrecios = $condicionesTexto !== '' && ! $condicionesAceptadas;
        @endphp

        <div class="row mb-3">
            <div class="col-12">
                <div class="card {{ $bloqueoPrecios ? 'border-warning' : ($condicionesRechazadas ? 'border-danger' : 'border-success') }}">
                    <div class="card-header {{ $bloqueoPrecios ? 'bg-warning-subtle' : ($condicionesRechazadas ? 'bg-danger-subtle' : 'bg-success-subtle') }}">
                        <h6 class="mb-0 text-dark">
                            <i class="fa-solid fa-file-contract me-1"></i>
                            Condiciones / reglas de esta licitación
                        </h6>
                    </div>
                    <div class="card-body">
                        @if($condicionesTexto === '')
                            <div class="alert alert-info py-2 mb-0 small">
                                Esta licitación aún no tiene reglas cargadas por Compras. Puedes cotizar, pero conviene que las definan al editar la licitación.
                            </div>
                        @else
                            <p class="small text-muted mb-2">Léelas con atención. Sin aceptarlas <strong>no puedes capturar precios</strong>.</p>
                            <div class="border rounded p-3 bg-light" style="white-space: pre-wrap; max-height: 280px; overflow:auto;">{{ $condicionesTexto }}</div>

                            @if(!empty($contextoRequisicion))
                                <div class="mt-2 small text-muted">
                                    <strong>Contexto requisición:</strong> {{ $contextoRequisicion }}
                                </div>
                            @endif

                            @if($condicionesAceptadas)
                                <div class="alert alert-success py-2 mt-3 mb-0 small">
                                    <i class="fa-solid fa-check-circle me-1"></i>
                                    Aceptaste las reglas
                                    @if(!empty($condicionesAceptadasAt))
                                        el {{ \Carbon\Carbon::parse($condicionesAceptadasAt)->format('d/m/Y H:i') }}
                                    @endif.
                                    Ya puedes capturar precios.
                                </div>
                            @elseif($condicionesRechazadas)
                                <div class="alert alert-danger py-2 mt-3 mb-2 small">
                                    <i class="fa-solid fa-ban me-1"></i>
                                    Rechazaste las reglas
                                    @if(!empty($condicionesRechazadasAt))
                                        el {{ \Carbon\Carbon::parse($condicionesRechazadasAt)->format('d/m/Y H:i') }}
                                    @endif.
                                    <div class="mt-1"><strong>Motivo:</strong> {{ $condicionesRechazoMotivo ?? '—' }}</div>
                                </div>
                                <form method="post" action="{{ route('ext_licitaciones.condiciones.aceptar', [$licitacion->id, $proveedor_id]) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="fa-solid fa-check"></i> Cambiar de opinión y aceptar
                                    </button>
                                </form>
                            @else
                                <div class="row g-3 mt-2">
                                    <div class="col-md-6">
                                        <form method="post" action="{{ route('ext_licitaciones.condiciones.aceptar', [$licitacion->id, $proveedor_id]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-success w-100">
                                                <i class="fa-solid fa-check"></i> Acepto las reglas y deseo cotizar
                                            </button>
                                        </form>
                                    </div>
                                    <div class="col-md-6">
                                        <form method="post" action="{{ route('ext_licitaciones.condiciones.rechazar', [$licitacion->id, $proveedor_id]) }}">
                                            @csrf
                                            <label class="form-label small mb-1">Si no aceptas, indica el motivo</label>
                                            <textarea name="motivo" class="form-control form-control-sm mb-2" rows="2" required
                                                      placeholder="Ej. No puedo cumplir el plazo de entrega…"></textarea>
                                            <button type="submit" class="btn btn-outline-danger w-100">
                                                <i class="fa-solid fa-xmark"></i> No acepto
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header bg-light text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="text-dark mb-0">Productos Solicitados</h6>
                            <span class="badge bg-light text-dark" id="progressBadge">
                                Progreso: <span id="progressText">0/0</span>
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        @if($bloqueoPrecios)
                            <div class="alert alert-warning py-2">
                                <i class="fa-solid fa-lock me-1"></i>
                                La captura de precios está bloqueada hasta que <strong>aceptes las reglas</strong> de arriba.
                            </div>
                        @endif
                        
                        <form action="/ext_licitaciones/update/{{$licitacion->id}}/{{$proveedor_id}}" 
                              method="POST"
                              enctype="multipart/form-data" 
                              class="g-3 needs-validation form"
                              id="licitacionForm" 
                              novalidate
                              @if($bloqueoPrecios) onsubmit="alert('Debes aceptar las reglas antes de guardar precios.'); return false;" @endif>
                            @csrf

                            <!-- Campo oculto para guardar borrador -->
                            <input type="hidden" name="is_draft" id="is_draft" value="0">

                            <!-- Implementación LiveWire -->
                            @php
                                $parametrosEvalArr = ($parametrosEval ?? collect())->map(function ($p) {
                                    return [
                                        'id' => $p->id,
                                        'nombre' => $p->nombre,
                                        'peso_pct' => $p->peso_pct,
                                        'sentido' => $p->sentido,
                                        'tipo_dato' => $p->tipo_dato,
                                    ];
                                })->values()->all();
                                $scoresValores = [];
                                foreach (($scoresProveedor ?? []) as $pid => $row) {
                                    $scoresValores[(int) $pid] = is_object($row) ? $row->valor : $row;
                                }
                            @endphp
                            @livewire('licitacion-detalle-prov-ext', [
                                'detalle' => old('detalle', $detalle ?? []),
                                'sololectura' => $bloqueoPrecios,
                                'licitacion_id' => $licitacion_id,
                                'proveedor_id' => $proveedor_id,
                                'fleteInterno' => $flete_interno ?? 0,
                                'fleteExterno' => $flete_externo ?? 0,
                                'parametrosEval' => $parametrosEvalArr,
                                'paramPrecioId' => $paramPrecioId ?? null,
                                'scoresProveedor' => $scoresValores,
                                'tipoParamNombre' => optional($licitacion->tipoParam)->nombre,
                                'totalCotizadoProveedor' => $totalCotizadoProveedor ?? 0,
                            ])

                            <!-- Sección para comentarios adicionales -->
                            <div class="mt-4">
                                <h5>Información Adicional</h5>
                                <div class="mb-3">
                                    <label for="comentarios" class="form-label">Comentarios o Aclaraciones</label>
                                    <textarea name="comentarios" id="comentarios" class="form-control" rows="3" 
                                        placeholder="Incluye cualquier información adicional que consideres relevante...">{{ $comentarios ?? '' }}</textarea>
                                </div>
                                
                                @if($isAdjudicadaToThisProvider)
                                <!-- Mostrar la sección de documentos solo si la licitación está adjudicada a este proveedor -->
                                <div class="mb-3">
                                    <label for="documentacion" class="form-label">Documentación Adicional (Facturas, XML, etc.)</label>
                                    <input type="file" class="form-control" id="documentacion" name="documentacion">
                                    <div class="form-text">Como proveedor adjudicado, puedes adjuntar documentos como facturas, XML, etc. (Máx. 5MB, PDF)</div>
                                    
                                    @if(!empty($documento_adjunto))
                                        <div class="mt-2">
                                            <span class="badge bg-success">Documento adjunto</span>
                                            <a href="{{ asset('storage/licitaciones/docs/' . $documento_adjunto) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="fa-solid fa-eye"></i> Ver documento
                                            </a>
                                        </div>
                                    @endif
                                </div>
                                @endif
                            </div>
                                
                            <!-- Botones de acción -->
                            <div class="d-flex justify-content-between mt-4">
                                <div>
                                    {{-- <button type="button" class="btn btn-outline-secondary" id="btnGuardarBorrador">
                                        <i class="fa-solid fa-save"></i> Guardar borrador
                                    </button> --}}
                                </div>
                                
                                <div>
                                    <a href="{{ route('licitaciones.editar',[$licitacion->id]) }}" 
                                        class="btn btn-baseColor-light me-2 fs-8">
                                        <i class="fa-solid fa-arrow-left"></i>&nbsp; Salir
                                    </a>
                                    
                                    <button type="submit" class="btn btn-baseColor fs-8" id="btnGuardar"
                                            @if($bloqueoPrecios) disabled title="Acepta las reglas para poder guardar precios" @endif>
                                        <i class="fa-solid fa-check"></i> Guardar cambios
                                    </button>
                                    
                                    {{-- <button type="button" class="btn btn-success" id="btnEnviar">
                                        <i class="fa-solid fa-paper-plane"></i> Guardar y Enviar
                                    </button> --}}
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de confirmación para enviar -->
    <div class="modal fade" id="modalConfirmarEnvio" tabindex="-1" aria-labelledby="modalConfirmarEnvioLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="modalConfirmarEnvioLabel">Confirmar Envío</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fa-solid fa-exclamation-triangle"></i> <strong>Importante:</strong> Una vez enviada la licitación, no podrás modificar los precios.
                    </div>
                    <p>¿Estás seguro de que deseas enviar esta licitación con los siguientes datos?</p>
                    
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th class="text-end">Precio</th>
                                    <th>Marca</th>
                                </tr>
                            </thead>
                            <tbody id="resumenProductos">
                                <!-- Se completa dinámicamente con JS -->
                            </tbody>
                            <tfoot>
                                <tr class="table-primary">
                                    <th>Total</th>
                                    <th class="text-end" id="totalResumen">$0.00</th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fa-solid fa-times"></i> Cancelar
                    </button>
                    <button type="button" class="btn btn-success" id="btnConfirmarEnvio">
                        <i class="fa-solid fa-paper-plane"></i> Confirmar y Enviar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/validation.js') }}"></script>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Referencias a elementos del DOM
        const form = document.getElementById('licitacionForm');
        const btnGuardarBorrador = document.getElementById('btnGuardarBorrador');
        const btnEnviar = document.getElementById('btnEnviar');
        const btnConfirmarEnvio = document.getElementById('btnConfirmarEnvio');
        const isDraftInput = document.getElementById('is_draft');
        
        // Asegurar que los subtotales se calculen automáticamente al cargar la página
        window.addEventListener('load', function() {
            if (typeof Livewire !== 'undefined') {
                // Calcular todos los subtotales automáticamente
                Livewire.emit('calcularSubtotales');
            }
        });
        
        // Función para actualizar el progreso
        function actualizarProgreso() {
            const filas = document.querySelectorAll('table tbody tr');
            let completados = 0;
            let total = filas.length;
            
            filas.forEach(fila => {
                const inputCosto = fila.querySelector('input[wire\\:model*=".costo"]');
                if (inputCosto && parseFloat(inputCosto.value) > 0) {
                    completados++;
                }
            });
            
            const porcentaje = total > 0 ? Math.round((completados / total) * 100) : 0;
            const progressBadge = document.getElementById('progressBadge');
            const progressText = document.getElementById('progressText');
            
            progressText.textContent = `${completados}/${total} (${porcentaje}%)`;
            
            // Cambiar color según progreso
            progressBadge.className = 'badge';
            if (porcentaje === 100) {
                progressBadge.classList.add('bg-success', 'text-white');
            } else if (porcentaje > 50) {
                progressBadge.classList.add('bg-primary', 'text-white');
            } else if (porcentaje > 0) {
                progressBadge.classList.add('bg-warning', 'text-dark');
            } else {
                progressBadge.classList.add('bg-danger', 'text-white');
            }
            
            // Habilitar/deshabilitar botón de enviar
            btnEnviar.disabled = porcentaje !== 100;
            if (porcentaje !== 100) {
                btnEnviar.setAttribute('title', 'Debes completar todos los productos para enviar');
            } else {
                btnEnviar.removeAttribute('title');
            }
        }
        
        // Inicializar el progreso
        window.addEventListener('load', actualizarProgreso);
        
        // Escuchar cambios en los inputs de costo
        document.addEventListener('input', function(e) {
            if (e.target && e.target.getAttribute('wire:model') && e.target.getAttribute('wire:model').includes('.costo')) {
                actualizarProgreso();
            }
        });
        
        // Manejar guardado de borrador
        btnGuardarBorrador.addEventListener('click', function() {
            isDraftInput.value = "1";
            form.submit();
        });
        
        // Manejar clic en botón enviar para mostrar modal
        btnEnviar.addEventListener('click', function() {
            // Generar resumen de productos
            const filas = document.querySelectorAll('table tbody tr');
            const resumenProductos = document.getElementById('resumenProductos');
            let total = 0;
            
            // Limpiar contenido previo
            resumenProductos.innerHTML = '';
            
            filas.forEach(fila => {
                const inputNombre = fila.querySelector('input[wire\\:model*=".nombre"]');
                const inputCosto = fila.querySelector('input[wire\\:model*=".costo"]');
                const inputMarca = fila.querySelector('input[wire\\:model*=".marca"]');
                const inputCantidad = fila.querySelector('input[wire\\:model*=".cantidad"]');
                
                if (inputNombre && inputCosto && inputMarca && inputCantidad) {
                    const nombre = inputNombre.value;
                    const costo = parseFloat(inputCosto.value) || 0;
                    const marca = inputMarca.value || '-';
                    const cantidad = parseFloat(inputCantidad.value) || 0;
                    const subtotal = costo * cantidad;
                    
                    total += subtotal;
                    
                    // Crear fila en el resumen
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${nombre}</td>
                        <td class="text-end">$${costo.toFixed(2)}</td>
                        <td>${marca}</td>
                    `;
                    resumenProductos.appendChild(tr);
                }
            });
            
            // Actualizar total
            document.getElementById('totalResumen').textContent = `$${total.toFixed(2)}`;
            
            // Mostrar modal
            const modal = new bootstrap.Modal(document.getElementById('modalConfirmarEnvio'));
            modal.show();
        });
        
        // Manejar confirmación de envío
        btnConfirmarEnvio.addEventListener('click', function() {
            // Cerrar modal
            bootstrap.Modal.getInstance(document.getElementById('modalConfirmarEnvio')).hide();
            
            // Establecer acción de envío y enviar formulario
            isDraftInput.value = "0";
            
            // Crear un formulario oculto para hacer el POST a la ruta de enviar
            const enviarForm = document.createElement('form');
            enviarForm.method = 'POST';
            enviarForm.action = "{{ route('ext_licitaciones.enviar', $licitacion->id) }}";
            enviarForm.style.display = 'none';
            
            // Añadir token CSRF
            const csrfToken = document.createElement('input');
            csrfToken.type = 'hidden';
            csrfToken.name = '_token';
            csrfToken.value = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            enviarForm.appendChild(csrfToken);
            
            // Añadir al documento y enviar
            document.body.appendChild(enviarForm);
            enviarForm.submit();
        });
    });
    </script>
 @endsection
