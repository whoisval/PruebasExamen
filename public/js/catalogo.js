const porId = (id) => document.getElementById(id);

const catalogo = porId('catalogo');
const tipo = catalogo.dataset.tipo;
const base = catalogo.dataset.base;
const esCancion = tipo === 'canciones';
const recurso = esCancion ? 'cancion' : 'cantante';
const urlCatalogo = `${base}/${tipo}`;

const formulario = porId('formulario');
const campos = formulario.elements;
const editor = porId('editor');
const botonGuardar = formulario.querySelector('button[type="submit"]');

let registros = [];
let idEnEdicion = null;
let datosOriginales = {};
let ultimaConsulta = 0;

// Peticiones a las rutas /gestion con la sesión del navegador.
async function pedir(url, metodo = 'GET', datos = null) {
    const opciones = {
        method: metodo,
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
    };

    if (datos !== null) {
        opciones.headers['Content-Type'] = 'application/json';
        opciones.body = JSON.stringify(datos);
    }

    const respuesta = await fetch(url, opciones);

    if (respuesta.status === 401 || respuesta.status === 419) {
        throw new Error('Tu sesión venció. Vuelve a iniciar sesión.');
    }

    if (respuesta.status === 204) {
        return {};
    }

    const contenido = await respuesta.json().catch(() => null);

    if (!respuesta.ok) {
        const errores = contenido?.errores ?? contenido?.errors ?? {};
        const detalle = Object.values(errores).flat().join(' ');

        throw new Error(
            detalle ||
            contenido?.mensaje ||
            contenido?.message ||
            `La petición falló (HTTP ${respuesta.status}).`
        );
    }

    if (contenido === null) {
        throw new Error('Laravel no devolvió una respuesta JSON válida.');
    }

    return contenido;
}

function mostrarAviso(mensaje, esError = false) {
    const aviso = porId('aviso');

    aviso.className = esError
        ? 'rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700'
        : 'rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700';

    aviso.textContent = mensaje;
    aviso.hidden = false;
}

function nombreDelRegistro(registro) {
    return esCancion ? registro.nombre : registro.nombre_artistico;
}

// Listado y orden por duración.
async function cargarRegistros() {
    const consulta = ++ultimaConsulta;
    const orden = porId('orden')?.value;

    const url = orden
        ? `${urlCatalogo}/obtener-duracion/${orden}`
        : urlCatalogo;

    const respuesta = await pedir(url);

    // tipo vale "cantantes" o "canciones", según la vista abierta.
    const lista = respuesta[tipo];

    if (!Array.isArray(lista)) {
        throw new Error(`La respuesta de Laravel no contiene la lista "${tipo}".`);
    }

    if (consulta === ultimaConsulta) {
        registros = lista;
        dibujarTabla();
    }
}

function agregarCelda(fila, valor = '') {
    const celda = fila.insertCell();
    celda.className = 'px-5 py-4 text-slate-700';
    celda.textContent = valor;
    return celda;
}

function agregarBoton(celda, texto, colores, accion) {
    const boton = document.createElement('button');

    boton.type = 'button';
    boton.textContent = texto;
    boton.className = `mr-2 rounded-md px-3 py-1.5 text-xs font-semibold ${colores}`;

    boton.addEventListener('click', async () => {
        boton.disabled = true;

        try {
            await accion();
        } catch (error) {
            mostrarAviso(error.message, true);
        } finally {
            boton.disabled = false;
        }
    });

    celda.appendChild(boton);
}

function dibujarTabla() {
    const cuerpo = porId('filas');
    const busqueda = porId('buscar').value.trim().toLowerCase();
    const estado = porId('estado').value;

    cuerpo.replaceChildren();

    for (const registro of registros) {
        const nombre = nombreDelRegistro(registro);
        const textoBuscable = `${registro.id} ${nombre}`.toLowerCase();
        const estadoRegistro = registro.activo ? '1' : '0';

        if (!textoBuscable.includes(busqueda)) {
            continue;
        }

        if (estado !== '' && estadoRegistro !== estado) {
            continue;
        }

        const fila = cuerpo.insertRow();
        fila.className = 'hover:bg-slate-50';

        agregarCelda(fila, registro.id);
        agregarCelda(fila, nombre);

        if (esCancion) {
            agregarCelda(fila, registro.cantante.nombre_artistico);
            agregarCelda(fila, registro.duracion);
        } else {
            agregarCelda(fila, registro.fecha_nacimiento);
            agregarCelda(fila, registro.canciones.length);
        }

        const etiqueta = document.createElement('span');

        etiqueta.textContent = registro.activo ? 'Activo' : 'Inactivo';
        etiqueta.className = registro.activo
            ? 'rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700'
            : 'rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600';

        agregarCelda(fila).appendChild(etiqueta);

        const acciones = agregarCelda(fila);

        // agregarBoton(
        //     acciones,
        //     'Ver',
        //     'bg-slate-100 text-slate-700',
        //     () => verDetalle(registro.id)
        // );

        agregarBoton(
            acciones,
            'Editar',
            'bg-amber-100 text-amber-700',
            () => abrirFormulario(registro.id)
        );

        agregarBoton(
            acciones,
            registro.activo ? 'Desactivar' : 'Activar',
            registro.activo
                ? 'bg-orange-100 text-orange-700'
                : 'bg-green-100 text-green-700',
            () => cambiarEstado(registro.id)
        );

        agregarBoton(
            acciones,
            'Eliminar',
            'bg-red-100 text-red-700',
            () => eliminarRegistro(registro.id, nombre)
        );
    }

    if (cuerpo.rows.length === 0) {
        const celda = agregarCelda(cuerpo.insertRow(), 'Sin resultados.');
        celda.colSpan = 6;
    }
}

// Consulta individual con las relaciones.
// async function verDetalle(id) {
//     const respuesta = await pedir(`${urlCatalogo}/${id}`);
//     const registro = respuesta[recurso];

//     const lineas = [
//         `ID: ${registro.id}`,
//         `Nombre: ${nombreDelRegistro(registro)}`,
//     ];

//     if (esCancion) {
//         lineas.push(`Cantante: ${registro.cantante.nombre_artistico}`);
//         lineas.push(`Duración: ${registro.duracion} segundos`);
//     } else {
//         const titulos = registro.canciones.map((cancion) => cancion.nombre);

//         lineas.push(`Fecha de nacimiento: ${registro.fecha_nacimiento}`);
//         lineas.push(`Canciones: ${titulos.join(', ') || 'Sin canciones'}`);
//     }

//     lineas.push(`Estado: ${registro.activo ? 'Activo' : 'Inactivo'}`);

//     porId('textoDetalle').textContent = lineas.join('\n');
//     porId('detalle').showModal();
// }

// El estado se modifica exclusivamente desde el botón Activar/Desactivar.
function leerFormulario() {
    if (esCancion) {
        return {
            nombre: campos.nombre.value.trim(),
            cantante_id: Number(campos.cantante_id.value),
            duracion: Number(campos.duracion.value),
        };
    }

    return {
        nombre_artistico: campos.nombre.value.trim(),
        fecha_nacimiento: campos.fecha_nacimiento.value,
    };
}

async function abrirFormulario(id = null) {
    let registro = null;

    if (id !== null) {
        const respuesta = await pedir(`${urlCatalogo}/${id}`);
        registro = respuesta[recurso];
    }

    formulario.reset();
    porId('errorForm').textContent = '';

    const nombreRecurso = esCancion ? 'canción' : 'cantante';
    porId('titulo').textContent = `${registro ? 'Editar' : 'Registrar'} ${nombreRecurso}`;

    campos.nombre.value = registro ? nombreDelRegistro(registro) : '';

    if (esCancion) {
        const respuesta = await pedir(`${base}/cantantes`);
        const cantantes = respuesta.cantantes;

        if (cantantes.length === 0) {
            throw new Error('Primero registra un cantante para poder agregar una canción.');
        }

        const selector = campos.cantante_id;
        selector.replaceChildren(new Option('Selecciona un cantante', ''));

        for (const cantante of cantantes) {
            selector.add(new Option(cantante.nombre_artistico, cantante.id));
        }

        selector.value = registro ? String(registro.cantante_id) : '';
        campos.duracion.value = registro?.duracion ?? '';
    } else {
        campos.fecha_nacimiento.value = registro?.fecha_nacimiento ?? '';
    }

    idEnEdicion = id;
    datosOriginales = registro ? leerFormulario() : {};

    editor.showModal();
    campos.nombre.focus();
}

// Crear con POST o actualizar solo los campos modificados con PATCH.
formulario.addEventListener('submit', async (evento) => {
    evento.preventDefault();

    if (botonGuardar.disabled) {
        return;
    }

    const esNuevo = idEnEdicion === null;
    const datos = leerFormulario();

    if (!esNuevo) {
        for (const campo of Object.keys(datos)) {
            if (datos[campo] === datosOriginales[campo]) {
                delete datos[campo];
            }
        }

        if (Object.keys(datos).length === 0) {
            porId('errorForm').textContent = 'No hay cambios para guardar.';
            return;
        }
    }

    botonGuardar.disabled = true;
    porId('errorForm').textContent = '';

    try {
        const url = esNuevo ? urlCatalogo : `${urlCatalogo}/${idEnEdicion}`;
        const metodo = esNuevo ? 'POST' : 'PATCH';
        const respuesta = await pedir(url, metodo, datos);

        editor.close();
        await cargarRegistros();
        mostrarAviso(respuesta.mensaje);
    } catch (error) {
        if (editor.open) {
            porId('errorForm').textContent = error.message;
        } else {
            mostrarAviso(error.message, true);
        }
    } finally {
        botonGuardar.disabled = false;
    }
});

// PATCH sin Body: Laravel invierte el valor actual de activo.
async function cambiarEstado(id) {
    const respuesta = await pedir(
        `${urlCatalogo}/${id}/toggle-active`,
        'PATCH'
    );

    await cargarRegistros();
    mostrarAviso(respuesta.mensaje);
}

async function eliminarRegistro(id, nombre) {
    if (!window.confirm(`¿Eliminar "${nombre}"?`)) {
        return;
    }

    const respuesta = await pedir(`${urlCatalogo}/${id}`, 'DELETE');

    await cargarRegistros();
    mostrarAviso(respuesta.mensaje);
}

// Eventos de la página.
porId('nuevo').addEventListener('click', () => {
    abrirFormulario().catch((error) => mostrarAviso(error.message, true));
});

porId('buscar').addEventListener('input', dibujarTabla);
porId('estado').addEventListener('change', dibujarTabla);

if (esCancion) {
    porId('orden').addEventListener('change', () => {
        cargarRegistros().catch((error) => mostrarAviso(error.message, true));
    });
}

cargarRegistros().catch((error) => mostrarAviso(error.message, true));