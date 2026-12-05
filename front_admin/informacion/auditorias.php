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
    <title>Auditorías | Aquelarre</title>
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
        <a href="index.php">Información</a>
    </nav>
    <section class="contenido">
        <div class="barra-listado">
            <h1 class="titulo-vista">Auditorías</h1>
            <a class="boton boton-secundario" href="index.php">Volver a estadísticas</a>
        </div>
        <form id="filtros-auditoria" class="formulario">
            <div class="campo">
                <label for="usuario-auditoria">Administrador</label>
                <select id="usuario-auditoria">
                    <option value="">Todos</option>
                </select>
            </div>
            <div class="campo">
                <label for="desde-auditoria">Desde</label>
                <input id="desde-auditoria" type="date">
            </div>
            <div class="campo">
                <label for="hasta-auditoria">Hasta</label>
                <input id="hasta-auditoria" type="date">
            </div>
            <div class="campo">
                <label for="tipo-auditoria">Tipo de acción</label>
                <input id="tipo-auditoria" type="search" maxlength="200" placeholder="Ej. Editó, Creó, Rechazó">
            </div>
            <div class="acciones">
                <button class="boton" type="submit">Aplicar filtros</button>
                <button id="limpiar-filtros" class="boton boton-secundario" type="button">Limpiar</button>
            </div>
        </form>
        <div id="lista" class="lista-fichas" aria-live="polite">
            <p class="estado-vacio">Cargando auditorías...</p>
        </div>
        <button id="cargar-mas" class="boton boton-secundario" type="button" hidden>Cargar más</button>
    </section>
</main>
<script>
const formulario = document.querySelector('#filtros-auditoria');
const usuario = document.querySelector('#usuario-auditoria');
const desde = document.querySelector('#desde-auditoria');
const hasta = document.querySelector('#hasta-auditoria');
const tipo = document.querySelector('#tipo-auditoria');
const lista = document.querySelector('#lista');
const botonCargarMas = document.querySelector('#cargar-mas');
let cursor = null;
let tieneMas = true;
let cargando = false;
let reiniciarPendiente = false;
let administradoresCargados = false;

function crearTexto(tag, texto, clase) {
    const elemento = document.createElement(tag);
    elemento.textContent = texto ?? '';
    if (clase) elemento.className = clase;
    return elemento;
}

function cargarAdministradores(items) {
    if (administradoresCargados) return;
    for (const administrador of items || []) {
        usuario.append(new Option(administrador.alias, String(administrador.id)));
    }
    administradoresCargados = true;
}

function agregarAuditoria(auditoria) {
    const ficha = document.createElement('article');
    ficha.className = 'ficha';
    const cabecera = document.createElement('div');
    cabecera.className = 'cabecera-ficha';
    cabecera.append(
        crearTexto('strong', auditoria.usuario || 'Usuario'),
        crearTexto('span', auditoria.registro)
    );
    ficha.append(cabecera, crearTexto('p', auditoria.accion));
    lista.append(ficha);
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
        lista.replaceChildren(crearTexto('p', 'Cargando auditorías...', 'estado-vacio'));
    }
    const primeraPagina = cursor === null;
    cargando = true;
    botonCargarMas.disabled = true;
    botonCargarMas.hidden = true;

    const parametros = new URLSearchParams({ accion: 'auditorias' });
    if (usuario.value) parametros.set('usuario_id', usuario.value);
    if (desde.value) parametros.set('desde', desde.value);
    if (hasta.value) parametros.set('hasta', hasta.value);
    if (tipo.value.trim()) parametros.set('tipo', tipo.value.trim());
    if (cursor) parametros.set('cursor', String(cursor));

    try {
        const respuesta = await fetch('../../backend/ctrl_estadisticas.php?' + parametros.toString(), {
            headers: { 'Accept': 'application/json' }
        });
        const resultado = await respuesta.json();
        if (!resultado.success) throw new Error(resultado.error || 'No fue posible consultar las auditorías.');
        cargarAdministradores(resultado.data.administradores);
        const items = resultado.data.items || [];
        if (primeraPagina) lista.replaceChildren();
        if (!items.length && primeraPagina) {
            lista.append(crearTexto('p', 'No hay auditorías para los filtros seleccionados.', 'estado-vacio'));
        } else {
            for (const auditoria of items) agregarAuditoria(auditoria);
        }
        cursor = resultado.data.cursor ?? null;
        tieneMas = Boolean(resultado.data.tiene_mas);
    } catch (error) {
        if (primeraPagina) {
            lista.replaceChildren(crearTexto('p', error.message || 'No fue posible cargar las auditorías.', 'mensaje mensaje-error'));
        } else {
            alert(error.message || 'No fue posible cargar más auditorías.');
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

formulario.addEventListener('submit', event => {
    event.preventDefault();
    if (desde.value && hasta.value && desde.value > hasta.value) {
        hasta.setCustomValidity('La fecha final debe ser igual o posterior a la fecha inicial.');
        hasta.reportValidity();
        return;
    }
    hasta.setCustomValidity('');
    cargar(true);
});
hasta.addEventListener('change', () => hasta.setCustomValidity(''));
document.querySelector('#limpiar-filtros').addEventListener('click', () => {
    formulario.reset();
    hasta.setCustomValidity('');
    cargar(true);
});
botonCargarMas.addEventListener('click', () => cargar());
cargar();
</script>
</body>
</html>
