

    // 5. Selects en    cascada (Estado -> Municipio -> Localidad)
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