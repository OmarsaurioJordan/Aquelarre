<?php
session_start();
if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['usuario_estado'] ?? '', ['Administrador', 'Master'], true)) {
    header('Location: ../../front_general/sesion/index.php');
    exit;
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Solicitudes | Administración</title>
    <link rel="stylesheet" href="../../front_data/estilos.css">
</head>
<body>
<header class="app-header">
    <div class="header-user"><span>Administración</span></div>
    <img class="header-logo" src="../../front_data/logotipo.png" alt="Aquelarre">
    <div class="header-actions"><a class="boton-circulo" href="../../front_general/sesion/opciones.php" aria-label="Opciones de cuenta">⚙</a></div>
</header>
<main class="layout-general">
    <nav class="navegacion" aria-label="Navegación administrativa">
        <a href="../usuarios/index.php">Usuarios</a>
        <a href="index.php" aria-current="page">Solicitudes</a>
        <a href="../libros/index.php">Libros</a>
        <a href="../eventos/index.php">Eventos</a>
        <a href="../autores/index.php">Autores</a>
        <a href="../etiquetas/index.php">Etiquetas</a>
        <a href="../paises/index.php">Países</a>
        <a href="../idiomas/index.php">Idiomas</a>
        <a href="../informacion/index.php">Información</a>
    </nav>
    <section class="contenido">
        <div class="barra-listado">
            <h1 class="titulo-vista">Solicitudes vigentes</h1>
            <select id="filtro-pdf" aria-label="Filtrar solicitudes">
                <option value="">Todas</option>
                <option value="con">Con PDF</option>
                <option value="sin">Sin PDF</option>
            </select>
        </div>
        <div id="lista" class="lista-fichas" aria-live="polite">
            <p class="estado-vacio">Cargando solicitudes...</p>
        </div>
        <button id="cargar-mas" class="boton boton-secundario" type="button" hidden>Cargar más</button>
    </section>
</main>
<script>
const csrf = <?= json_encode($csrf, JSON_HEX_TAG) ?>;
const lista = document.querySelector('#lista');
const filtroPdf = document.querySelector('#filtro-pdf');
const botonCargarMas = document.querySelector('#cargar-mas');
let cursor = null;
let tieneMas = true;
let cargando = false;
let reiniciarPendiente = false;

function crearTexto(tag, texto, clase) {
    const elemento = document.createElement(tag);
    elemento.textContent = texto ?? '';
    if (clase) elemento.className = clase;
    return elemento;
}

async function resolverSolicitud(accion, id, datos = {}) {
    const formulario = new FormData();
    formulario.set('accion', accion);
    formulario.set('id', id);
    formulario.set('csrf_token', csrf);
    for (const [clave, valor] of Object.entries(datos)) {
        formulario.set(clave, valor);
    }

    try {
        const respuesta = await fetch('../../backend/ctrl_solicitudes.php', {
            method: 'POST',
            body: formulario,
            headers: { 'Accept': 'application/json' }
        });
        const resultado = await respuesta.json();
        if (!resultado.success) {
            if (resultado.data?.libro_id) {
                alert(resultado.error || 'El libro se convirtió, pero ocurrió un problema al retirar el PDF original.');
                window.location.href = '../libros/edit.php?id=' + encodeURIComponent(resultado.data.libro_id);
                return;
            }
            throw new Error(resultado.error || 'No fue posible resolver la solicitud.');
        }
        if (resultado.tipo === 'solicitud_convertida') {
            window.location.href = '../libros/edit.php?id=' + encodeURIComponent(resultado.data.libro_id);
            return;
        }
        await cargar(true);
    } catch (error) {
        alert(error.message || 'No fue posible resolver la solicitud.');
    }
}

async function buscarLibros(consulta, resultados) {
    const nombre = consulta.value.trim();
    resultados.replaceChildren();
    if (!nombre) {
        resultados.append(crearTexto('p', 'Escribe un nombre para buscar.'));
        return;
    }

    resultados.append(crearTexto('p', 'Buscando en libros activos e inactivos...'));
    try {
        const estados = [1, 0];
        const respuestas = await Promise.all(estados.map(async estado => {
            const parametros = new URLSearchParams({
                accion: 'buscar',
                nombre,
                is_activo: String(estado)
            });
            const respuesta = await fetch('../../backend/ctrl_libros.php?' + parametros.toString(), {
                headers: { 'Accept': 'application/json' }
            });
            const resultado = await respuesta.json();
            if (!resultado.success) throw new Error(resultado.error || 'No fue posible buscar libros.');
            return resultado.data.items || [];
        }));
        const coincidencias = respuestas.flat();
        resultados.replaceChildren();
        if (!coincidencias.length) {
            resultados.append(crearTexto('p', 'No se encontraron libros con ese nombre.'));
            return;
        }

        resultados.append(crearTexto('p', 'Revisa estas coincidencias antes de convertir la solicitud:'));
        const listaResultados = document.createElement('ul');
        for (const libro of coincidencias) {
            const item = document.createElement('li');
            const autor = libro.autor ? ' — ' + libro.autor : '';
            item.textContent = libro.nombre + autor;
            listaResultados.append(item);
        }
        resultados.append(listaResultados);
    } catch (error) {
        resultados.replaceChildren(crearTexto('p', error.message || 'No fue posible buscar libros.', 'mensaje mensaje-error'));
    }
}

function crearFicha(solicitud) {
    const ficha = document.createElement('article');
    ficha.className = 'ficha';
    const cabecera = document.createElement('div');
    cabecera.className = 'cabecera-ficha';
    cabecera.append(
        crearTexto('strong', 'Solicitud #' + solicitud.id),
        crearTexto('span', solicitud.registro)
    );
    ficha.append(cabecera);
    ficha.append(crearTexto('p', solicitud.comentario || 'Sin comentario'));
    ficha.append(crearTexto('p', 'Usuario: ' + (solicitud.alias || '')));

    if (solicitud.filename) {
        ficha.append(crearTexto('p', 'PDF: ' + solicitud.filename));

        const buscar = document.createElement('details');
        const resumen = crearTexto('summary', 'Buscar libros por nombre antes de convertir');
        const formularioBusqueda = document.createElement('form');
        formularioBusqueda.className = 'formulario';
        const campo = document.createElement('div');
        campo.className = 'campo';
        const etiqueta = crearTexto('label', 'Nombre del libro existente');
        const consulta = document.createElement('input');
        consulta.type = 'search';
        consulta.required = true;
        consulta.maxLength = 100;
        etiqueta.htmlFor = 'buscar-libros-' + solicitud.id;
        consulta.id = etiqueta.htmlFor;
        campo.append(etiqueta, consulta);
        const botonBuscar = crearTexto('button', 'Buscar');
        botonBuscar.type = 'submit';
        botonBuscar.className = 'boton boton-secundario';
        const resultados = document.createElement('div');
        resultados.setAttribute('aria-live', 'polite');
        formularioBusqueda.append(campo, botonBuscar, resultados);
        formularioBusqueda.addEventListener('submit', event => {
            event.preventDefault();
            buscarLibros(consulta, resultados);
        });
        buscar.append(resumen, formularioBusqueda);
        ficha.append(buscar);

        const formularioConversion = document.createElement('form');
        formularioConversion.className = 'formulario';
        const campoNombre = document.createElement('div');
        campoNombre.className = 'campo';
        const etiquetaNombre = crearTexto('label', 'Nombre del libro oficial');
        const nombre = document.createElement('input');
        nombre.name = 'nombre';
        nombre.required = true;
        nombre.maxLength = 255;
        etiquetaNombre.htmlFor = 'nombre-libro-' + solicitud.id;
        nombre.id = etiquetaNombre.htmlFor;
        campoNombre.append(etiquetaNombre, nombre);
        const acciones = document.createElement('div');
        acciones.className = 'acciones';
        const botonConvertir = crearTexto('button', 'Convertir en libro');
        botonConvertir.type = 'submit';
        botonConvertir.className = 'boton';
        const botonRechazar = crearTexto('button', 'Rechazar PDF');
        botonRechazar.type = 'button';
        botonRechazar.className = 'boton boton-peligro';
        botonRechazar.addEventListener('click', () => {
            if (window.confirm('¿Rechazar la solicitud y eliminar el PDF enviado?')) {
                resolverSolicitud('rechazar_pdf', solicitud.id);
            }
        });
        acciones.append(botonConvertir, botonRechazar);
        formularioConversion.append(campoNombre, acciones);
        formularioConversion.addEventListener('submit', event => {
            event.preventDefault();
            resolverSolicitud('convertir_libro', solicitud.id, { nombre: nombre.value.trim() });
        });
        ficha.append(formularioConversion);
    } else {
        const acciones = document.createElement('div');
        acciones.className = 'acciones';
        const botonCerrar = crearTexto('button', 'Cerrar solicitud');
        botonCerrar.type = 'button';
        botonCerrar.className = 'boton';
        botonCerrar.addEventListener('click', () => resolverSolicitud('cerrar', solicitud.id));
        acciones.append(botonCerrar);
        ficha.append(acciones);
    }
    return ficha;
}

async function cargar(reiniciar = false) {
    if (cargando) {
        if (reiniciar) reiniciarPendiente = true;
        return;
    }
    if (!reiniciar && !tieneMas) return;
    if (reiniciar) {
        cursor = null;
        tieneMas = true;
        lista.replaceChildren(crearTexto('p', 'Cargando solicitudes...', 'estado-vacio'));
    }
    const primeraPagina = cursor === null;
    cargando = true;
    botonCargarMas.disabled = true;
    botonCargarMas.hidden = true;

    const parametros = new URLSearchParams({
        accion: 'buscar_admin',
        pdf: filtroPdf.value
    });
    if (cursor) parametros.set('cursor', String(cursor));

    try {
        const respuesta = await fetch('../../backend/ctrl_solicitudes.php?' + parametros.toString(), {
            headers: { 'Accept': 'application/json' }
        });
        const resultado = await respuesta.json();
        if (!resultado.success) throw new Error(resultado.error || 'No fue posible cargar las solicitudes.');
        const items = resultado.data.items || [];
        if (primeraPagina) lista.replaceChildren();
        if (!items.length && primeraPagina) {
            lista.append(crearTexto('p', 'No hay solicitudes vigentes.', 'estado-vacio'));
        } else {
            for (const solicitud of items) lista.append(crearFicha(solicitud));
        }
        cursor = resultado.data.cursor ?? null;
        tieneMas = Boolean(resultado.data.tiene_mas);
        botonCargarMas.hidden = !tieneMas;
    } catch (error) {
        if (primeraPagina) {
            lista.replaceChildren(crearTexto('p', error.message || 'No fue posible cargar las solicitudes.', 'mensaje mensaje-error'));
        } else {
            alert(error.message || 'No fue posible cargar las solicitudes.');
        }
    } finally {
        cargando = false;
        botonCargarMas.disabled = false;
        botonCargarMas.hidden = !tieneMas;
        if (reiniciarPendiente) {
            reiniciarPendiente = false;
            cargar(true);
        }
    }
}

filtroPdf.addEventListener('change', () => cargar(true));
botonCargarMas.addEventListener('click', () => cargar());
cargar();
</script>
</body>
</html>