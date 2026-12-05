<?php
session_start();
if (!isset($_SESSION['usuario_id']) || !in_array($_SESSION['usuario_estado'] ?? '', ['Administrador', 'Master'], true)) { header('Location: ../../front_general/sesion/index.php'); exit; }
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Países | Aquelarre</title><link rel="stylesheet" href="../../front_data/estilos.css"></head><body>
<header class="app-header"><div class="header-user"><span>Administración</span></div><img class="header-logo" src="../../front_data/logotipo.png" alt="Aquelarre"><div class="header-actions"><a class="boton-circulo" href="../../front_general/sesion/opciones.php">⚙</a></div></header>
<main class="layout-general"><nav class="navegacion" aria-label="Administración"><a href="../usuarios/index.php">Usuarios</a><a href="../solicitudes/index.php">Solicitudes</a><a href="../libros/index.php">Libros</a><a href="../eventos/index.php">Eventos</a><a href="../autores/index.php">Autores</a><a href="../etiquetas/index.php">Etiquetas</a><a href="index.php" aria-current="page">Países</a><a href="../idiomas/index.php">Idiomas</a><a href="../informacion/index.php">Información</a></nav>
<section class="contenido"><div class="barra-listado"><h1 class="titulo-vista">Países</h1><a class="boton" href="create.php">Nuevo país</a></div><div id="lista" class="lista-fichas"></div></section></main>
<script>
async function cargar() {
 const r=await fetch('../../backend/ctrl_paises.php',{headers:{'Accept':'application/json'}}); const d=await r.json(); const l=document.querySelector('#lista');
 if(!d.success){l.innerHTML='<p class="mensaje mensaje-error">'+d.error+'</p>';return;}
 l.innerHTML=(d.data.items||[]).map(p=>`<article class="ficha"><div class="cabecera-ficha"><strong>${p.nombre}</strong><a class="boton boton-secundario" href="edit.php?id=${p.id}">Editar</a></div><span>${p.alias}</span></article>`).join('')||'<p class="estado-vacio">No hay países.</p>';
} cargar();
</script></body></html>