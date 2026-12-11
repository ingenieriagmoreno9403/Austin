@php
    $categoriaActual = (int) ($seleccionado ?? 0);
@endphp
<div class="categoria-proveedor" data-categoria-box data-categorias='@json(collect($categorias ?? [])->map(fn ($c) => ["id" => (int) $c->id, "nombre" => $c->nombre])->values())'>
    <label class="form-label">Categoría</label>
    <div class="input-group cat-agregar">
        <select name="categoria_id" class="form-select js-categoria-select">
            <option value=""></option>
            @foreach ($categorias ?? [] as $categoria)
                <option value="{{ $categoria->id }}" {{ $categoriaActual === (int) $categoria->id ? 'selected' : '' }}>{{ $categoria->nombre }}</option>
            @endforeach
        </select>
        <button type="button" class="btn btn-outline-primary js-categoria-agregar" title="Agregar categoría" aria-label="Agregar categoría">
            <i class="fa-solid fa-plus"></i>
        </button>
    </div>
</div>
<style>
    .cat-agregar {
        display: flex !important;
        flex-wrap: nowrap !important;
        align-items: stretch;
        width: 100%;
    }
    .cat-agregar > .form-select:not(.select2-hidden-accessible) {
        flex: 1 1 auto;
        width: 1% !important;
        min-width: 0;
        border-top-right-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
    }
    .cat-agregar > .select2-container {
        flex: 1 1 auto;
        width: 1% !important;
        min-width: 0;
    }
    .cat-agregar .select2-selection--single {
        min-height: 44px;
        border-top-right-radius: 0 !important;
        border-bottom-right-radius: 0 !important;
    }
    .cat-agregar > .btn {
        flex: 0 0 46px;
        width: 46px !important;
        min-width: 46px;
        margin: 0 !important;
        padding: 0 !important;
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
        box-shadow: none !important;
    }
</style>
<script>
(function () {
    if (window.__categoriaProveedorLista) return;
    window.__categoriaProveedorLista = true;

    document.addEventListener('focusin', function (event) {
        if (event.target.closest('.swal2-container')) {
            event.stopPropagation();
        }
    }, true);

    function listaCategorias(select) {
        var lista = [];
        Array.prototype.forEach.call(select.options, function (op) {
            var texto = (op.textContent || '').replace(/\s+/g, ' ').trim();
            if (op.value === '' && texto === '') return;
            lista.push({ id: String(op.value), text: texto, selected: op.selected });
        });
        if (!lista.length) {
            var crudo = select.closest('[data-categoria-box]').getAttribute('data-categorias') || '[]';
            try {
                JSON.parse(crudo).forEach(function (cat) {
                    lista.push({ id: String(cat.id), text: cat.nombre, selected: false });
                });
            } catch (e) {}
        }
        var actual = select.value || '';
        if (actual) {
            lista.forEach(function (item) {
                item.selected = item.id === actual;
            });
        }
        return lista;
    }

    function iniciarSelect(select) {
        if (!window.jQuery || !jQuery.fn.select2 || !select || select.dataset.catListo === '1') return;
        var lista = listaCategorias(select);
        var $el = jQuery(select);
        if ($el.hasClass('select2-hidden-accessible')) {
            try { $el.select2('destroy'); } catch (e) {}
        }
        $el.next('.select2-container').remove();
        $el.siblings('.select2-container').remove();
        $el.removeAttr('data-select2-id').removeClass('select2-hidden-accessible').removeData();
        select.innerHTML = '';
        var vacia = document.createElement('option');
        vacia.value = '';
        vacia.textContent = '';
        select.appendChild(vacia);
        lista.forEach(function (item) {
            var opcion = new Option(item.text, item.id, false, item.selected);
            select.add(opcion);
        });
        var modal = select.closest('.modal');
        $el.select2({
            width: '100%',
            placeholder: 'Buscar categoría',
            dropdownParent: modal ? jQuery(modal) : jQuery(document.body),
            language: {
                noResults: function () { return 'Sin coincidencias'; },
                searching: function () { return 'Buscando…'; }
            }
        });
        $el.off('select2:open.cat').on('select2:open.cat', function () {
            window.setTimeout(function () {
                var campo = document.querySelector('.select2-container--open .select2-search__field');
                if (!campo) return;
                campo.value = '';
                campo.focus();
                campo.dispatchEvent(new Event('input', { bubbles: true }));
            }, 0);
        });
        select.dataset.catListo = '1';
    }

    function agregarOpcion(select, id, nombre, seleccionar) {
        var valor = String(id);
        var existe = select.querySelector('option[value="' + valor + '"]');
        if (!existe) {
            var opcion = document.createElement('option');
            opcion.value = valor;
            opcion.textContent = nombre;
            select.appendChild(opcion);
        }
        if (seleccionar) {
            select.value = valor;
            if (window.jQuery) {
                jQuery(select).val(valor).trigger('change');
            }
        }
    }

    function guardarCategoria(caja, nombre) {
        var token = document.querySelector('meta[name="csrf-token"]');
        var select = caja.querySelector('.js-categoria-select');
        fetch(@json(route('proveedores.categoria')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token ? token.getAttribute('content') : '',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ nombre: nombre })
        }).then(function (r) {
            return r.json().then(function (j) {
                return { ok: r.ok, body: j };
            });
        }).then(function (res) {
            if (!res.ok || !res.body || !res.body.id) {
                var msg = (res.body && res.body.message) ? res.body.message : 'No se pudo guardar.';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Error', text: msg });
                } else {
                    window.alert(msg);
                }
                return;
            }
            document.querySelectorAll('.js-categoria-select').forEach(function (lista) {
                agregarOpcion(lista, res.body.id, res.body.nombre || nombre, lista === select);
            });
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'success', title: 'Listo', text: 'Categoría agregada.', timer: 2000, showConfirmButton: false });
            }
        }).catch(function () {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'Error de red', text: 'Intenta de nuevo.' });
            } else {
                window.alert('Error de red.');
            }
        });
    }

    function iniciarSelectsVisibles() {
        document.querySelectorAll('.js-categoria-select').forEach(function (select) {
            if (!select.closest('.modal')) {
                iniciarSelect(select);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        window.setTimeout(iniciarSelectsVisibles, 0);
        document.querySelectorAll('.modal').forEach(function (modal) {
            modal.addEventListener('shown.bs.modal', function () {
                modal.querySelectorAll('.js-categoria-select').forEach(function (select) {
                    select.dataset.catListo = '';
                    iniciarSelect(select);
                });
            });
        });
    });

    document.addEventListener('click', function (event) {
        var boton = event.target.closest('.js-categoria-agregar');
        if (!boton) return;
        var caja = boton.closest('[data-categoria-box]');
        if (typeof Swal === 'undefined') {
            var escrito = window.prompt('Nombre de la nueva categoría:');
            if (!escrito || !String(escrito).trim()) return;
            guardarCategoria(caja, String(escrito).trim().toUpperCase());
            return;
        }
        var modal = caja.closest('.modal');
        Swal.fire({
            target: modal || document.body,
            title: 'Nueva categoría',
            input: 'text',
            inputLabel: 'Nombre',
            inputPlaceholder: 'EJ. FERRETERÍA',
            showCancelButton: true,
            reverseButtons: true,
            confirmButtonText: 'Guardar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#111827',
            didOpen: function () {
                var input = Swal.getInput();
                if (!input) return;
                input.focus();
                input.style.textTransform = 'uppercase';
                input.addEventListener('input', function () {
                    var inicio = input.selectionStart;
                    var fin = input.selectionEnd;
                    input.value = input.value.toUpperCase();
                    input.setSelectionRange(inicio, fin);
                });
            },
            inputValidator: function (value) {
                if (!value || !String(value).trim()) {
                    return 'Escribe un nombre';
                }
            }
        }).then(function (result) {
            if (result.isConfirmed && result.value) {
                guardarCategoria(caja, String(result.value).trim().toUpperCase());
            }
        });
    });
})();
</script>
