<?php
session_start();
if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['usuario_estado'] ?? '', ['Administrador', 'Master'], true)) {
    header('Location: ../../front_general/sesion/index.php');
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Información | Administración</title>
    <link rel="stylesheet" href="../../front_data/estilos.css">
</head>
<body>
<header class="app-header">
    <div class="header-user"><span>Administración</span></div>
    <img class="header-logo" src="../../front_data/logotipo.png" alt="Aquelarre">
    <div class="header-actions">
        <a class="boton-circulo" href="../../front_general/sesion/opciones.php" aria-label="Opciones de cuenta">⚙</a>
    </div>
</header>
<main class="layout-general">
    <nav class="navegacion" aria-label="Navegación administrativa">
        <a href="../usuarios/index.php">Usuarios</a>
        <a href="../solicitudes/index.php">Solicitudes</a>
        <a href="../libros/index.php">Libros</a>
        <a href="../eventos/index.php">Eventos</a>
        <a href="../autores/index.php">Autores</a>
        <a href="../etiquetas/index.php">Etiquetas</a>
        <a href="../paises/index.php">Países</a>
        <a href="../idiomas/index.php">Idiomas</a>
        <a href="index.php" aria-current="page">Información</a>
    </nav>
    <section class="contenido">
        <div class="barra-listado">
            <h1 class="titulo-vista">Estadísticas</h1>
            <a class="boton boton-secundario" href="auditorias.php">Auditorías</a>
        </div>
        <div class="acciones">
            <a class="boton" href="../../backend/ctrl_estadisticas.php?accion=backup_libros">Descargar respaldo de PDF</a>
            <a class="boton boton-secundario" href="../../backend/ctrl_estadisticas.php?accion=csv_zip">Descargar CSV de datos</a>
        </div>
        <div id="estadisticas" class="lista-fichas" aria-live="polite">
            <p class="estado-vacio">Cargando estadísticas...</p>
        </div>
        <section class="panel" aria-labelledby="titulo-generos">
            <h2 id="titulo-generos">Usuarios activos no administrativos por género</h2>
            <div id="distribucion-genero" class="lista-fichas"></div>
        </section>
        <section class="panel" aria-labelledby="titulo-libros-catalogo">
            <h2 id="titulo-libros-catalogo">Libros activos por catálogo</h2>
            <form id="buscar-catalogo" class="formulario">
                <div class="campo">
                    <label for="tipo-catalogo">Tipo de catálogo</label>
                    <select id="tipo-catalogo" required>
                        <option value="etiqueta">Etiqueta</option>
                        <option value="idioma">Idioma</option>
                        <option value="pais">País</option>
                        <option value="autor">Autor</option>
                    </select>
                </div>
                <div class="campo">
                    <label for="nombre-catalogo">Buscar por nombre</label>
                    <input id="nombre-catalogo" type="search" maxlength="255" required>
                </div>
                <button class="boton boton-secundario" type="submit">Buscar registros</button>
                <div class="campo">
                    <label for="registro-catalogo">Registro</label>
                    <select id="registro-catalogo" required>
                        <option value="">Busca un registro primero</option>
                    </select>
                </div>
                <button id="consultar-catalogo" class="boton" type="button" disabled>Consultar cantidad</button>
                <p id="resultado-catalogo" aria-live="polite"></p>
            </form>
        </section>
    </section>
</main>
<script>
const estadisticas = document.querySelector('#estadisticas');
const distribucionGenero = document.querySelector('#distribucion-genero');
const tipoCatalogo = document.querySelector('#tipo-catalogo');
const nombreCatalogo = document.querySelector('#nombre-catalogo');
const registroCatalogo = document.querySelector('#registro-catalogo');
const consultarCatalogo = document.querySelector('#consultar-catalogo');
const resultadoCatalogo = document.querySelector('#resultado-catalogo');
let solicitudCatalogo = 0;
let solicitudConteoCatalogo = 0;

function crearTexto(tag, texto, clase) {
    const elemento = document.createElement(tag);
    elemento.textContent = texto ?? '';
    if (clase) elemento.className = clase;
    return elemento;
}

async function cargarEstadisticas() {
    try {
        const respuesta = await fetch('../../backend/ctrl_estadisticas.php', {
            headers: { 'Accept': 'application/json' }
        });
        const resultado = await respuesta.json();
        if (!resultado.success) throw new Error(resultado.error || 'No fue posible cargar las estadísticas.');

        estadisticas.replaceChildren();
        for (const item of resultado.data.items || []) {
            const ficha = document.createElement('article');
            ficha.className = 'ficha';
            ficha.append(crearTexto('strong', item.nombre), crearTexto('p', new Intl.NumberFormat('es-CO').format(item.valor)));
            estadisticas.append(ficha);
        }

        distribucionGenero.replaceChildren();
        for (const genero of resultado.data.distribucion_genero || []) {
            const ficha = document.createElement('article');
            ficha.className = 'ficha';
            ficha.append(crearTexto('strong', genero.nombre), crearTexto('p', new Intl.NumberFormat('es-CO').format(genero.valor)));
            distribucionGenero.append(ficha);
        }
    } catch (error) {
        estadisticas.replaceChildren(crearTexto('p', error.message || 'No fue posible cargar las estadísticas.', 'mensaje mensaje-error'));
    }
}

async function buscarRegistrosCatalogo(event) {
    event.preventDefault();
    const tipo = tipoCatalogo.value;
    const nombre = nombreCatalogo.value.trim();
    if (!nombre) return;

    const solicitudActual = ++solicitudCatalogo;
    consultarCatalogo.disabled = true;
    resultadoCatalogo.textContent = 'Buscando registros...';
    registroCatalogo.replaceChildren();
    try {
        const controladores = {
            etiqueta: 'ctrl_etiquetas.php',
            idioma: 'ctrl_idiomas.php',
            pais: 'ctrl_paises.php',
            autor: 'ctrl_autores.php'
        };
        const parametros = new URLSearchParams();
        if (tipo === 'autor') parametros.set('nombre', nombre);
        const consulta = parametros.toString();
        const respuesta = await fetch(
            '../../backend/' + controladores[tipo] + (consulta ? '?' + consulta : ''),
            { headers: { 'Accept': 'application/json' } }
        );
        const resultado = await respuesta.json();
        if (!resultado.success) throw new Error(resultado.error || 'No fue posible buscar registros.');
        if (solicitudActual !== solicitudCatalogo || tipo !== tipoCatalogo.value) return;

        const termino = nombre.toLocaleLowerCase();
        const items = (resultado.data.items || []).filter(item =>
            tipo === 'autor' || item.nombre.toLocaleLowerCase().includes(termino)
        );
        if (!items.length) {
            registroCatalogo.append(new Option('No se encontraron registros', ''));
            resultadoCatalogo.textContent = '';
            return;
        }
        registroCatalogo.append(new Option('Selecciona un registro', ''));
        for (const item of items) {
            registroCatalogo.append(new Option(item.nombre, String(item.id)));
        }
        resultadoCatalogo.textContent = '';
    } catch (error) {
        if (solicitudActual !== solicitudCatalogo || tipo !== tipoCatalogo.value) return;
        registroCatalogo.append(new Option('No fue posible cargar registros', ''));
        resultadoCatalogo.textContent = error.message || 'No fue posible buscar registros.';
    }
}

async function consultarCantidadLibros() {
    if (!registroCatalogo.value) {
        resultadoCatalogo.textContent = 'Selecciona un registro.';
        return;
    }
    const tipo = tipoCatalogo.value;
    const id = registroCatalogo.value;
    const solicitudActual = ++solicitudConteoCatalogo;
    consultarCatalogo.disabled = true;
    const parametros = new URLSearchParams({
        accion: 'libros_catalogo',
        tipo,
        id
    });
    try {
        const respuesta = await fetch('../../backend/ctrl_estadisticas.php?' + parametros.toString(), {
            headers: { 'Accept': 'application/json' }
        });
        const resultado = await respuesta.json();
        if (!resultado.success) throw new Error(resultado.error || 'No fue posible consultar el catálogo.');
        if (solicitudActual !== solicitudConteoCatalogo
            || tipo !== tipoCatalogo.value || id !== registroCatalogo.value) return;
        resultadoCatalogo.textContent = 'Libros activos asociados: ' +
            new Intl.NumberFormat('es-CO').format(resultado.data.valor);
    } catch (error) {
        if (solicitudActual !== solicitudConteoCatalogo
            || tipo !== tipoCatalogo.value || id !== registroCatalogo.value) return;
        resultadoCatalogo.textContent = error.message || 'No fue posible consultar el catálogo.';
    } finally {
        if (solicitudActual === solicitudConteoCatalogo) {
            consultarCatalogo.disabled = !registroCatalogo.value;
        }
    }
}

document.querySelector('#buscar-catalogo').addEventListener('submit', buscarRegistrosCatalogo);
tipoCatalogo.addEventListener('change', () => {
    solicitudCatalogo++;
    solicitudConteoCatalogo++;
    registroCatalogo.replaceChildren(new Option('Busca un registro primero', ''));
    consultarCatalogo.disabled = true;
    resultadoCatalogo.textContent = '';
});
registroCatalogo.addEventListener('change', () => {
    solicitudConteoCatalogo++;
    consultarCatalogo.disabled = !registroCatalogo.value;
    resultadoCatalogo.textContent = '';
});
consultarCatalogo.addEventListener('click', consultarCantidadLibros);
cargarEstadisticas();
</script>
</body>
</html>
