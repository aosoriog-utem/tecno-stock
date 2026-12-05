document.addEventListener('DOMContentLoaded', () => {
    const pesos = n => '$' + (parseInt(n, 10) || 0).toLocaleString('es-CL');
    const esEntero = v => /^\d+$/.test(v);

    const estadoStock = (stock, minimo) => {
        if (stock < minimo) return 'critico';
        if (minimo > 0 && stock <= Math.ceil(minimo * 1.25)) return 'limite';
        return 'ok';
    };
    const textoEstado = { critico: 'Bajo el mínimo', limite: 'Cerca del mínimo', ok: 'Stock suficiente' };

    const medidor = (stock, minimo) => {
        const escala = Math.max(minimo * 2, stock, 1);
        const relleno = Math.min(100, stock / escala * 100).toFixed(1);
        const marca = (minimo / escala * 100).toFixed(1);
        const est = estadoStock(stock, minimo);
        return `<div class="gauge gauge-${est}" role="img" aria-label="Stock ${stock} de mínimo ${minimo}: ${textoEstado[est]}">`
            + `<div class="gauge-track"><div class="gauge-fill" style="width:${relleno}%"></div>`
            + (minimo > 0 ? `<div class="gauge-min" style="left:${marca}%"></div>` : '') + '</div></div>';
    };
    const chip = est => `<span class="estado-chip ${est}">${textoEstado[est]}</span>`;

    document.querySelectorAll('form.needs-validation').forEach(form => {
        form.addEventListener('submit', ev => {
            if (!form.checkValidity()) {
                ev.preventDefault();
                ev.stopPropagation();
                const primero = form.querySelector(':invalid');
                if (primero) primero.focus();
            } else {
                const btn = form.querySelector('[type="submit"]');
                if (btn) setTimeout(() => { btn.disabled = true; }, 0);
            }
            form.classList.add('was-validated');
        });
    });

    if (window.bootstrap) {
        document.querySelectorAll('.toast').forEach(t => bootstrap.Toast.getOrCreateInstance(t).show());
    }

    const modalEl = document.getElementById('modal-confirmar');
    let pendiente = null;
    document.querySelectorAll('[data-confirmar]').forEach(btn => {
        btn.addEventListener('click', ev => {
            ev.preventDefault();
            if (!modalEl || !window.bootstrap) {
                if (confirm(btn.dataset.confirmar)) btn.form.requestSubmit(btn);
                return;
            }
            pendiente = btn;
            modalEl.querySelector('#modal-confirmar-titulo').textContent = btn.dataset.confirmarTitulo || '¿Confirmar acción?';
            modalEl.querySelector('#modal-confirmar-texto').textContent = btn.dataset.confirmar;
            modalEl.querySelector('#confirmar-ok').textContent = btn.dataset.confirmarBoton || 'Confirmar';
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });
    if (modalEl) {
        modalEl.querySelector('#confirmar-ok').addEventListener('click', () => {
            if (pendiente) pendiente.form.requestSubmit(pendiente);
        });
        modalEl.addEventListener('shown.bs.modal', () => modalEl.querySelector('#confirmar-ok').focus());
    }

    document.querySelectorAll('[data-autosubmit]').forEach(el => el.addEventListener('change', () => el.form.requestSubmit()));

    const buscar = document.querySelector('[data-atajo-buscar]');
    if (buscar) {
        document.addEventListener('keydown', ev => {
            const enCampo = /INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName);
            if (ev.key === '/' && !enCampo) { ev.preventDefault(); buscar.focus(); buscar.select(); }
        });
    }

    document.querySelectorAll('[data-ver-clave]').forEach(btn => {
        btn.addEventListener('click', () => {
            const campo = document.getElementById(btn.dataset.verClave);
            const ver = campo.type === 'password';
            campo.type = ver ? 'text' : 'password';
            btn.innerHTML = `<i class="bi ${ver ? 'bi-eye-slash' : 'bi-eye'}"></i>`;
            btn.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
    });

    const fProducto = document.getElementById('form-producto');
    if (fProducto) {
        const $ = id => document.getElementById(id);
        const codigo = $('codigo'), nombre = $('nombre'), precio = $('precio');
        const stock = $('stock_actual'), minimo = $('stock_minimo');

        codigo.addEventListener('input', () => { codigo.value = codigo.value.toUpperCase().replace(/\s/g, ''); });

        [precio, stock, minimo].forEach(campo => {
            campo.addEventListener('input', () => {
                const v = campo.value;
                campo.setCustomValidity(v !== '' && !esEntero(v) ? 'Debe ser un número entero mayor o igual a 0' : '');
            });
        });

        const bloque = $('bloque-motivo');
        if (bloque && stock.dataset.original !== '') {
            const revisar = () => bloque.classList.toggle('d-none', stock.value === stock.dataset.original);
            stock.addEventListener('input', revisar);
            revisar();
        }

        const actualizar = () => {
            const s = esEntero(stock.value) ? parseInt(stock.value, 10) : 0;
            const m = esEntero(minimo.value) ? parseInt(minimo.value, 10) : 0;
            $('prev-codigo').textContent = codigo.value || 'CÓDIGO';
            $('prev-nombre').textContent = nombre.value || 'Nombre del producto';
            $('prev-precio').textContent = pesos(precio.value);
            $('prev-gauge').innerHTML = medidor(s, m);
            $('prev-stock').innerHTML = `${s}<small> en stock</small>`;
            $('prev-estado').innerHTML = chip(estadoStock(s, m));
        };
        [codigo, nombre, precio, stock, minimo].forEach(c => c.addEventListener('input', actualizar));
        actualizar();
    }

    const fMov = document.getElementById('form-movimiento');
    if (fMov) {
        const producto = document.getElementById('id_producto');
        const cantidad = document.getElementById('cantidad');
        const info = document.getElementById('stock-info');
        const errorMsg = document.getElementById('cantidad-error');
        const btnTexto = document.querySelector('#btn-registrar span');
        const filtro = document.getElementById('filtro-producto');

        filtro.addEventListener('input', () => {
            const t = filtro.value.trim().toLowerCase();
            let primero = null;
            [...producto.options].forEach(o => {
                if (!o.value) return;
                const ok = o.text.toLowerCase().includes(t);
                o.hidden = !ok;
                if (ok && !primero) primero = o;
            });
            if (t && primero && (producto.selectedOptions[0]?.hidden || !producto.value)) {
                producto.value = primero.value;
                validar();
            }
        });

        fMov.querySelectorAll('[data-paso]').forEach(b => b.addEventListener('click', () => {
            const actual = parseInt(cantidad.value, 10) || 0;
            cantidad.value = Math.max(1, actual + parseInt(b.dataset.paso, 10));
            validar();
        }));

        function validar() {
            const opt = producto.selectedOptions[0];
            const tipo = fMov.querySelector('input[name="tipo"]:checked').value;
            const stock = opt && opt.dataset.stock !== undefined ? parseInt(opt.dataset.stock, 10) : null;
            const minimo = opt && opt.dataset.minimo !== undefined ? parseInt(opt.dataset.minimo, 10) : 0;
            const cant = parseInt(cantidad.value, 10);
            let mensaje = '';

            if (cantidad.value !== '' && !esEntero(cantidad.value)) {
                mensaje = 'La cantidad debe ser un número entero.';
            } else if (cant <= 0) {
                mensaje = 'La cantidad debe ser mayor que 0.';
            } else if (stock !== null && tipo === 'SALIDA' && cant > stock) {
                mensaje = `Stock insuficiente: solo hay ${stock} unidad(es).`;
            }
            cantidad.setCustomValidity(mensaje);
            errorMsg.textContent = mensaje || 'Ingresa una cantidad entera mayor que 0.';
            if (mensaje && cantidad.value !== '') fMov.classList.add('was-validated');

            btnTexto.textContent = tipo === 'SALIDA' ? 'Registrar salida' : 'Registrar entrada';

            if (stock === null) {
                info.innerHTML = '<span class="text-secondary small">Elige un producto para ver cómo queda su stock.</span>';
                return;
            }
            const valida = !isNaN(cant) && cant > 0 && !mensaje;
            const resultado = valida ? (tipo === 'ENTRADA' ? stock + cant : stock - cant) : stock;
            const est = estadoStock(resultado, minimo);
            info.innerHTML =
                `<div class="preview-nums"><span class="de">Ahora ${stock}</span>`
                + (valida ? `<span class="a">→ ${resultado}</span>` : `<span class="de">mín. ${minimo}</span>`) + '</div>'
                + medidor(resultado, minimo)
                + (valida && est === 'critico' ? `<div class="preview-nota text-danger"><i class="bi bi-exclamation-triangle-fill"></i> Quedará bajo el mínimo (${minimo}).</div>` : '')
                + (valida && est !== 'critico' && stock < minimo ? `<div class="preview-nota" style="color:#0b8a63"><i class="bi bi-check-circle-fill"></i> Sale de «Por reponer».</div>` : '');
        }

        producto.addEventListener('change', validar);
        cantidad.addEventListener('input', validar);
        fMov.querySelectorAll('input[name="tipo"]').forEach(r => r.addEventListener('change', validar));
        validar();
    }
});
