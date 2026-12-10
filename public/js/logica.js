   function mostrarModal(id) {
        const el = document.getElementById(id);
        if (el && window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(el).show();
        }
    }

    function ocultarModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        const btnCerrar = el.querySelector('[data-bs-dismiss="modal"]');
        if (btnCerrar) {
            btnCerrar.click();
        } else if (window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(el).hide();
        }
    }

    // 1. Abrir Modal Principal en estado BLOQUEADO
    function abrirModalNuevoBloqueado() {
        const form = document.getElementById('form-paciente');
        form.reset();
        form.action = window.PacienteConfig.storeUrl;
        document.getElementById('form-method').value = 'POST';
        document.getElementById('modal-paciente-titulo').innerText = 'Nuevo Expediente (Use "Buscar Paciente" para iniciar)';

        document.getElementById('fieldset-paciente').disabled = true;
        document.getElementById('btn-guardar-paciente').disabled = true;
        document.getElementById('barra-formatos-pdf').classList.add('d-none');

        mostrarModal('modal-paciente');
    }

    // 2. Ejecutar búsqueda AJAX desde el Modal Buscador
    async function ejecutarBusquedaModal() {
        const tipo = document.getElementById('busqueda-tipo').value;
        const termino = document.getElementById('busqueda-termino').value.trim();
        const tbody = document.getElementById('tabla-resultados-busqueda');
        const btnRegistrar = document.getElementById('btn-habilitar-registro');

        if (termino.length < 2) {
            alert('Escribe al menos 2 caracteres para buscar.');
            return;
        }

        tbody.innerHTML = '<tr><td colspan="4" class="text-center">Buscando en archivo...</td></tr>';

        const url = `${window.PacienteConfig.buscarAjaxUrl}?tipo=${encodeURIComponent(tipo)}&termino=${encodeURIComponent(termino)}`;
        const response = await fetch(url);
        const pacientes = await response.json();

        btnRegistrar.disabled = false;

        if (pacientes.length > 0) {
            tbody.innerHTML = pacientes.map(p => `
                <tr style="cursor: pointer;" onclick='seleccionarDesdeBuscador(${JSON.stringify(p)})'>
                    <td class="fw-bold text-primary">${p.num_expediente}</td>
                    <td>${p.curp ?? 'PROVISIONAL'}</td>
                    <td>${p.nombres} ${p.apellido_paterno} ${p.apellido_materno ?? ''}</td>
                    <td class="text-end"><button type="button" class="btn btn-xs btn-primary">Seleccionar</button></td>
                </tr>
            `).join('');
            document.getElementById('mensaje-busqueda').innerText = `Se encontraron ${pacientes.length} coincidencia(s). Selecciona una fila para editar.`;
        } else {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-success fw-bold">No se encontró ningún paciente con ese dato.</td></tr>';
            document.getElementById('mensaje-busqueda').innerText = 'Paciente disponible para nuevo registro.';
        }
    }

    // 3. Si NO existe: Desbloquear Modal Principal y trasladar dato buscado
    async function habilitarRegistroNuevo() {
        const tipo = document.getElementById('busqueda-tipo').value;
        const termino = document.getElementById('busqueda-termino').value.trim().toUpperCase();

        ocultarModal('modal-buscar-paciente');

        const form = document.getElementById('form-paciente');
        form.reset();
        form.action = window.PacienteConfig.storeUrl;
        document.getElementById('form-method').value = 'POST';
        document.getElementById('modal-paciente-titulo').innerText = 'Captura de Nuevo Paciente';

        document.getElementById('fieldset-paciente').disabled = false;
        document.getElementById('btn-guardar-paciente').disabled = false;
        document.getElementById('barra-formatos-pdf').classList.add('d-none');

        if (tipo === 'curp') {
            document.getElementById('curp').value = termino;
        } else {
            document.getElementById('nombres').value = termino;
        }

        // Preseleccionar Yucatán (31) por defecto
        document.getElementById('estado').value = 'Yucatán';
        await cargarMunicipios('Yucatán', 'Peto');
        syncSelectText(document.getElementById('entidad_nacimiento_id'), 'entidad_nacimiento');
        syncSelectText(document.getElementById('tipo_vialidad_id'), 'tipo_vialidad_nombre');

        // Volver a abrir el modal principal ya desbloqueado
        setTimeout(() => mostrarModal('modal-paciente'), 200);
    }

    // 4. Seleccionar desde el Buscador o desde la Tabla Principal -> Modo Edición
    function seleccionarDesdeBuscador(paciente) {
        ocultarModal('modal-buscar-paciente');
        setTimeout(() => cargarPacienteEnModal(paciente, true), 200);
    }


    async function cargarPacienteEnModal(paciente, abrirModal = true) {
        const form = document.getElementById('form-paciente');
        form.action = `${window.PacienteConfig.baseUrl}/${paciente.id_paciente}`;
        document.getElementById('form-method').value = 'PUT';
        document.getElementById('modal-paciente-titulo').innerText = `Expediente: ${paciente.num_expediente} (Modo Edición)`;

        document.getElementById('fieldset-paciente').disabled = false;
        document.getElementById('btn-guardar-paciente').disabled = false;
        document.getElementById('barra-formatos-pdf').classList.remove('d-none');

        // Rellenar datos básicos
        document.getElementById('es_provisional').checked = !!paciente.es_provisional;
        toggleProvisional();
        document.getElementById('tipo_provisional_id').value = paciente.tipo_provisional_id ?? '';
        document.getElementById('id_paciente_madre').value = paciente.id_paciente_madre ?? '';
        document.getElementById('num_expediente').value = paciente.num_expediente ?? '';
        document.getElementById('curp').value = paciente.curp ?? '';
        document.getElementById('nombres').value = paciente.nombres ?? '';
        document.getElementById('apellido_paterno').value = paciente.apellido_paterno ?? '';
        document.getElementById('apellido_materno').value = paciente.apellido_materno ?? '';
        document.getElementById('fecha_nacimiento').value = paciente.fecha_nacimiento ? paciente.fecha_nacimiento.substring(0, 10) : '';
        document.getElementById('edad').value = paciente.edad ?? '';
        document.getElementById('clave_edad_id').value = paciente.clave_edad_id ?? 3;
        document.getElementById('sexo_id').value = paciente.sexo_id ?? '';
        document.getElementById('sexo_nombre').value = paciente.sexo_nombre ?? '';
        document.getElementById('entidad_nacimiento_id').value = paciente.entidad_nacimiento_id ? String(paciente.entidad_nacimiento_id).padStart(2, '0') : '';
        document.getElementById('entidad_nacimiento').value = paciente.entidad_nacimiento ?? '';
        document.getElementById('es_migrante_retornado_id').value = paciente.es_migrante_retornado_id ?? 2;
        document.getElementById('afiliacion_id').value = paciente.afiliacion_id ?? '';
        document.getElementById('afiliacion_nombre').value = paciente.afiliacion_nombre ?? '';
        document.getElementById('num_afiliacion').value = paciente.num_afiliacion ?? '';
        document.getElementById('grupo_sanguineo').value = paciente.grupo_sanguineo ?? 'NO ESPECIFICADO';
        document.getElementById('alergias').value = paciente.alergias ?? '';

        // Rellenar dirección y selects en cascada
        if (paciente.direccion) {
            const dir = paciente.direccion;
            document.getElementById('telefono').value = dir.telefono ?? '';
            document.getElementById('tipo_vialidad_id').value = dir.tipo_vialidad_id ?? 5;
            document.getElementById('tipo_vialidad_nombre').value = dir.tipo_vialidad_nombre ?? 'CALLE';
            document.getElementById('nombre_vialidad').value = dir.nombre_vialidad ?? '';
            document.getElementById('numero_exterior').value = dir.numero_exterior ?? '';
            document.getElementById('nombre_asentamiento').value = dir.nombre_asentamiento ?? '';
            document.getElementById('codigo_postal').value = dir.codigo_postal ?? '';

            if (dir.cve_estado) {
                document.getElementById('cve_estado').value = dir.cve_estado;
                await cargarMunicipios(dir.cve_estado, dir.cve_municipio, dir.localidad);
            }
        }

        // Rellenar localización física
        if (paciente.localizacion) {
            document.getElementById('pasillo').value = paciente.localizacion.pasillo ?? '';
            document.getElementById('estante').value = paciente.localizacion.estante ?? '';
            document.getElementById('caja_nivel').value = paciente.localizacion.caja_nivel ?? '';
        }

        if (abrirModal) {
           mostrarModal('modal-paciente');
        }
    }

    // 5. Selects en cascada (Estado -> Municipio -> Localidad)
    async function cargarMunicipios(nombreEstado, municipioSeleccionado = null) {
        const selectMun = document.getElementById('municipio');
        selectMun.innerHTML = '<option value="">Cargando...</option>';
        if (!nombreEstado) return;

        const res = await fetch(`${window.PacienteConfig.baseUrl}/municipios/${encodeURIComponent(nombreEstado)}`);
        const municipios = await res.json();

        selectMun.innerHTML = '<option value="">Seleccione municipio...</option>' +
            municipios.map(m => `<option value="${m}">${m}</option>`).join('');

        if (municipioSeleccionado) {
            selectMun.value = municipioSeleccionado;
        }
    }

    async function cargarLocalidades(localidadSeleccionada = null) {
        const cveEnt = document.getElementById('cve_estado').value;
        const selectMun = document.getElementById('cve_municipio');
        const cveMun = selectMun.value;
        document.getElementById('municipio').value = selectMun.options[selectMun.selectedIndex]?.text ?? '';

        const selectLoc = document.getElementById('select_localidad');
        selectLoc.innerHTML = '<option value="">Cargando...</option>';

        if (!cveEnt || !cveMun) return;

        const res = await fetch(`${window.PacienteConfig.baseUrl}/localidades/${cveEnt}/${cveMun}`);
        const localidades = await res.json();

        selectLoc.innerHTML = '<option value="">Seleccione localidad...</option>' +
            localidades.map(l => `<option value="${l.nombre}">${l.nombre}</option>`).join('');

        if (localidadSeleccionada) {
            selectLoc.value = localidadSeleccionada;
            document.getElementById('localidad').value = localidadSeleccionada;
        }
    }

    // Helpers de formulario
    function syncSelectText(selectEl, hiddenId) {
        document.getElementById(hiddenId).value = selectEl.options[selectEl.selectedIndex]?.text ?? '';
    }

    document.getElementById('es_provisional').addEventListener('change', toggleProvisional);
    function toggleProvisional() {
        const esProv = document.getElementById('es_provisional').checked;
        document.getElementById('div-tipo-provisional').style.display = esProv ? 'block' : 'none';
        document.getElementById('curp').disabled = esProv;
        if (esProv) document.getElementById('curp').value = '';
    }

    document.getElementById('tipo_provisional_id').addEventListener('change', function() {
        document.getElementById('div-id-madre').style.display = this.value === '1' ? 'block' : 'none';
    });

    function calcularEdad() {
        const fechaNac = document.getElementById('fecha_nacimiento').value;
        if (!fechaNac) return;
        const hoy = new Date();
        const nac = new Date(fechaNac);
        let edad = hoy.getFullYear() - nac.getFullYear();
        const m = hoy.getMonth() - nac.getMonth();
        if (m < 0 || (m === 0 && hoy.getDate() < nac.getDate())) edad--;
        document.getElementById('edad').value = Math.max(0, edad);
        document.getElementById('clave_edad_id').value = 3;
    }