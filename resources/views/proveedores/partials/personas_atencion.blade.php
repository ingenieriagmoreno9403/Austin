@if($personasAtencion->count() > 0)
    <div class="table-responsive">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th class="text-start">Acciones</th>
                    <th>Nombre Completo</th>
                    <th>Estado</th>
                    <th>Puesto</th>
                    <th>Teléfono</th>
                    <th>Correo</th>
                </tr>
            </thead>
            <tbody>
                @foreach($personasAtencion as $persona)
                    @php $activoPersona = strtoupper((string) ($persona->estado ?? 'A')) === 'A'; @endphp
                    <tr data-persona-id="{{ $persona->id }}" class="{{ $activoPersona ? '' : 'table-secondary' }}">
                        <td class="text-start text-nowrap">
                            <button type="button"
                                    class="btn btn-sm {{ $activoPersona ? 'btn-warning' : 'btn-success' }} btn-estado-persona"
                                    onclick="cambiarEstadoPersonaAtencion({{ $persona->id }}, this)"
                                    title="{{ $activoPersona ? 'Inactivar esta persona' : 'Activar esta persona' }}">
                                <i class="fa-solid {{ $activoPersona ? 'fa-user-slash' : 'fa-user-check' }} me-1"></i>
                                {{ $activoPersona ? 'Inactivar' : 'Activar' }}
                            </button>
                            <button type="button" class="btn btn-sm btn-danger"
                                    onclick="eliminarPersonaAtencion({{ $persona->id }}, {{ json_encode(trim($persona->primer_nombre.' '.$persona->apellido_paterno), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }})"
                                    title="Eliminar persona de atención">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                        <td>
                            <strong>{{ strtoupper($persona->primer_nombre) }}
                            @if($persona->segundo_nombre)
                                {{ strtoupper($persona->segundo_nombre) }}
                            @endif
                            {{ strtoupper($persona->apellido_paterno) }}
                            @if($persona->apellido_materno)
                                {{ strtoupper($persona->apellido_materno) }}
                            @endif</strong>
                        </td>
                        <td>
                            <span class="badge {{ $activoPersona ? 'bg-success' : 'bg-secondary' }} badge-estado-persona">
                                {{ $activoPersona ? 'Activo' : 'Inactivo' }}
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-primary">{{ strtoupper($persona->puesto) }}</span>
                        </td>
                        <td>{{ $persona->telefono ?: '—' }}</td>
                        <td>{{ $persona->correo ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="text-center py-4">
        <i class="fa-solid fa-users fa-3x text-muted mb-3"></i>
        <h6 class="text-muted">No hay personas de atención registradas</h6>
        <p class="text-muted">Este proveedor aún no tiene personas de atención asignadas.</p>
    </div>
@endif
