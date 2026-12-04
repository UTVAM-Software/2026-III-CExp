class GestorModales {
    constructor() {
        const colsReceta = ['medicamento', 'dosis', 'frecuencia', 'duracion'];

        this.handlers = {
            modalPaciente: (d) => {
                const edicion = Boolean(d.id);
                this.valores({
                    pac_id: edicion ? d.id : '',
                    pac_nombre: edicion ? d.nombre : '',
                    pac_paterno: edicion ? d.paterno : '',
                    pac_materno: edicion ? d.materno : '',
                    pac_nacimiento: edicion ? d.nacimiento : '',
                    pac_contacto: edicion ? d.contacto : '',
                    pac_medico: edicion ? d.medico : '',
                    pac_alergia: edicion ? d.alergia : '',
                    pac_estado: edicion ? (d.estado || 'activo') : 'activo'
                });
                this.textos({
                    modalPacienteTitulo: edicion ? `Editar Paciente #${d.id}` : 'Registrar Nuevo Paciente',
                    modalPacienteBtnGuardar: edicion ? 'Actualizar Paciente' : 'Guardar Paciente'
                });
            },

            modalAntecedentes: (d) => {
                if (!d.id) return;
                this.valores({ ant_id_paciente: d.id, ant_notas: d.antecedentes });
                this.textos({ ant_nombre_paciente: d.nombre });
            },

            modalCita: (d) => {
                const esEdicion = Boolean(d.id);
                const datos = esEdicion ? d : { id: '', paciente: '', fecha: '', estado: 'programada' };
                this.valores({ id_cita: datos.id, id_paciente: datos.paciente, estado: datos.estado });

                const [fechaParte = '', horaParte = ''] = (datos.fecha || '').split('T');
                const fechaEl = document.getElementById('fecha_solo');
                const horaEl = document.getElementById('hora_solo');

                if (fechaEl) {
                    fechaEl.value = fechaParte;
                    if (!esEdicion && fechaEl.dataset.minManana) {
                        fechaEl.min = fechaEl.dataset.minManana;
                    } else {
                        fechaEl.removeAttribute('min');
                    }
                }
                if (horaEl) {
                    const hhmm = horaParte.slice(0, 5);
                    if (hhmm && !Array.from(horaEl.options).some(opt => opt.value === hhmm)) {
                        horaEl.add(new Option(`${hhmm} hrs`, hhmm));
                    }
                    horaEl.value = hhmm;
                }
            },

            modalEliminarCita: (d) => this.confirmarEliminacion('idCitaEliminar', 'nombrePacienteEliminar', d, 'paciente'),

            modalReceta: (d, b) => {
                if (!b) return;
                const metaEl = document.getElementById('modalRecetaMeta');
                const signosEl = document.getElementById('modalRecetaSignos');
                const tieneMeta = Boolean(d.paciente || d.fecha);
                const tieneSignos = d.temp !== undefined;

                metaEl?.classList.toggle('d-none', !tieneMeta);
                signosEl?.classList.toggle('d-none', !tieneSignos);

                this.textos({
                    modalRecetaTitulo: `Consulta #${d.id} • Receta #${d.receta}`,
                    modalRecetaMeta: tieneMeta ? `Paciente: ${d.paciente || ''} | Fecha: ${d.fecha || ''}` : '',
                    recetaTemp: d.temp || '',
                    recetaSpo2: d.spo2 || '',
                    recetaFr: d.fr || '',
                    recetaPulso: d.pulso || '',
                    modalRecetaDiagnostico: `Diagnóstico: ${d.diagnostico}`
                });
                this.llenarTabla('modalRecetaDetalles', d.detalles, colsReceta);
            },

            modalUsuario: (d) => {
                this.valores({
                    id_usuario: d.id,
                    nombre_completo: d.nombre,
                    username: d.username,
                    email: d.email,
                    id_grupo: d.grupo,
                    estado_usuario: d.estado || 'activo',
                    contrasena: ''
                });
                this.textos({ modalUsuarioLabel: d.id ? `Editar Usuario #${d.id}` : 'Crear Nuevo Usuario' });
                const pass = document.getElementById('contrasena');
                if (pass) pass.required = !d.id;
            },

            modalAsignarPermisos: (d) => {
                this.valores({ permisos_id_grupo: d.grupo });
                this.textos({ permisos_nombre_rol: d.rol });
                const activos = this.parseJson(d.permisos);
                document.querySelectorAll('.check-permiso-usuario').forEach(chk => {
                    chk.checked = activos.includes(parseInt(chk.value, 10));
                });
            },

            modalRol: (d) => {
                this.valores({ id_grupo_modal: d.id, nombre_grupo: d.nombre });
            },

            modalPermiso: (d) => {
                this.valores({
                    id_permiso_modal: d.id,
                    nombre_permiso: d.nombre,
                    codename_permiso: d.codename
                });
            },

            modalEliminarUsuario: (d) => this.confirmarEliminacion('idUsuarioEliminar', 'nombreUsuarioEliminar', d)
        };
    }

    confirmarEliminacion(idInput, idTexto, d, claveTexto = 'nombre') {
        if (!d.id) return;
        this.valores({ [idInput]: d.id });
        this.textos({ [idTexto]: d[claveTexto] });
    }

    valores(mapa) {
        Object.entries(mapa).forEach(([id, val]) => {
            const el = document.getElementById(id);
            if (el) el.value = val ?? '';
        });
    }

    textos(mapa) {
        Object.entries(mapa).forEach(([id, txt]) => {
            const el = document.getElementById(id);
            if (el) el.textContent = txt ?? '';
        });
    }

    parseJson(raw) {
        try { return JSON.parse(raw || '[]'); } catch { return []; }
    }

    llenarTabla(tbodyId, raw, columnas) {
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;
        tbody.innerHTML = '';
        this.parseJson(raw).forEach(fila => {
            const tr = document.createElement('tr');
            columnas.forEach(col => {
                const td = document.createElement('td');
                td.textContent = fila[col] || '';
                tr.appendChild(td);
            });
            tbody.appendChild(tr);
        });
    }

    iniciar() {
        document.addEventListener('show.bs.modal', ({ target: modal, relatedTarget: boton }) => {
            this.handlers[modal.id]?.(boton?.dataset || {}, boton);
        });
    }
}

class FiltroTabla {
    constructor({ tablaId, buscarId, selectIds = [], limpiarId = '', coincide }) {
        this.tabla = document.getElementById(tablaId);
        if (!this.tabla) return;

        this.buscar = document.getElementById(buscarId);
        this.selects = selectIds.map(id => document.getElementById(id)).filter(Boolean);
        this.coincide = coincide;

        ['input', 'search'].forEach(ev => this.buscar?.addEventListener(ev, () => this.filtrar()));
        this.selects.forEach(s => s.addEventListener('change', () => this.filtrar()));
        if (limpiarId) {
            document.getElementById(limpiarId)?.addEventListener('click', () => this.limpiar());
        }
    }

    filtrar() {
        const texto = (this.buscar?.value || '').toLowerCase().trim();
        const vals = this.selects.map(s => (s.value || '').toLowerCase().trim());
        this.tabla.querySelectorAll('tbody tr').forEach(fila => {
            fila.style.display = this.coincide(fila, texto, vals) ? '' : 'none';
        });
    }

    limpiar() {
        if (this.buscar) this.buscar.value = '';
        this.selects.forEach(s => { s.value = ''; });
        this.filtrar();
    }
}

class AppConsultorio {
    iniciar() {
        new GestorModales().iniciar();
        this.iniciarAlertasAutoCierre();
        this.iniciarAtajoPacienteConsulta();
        this.iniciarValidacionEnVivo();
        this.iniciarSlotsAgenda();
        this.iniciarFiltrosTablas();
    }

    marcarEstadoCampo(el, msg) {
        if (msg === null) {
            el.classList.remove('is-invalid', 'is-valid');
            return;
        }
        const fb = el.parentElement?.querySelector('.invalid-feedback');
        el.classList.toggle('is-invalid', Boolean(msg));
        el.classList.toggle('is-valid', !msg && el.value.trim() !== '');
        if (fb) fb.textContent = msg;
    }

    iniciarValidacionEnVivo() {
        const textoMin = (min, max = 0) => (el, blur) => {
            const len = el.value.trim().length;
            if (!len) return blur ? 'Campo obligatorio.' : '';
            if (max && len > max) return `Máximo ${max} caracteres.`;
            if (len < min) return blur ? `Mínimo ${min} caracteres.` : null;
            return '';
        };
        const requerido = (msg) => (el, blur) => (!el.value && blur) ? msg : '';

        const reglas = [
            ['.campo-nombre-req', textoMin(2)],
            ['.campo-nombre-opc', (el, blur) => {
                const len = el.value.trim().length;
                if (!len) return null;
                return (len < 2 && blur) ? 'Mínimo 2 caracteres.' : (len >= 2 ? '' : null);
            }],
            ['.campo-telefono', (el, blur) => {
                el.value = el.value.replace(/\D/g, '').slice(0, 10);
                if (!el.value) return null;
                if (el.value.length === 10) return '';
                return blur ? 'Debe tener 10 dígitos numéricos.' : null;
            }],
            ['#diagnostico', textoMin(5, 1000)],
            ['.campo-medico-req', requerido('Selecciona un médico.')],
            ['#id_paciente', requerido('Selecciona un paciente.')],
            ['.campo-hora-req', requerido('Selecciona una hora.')],
            ['.campo-fecha-nac', (el, blur) => {
                if (!el.value) return blur ? 'Selecciona la fecha de nacimiento.' : '';
                if (el.max && el.value > el.max) return 'La fecha no puede ser futura.';
                return (el.min && el.value < el.min) ? 'Fecha inválida.' : '';
            }],
            ['#fecha_solo', (el, blur) => {
                if (!el.value) return blur ? 'Selecciona una fecha.' : '';
                const esNueva = !document.getElementById('id_cita')?.value;
                return (esNueva && el.dataset.minManana && el.value < el.dataset.minManana)
                    ? 'Solo se permiten citas a partir de mañana.' : '';
            }],
            ['.campo-signo-vital', (el, blur) => {
                const raw = el.value.trim();
                if (!raw) return blur ? 'Campo obligatorio.' : '';
                const val = parseFloat(raw), min = parseFloat(el.min), max = parseFloat(el.max);
                if (Number.isNaN(val)) return 'Ingresa un número válido.';
                if (val > max) return `Máximo permitido: ${el.max}`;
                if (val < min) {
                    const listo = blur || raw.replace('-', '').length >= String(Math.trunc(min)).length;
                    return listo ? `Rango permitido: ${el.min} a ${el.max}` : null;
                }
                return '';
            }]
        ];

        reglas.forEach(([selector, fn]) => {
            document.querySelectorAll(selector).forEach(el => {
                const ev = (el.tagName === 'SELECT' || el.type === 'date') ? 'change' : 'input';
                el.addEventListener(ev, () => this.marcarEstadoCampo(el, fn(el, false)));
                el.addEventListener('blur', () => this.marcarEstadoCampo(el, fn(el, true)));
            });
        });

        document.addEventListener('show.bs.modal', ({ target }) => {
            target.querySelectorAll('.is-invalid, .is-valid').forEach(el => this.marcarEstadoCampo(el, null));
        });
    }

    iniciarAlertasAutoCierre() {
        document.querySelectorAll('.alert-dismissible').forEach(alerta => {
            const tiempo = alerta.classList.contains('alert-success') ? 3500 : 6000;
            setTimeout(() => {
                if (typeof bootstrap !== 'undefined') {
                    bootstrap.Alert.getOrCreateInstance(alerta).close();
                } else {
                    alerta.remove();
                }
            }, tiempo);
        });

        const url = new URL(window.location.href);
        if (url.searchParams.has('mensaje') || url.searchParams.has('error')) {
            url.searchParams.delete('mensaje');
            url.searchParams.delete('error');
            window.history.replaceState(null, '', url.pathname + url.search);
        }
    }

    iniciarAtajoPacienteConsulta() {
        const selectPac = document.getElementById('id_paciente');
        if (!selectPac || !document.getElementById('diagnostico')) return;

        const buscarCita = document.getElementById('buscarCitaAsociada');
        const hiddenCita = document.getElementById('id_cita');
        const menuCitas = document.getElementById('menuCitasAsociadas');
        if (buscarCita && menuCitas) {
            const filtrarMenu = () => {
                const txt = buscarCita.value.toLowerCase().trim();
                if (!txt && hiddenCita) hiddenCita.value = '';
                menuCitas.querySelectorAll('.item-cita-opcion').forEach(btn => {
                    const coincide = !txt || !btn.dataset.id || btn.textContent.toLowerCase().includes(txt);
                    btn.classList.toggle('d-none', !coincide);
                });
                menuCitas.classList.add('show');
            };

            buscarCita.addEventListener('focus', filtrarMenu);
            buscarCita.addEventListener('input', filtrarMenu);
            menuCitas.addEventListener('click', (e) => {
                const btn = e.target.closest('.item-cita-opcion');
                if (!btn) return;
                if (hiddenCita) hiddenCita.value = btn.dataset.id || '';
                buscarCita.value = btn.dataset.texto || '';
                menuCitas.classList.remove('show');
            });
            document.addEventListener('click', (e) => {
                if (!buscarCita.contains(e.target) && !menuCitas.contains(e.target)) {
                    menuCitas.classList.remove('show');
                }
            });
        }

        selectPac.addEventListener('change', function () {
            if (this.value === '__nuevo__') {
                this.value = '';
                const modalEl = document.getElementById('modalNuevoPacienteConsulta');
                if (modalEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            } else if (this.value) {
                window.location.href = `consultas.php?id_paciente=${encodeURIComponent(this.value)}`;
            }
        });
    }

    iniciarSlotsAgenda() {
        const slots = document.querySelectorAll('.btn-slot-libre');
        if (!slots.length) return;
        const inputFecha = document.getElementById('fecha_agenda');
        const selectHora = document.getElementById('hora_agenda');
        const selectPac = document.getElementById('id_paciente_agenda');

        slots.forEach(btn => {
            btn.addEventListener('click', () => {
                slots.forEach(b => b.classList.remove('border-primary', 'shadow-sm'));
                btn.classList.add('border-primary', 'shadow-sm');
                if (btn.dataset.fechaHora) {
                    const [fechaParte = '', horaParte = ''] = btn.dataset.fechaHora.split('T');
                    if (inputFecha && fechaParte) inputFecha.value = fechaParte;
                    if (selectHora && horaParte) selectHora.value = horaParte.slice(0, 5);
                }
                selectPac?.focus();
            });
        });
    }

    iniciarFiltrosTablas() {
        new FiltroTabla({
            tablaId: 'tablaUsuarios',
            buscarId: 'filtroBuscarUsuario',
            selectIds: ['filtroRolUsuario', 'filtroEstadoUsuario'],
            coincide: (fila, txt, [rol, est]) =>
                (!txt || fila.textContent.toLowerCase().includes(txt)) &&
                (!rol || (fila.dataset.rol || '').toLowerCase().trim() === rol) &&
                (!est || (fila.dataset.estado || '').toLowerCase().trim() === est)
        });

        new FiltroTabla({
            tablaId: 'tablaPacientes',
            buscarId: 'filtroBuscarPaciente',
            selectIds: ['filtroMedicoPaciente', 'filtroAlergiaPaciente', 'filtroEstadoPaciente'],
            limpiarId: 'btnLimpiarPacientes',
            coincide: (fila, txt, [med, aler, est]) =>
                (!txt || (fila.dataset.busqueda || '').includes(txt)) &&
                (!med || (fila.dataset.medico || '') === med) &&
                (!aler || (fila.dataset.alergia || '') === aler) &&
                (!est || (fila.dataset.estado || '') === est)
        });
    }
}

document.addEventListener('DOMContentLoaded', () => new AppConsultorio().iniciar());
window.addEventListener('pageshow', (e) => {
    if (e.persisted) {
        window.location.reload();
    }
});
