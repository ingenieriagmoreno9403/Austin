@php
    $proyectosCompra = $proyectosCompra ?? collect();
    $selectedProyecto = old('proyecto_id', $selectedProyecto ?? null);
    $fieldId = $fieldId ?? 'proyecto_id';
    $fieldName = $fieldName ?? 'proyecto_id';
    $colClass = $colClass ?? 'col-md-6';
    $labelClass = $labelClass ?? 'lic-form__label';
    $required = !empty($required);
@endphp
<div class="{{ $colClass }}">
    <label class="{{ $labelClass }}" for="{{ $fieldId }}">
        Proyecto de compra
        @if($required)<span class="text-danger">*</span>@else <span class="text-muted fw-normal">(opcional)</span>@endif
    </label>
    <select id="{{ $fieldId }}" name="{{ $fieldName }}" class="form-select" {{ $required ? 'required' : '' }}>
        <option value="">Sin proyecto</option>
        @foreach($proyectosCompra as $proy)
            <option value="{{ $proy->id }}" {{ (string) $selectedProyecto === (string) $proy->id ? 'selected' : '' }}>
                {{ $proy->folio }} — {{ $proy->nombre }}
            </option>
        @endforeach
    </select>
    <div class="form-text">Puedes dejarlo vacío y asociarlo después.</div>
</div>
