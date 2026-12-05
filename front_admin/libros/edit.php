<?php session_start(); if (!isset($_SESSION['usuario_id'])||!in_array($_SESSION['usuario_estado']??'',['Administrador','Master'],true)){header('Location: ../../front_general/sesion/index.php');exit;} $id=(int)($_GET['id']??0); if(empty($_SESSION['csrf_token'])){$_SESSION['csrf_token']=bin2hex(random_bytes(32));} $csrf=$_SESSION['csrf_token']; ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Editar libro | Aquelarre</title><link rel="stylesheet" href="../../front_data/estilos.css"></head><body><main class="contenido"><form class="formulario" action="../../backend/ctrl_libros.php" method="post" enctype="multipart/form-data"><h1 class="titulo-vista">Editar libro</h1><input type="hidden" name="accion" value="editar"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>"><div class="campo"><label for="nombre">Nombre</label><input id="nombre" name="nombre" required></div><div class="campo"><label for="pdf">Reemplazar PDF</label><input id="pdf" name="pdf" type="file" accept="application/pdf"></div><div class="campo"><label for="autor_id">Autor</label><select id="autor_id" name="autor_id"><option value="">Sin autor</option></select></div><div class="campo"><label for="idioma_id">Idioma</label><select id="idioma_id" name="idioma_id"><option value="">Sin idioma</option></select></div><div class="campo"><label for="pais_id">País</label><select id="pais_id" name="pais_id"><option value="">Sin país</option></select></div><div class="campo"><label for="publicado">Fecha de publicación</label><input id="publicado" name="publicado" type="date"></div><div class="campo"><label for="description">Descripción</label><textarea id="description" name="description" maxlength="2000"></textarea></div><fieldset class="grupo-opciones"><legend>Etiquetas</legend><div id="etiquetas"></div></fieldset><fieldset class="grupo-opciones"><legend>Estado</legend><label><input type="checkbox" name="is_activo" value="1" checked>Libro activo</label></fieldset><div class="acciones"><button class="boton" type="submit">Guardar</button><a class="boton boton-secundario" href="index.php">Cancelar</a></div></form></main><script>const id=<?= $id ?>;Promise.all([fetch('../../backend/ctrl_libros.php?accion=ver_admin&id='+id,{headers:{'Accept':'application/json'}}).then(r=>r.json()),fetch('../../backend/ctrl_autores.php',{headers:{'Accept':'application/json'}}).then(r=>r.json()),fetch('../../backend/ctrl_idiomas.php',{headers:{'Accept':'application/json'}}).then(r=>r.json()),fetch('../../backend/ctrl_paises.php',{headers:{'Accept':'application/json'}}).then(r=>r.json()),fetch('../../backend/ctrl_etiquetas.php',{headers:{'Accept':'application/json'}}).then(r=>r.json())]).then(([libro,autores,idiomas,paises,etiquetas])=>{if(!libro.success)return;const l=libro.data;document.querySelector('[name=nombre]').value=l.nombre||'';document.querySelector('[name=publicado]').value=l.publicado||'';document.querySelector('[name=description]').value=l.description||'';document.querySelector('[name=is_activo]').checked=!!Number(l.is_activo);if(autores.success)document.querySelector('#autor_id').insertAdjacentHTML('beforeend',autores.data.items.map(x=>`<option value="${x.id}" ${x.id==l.autor_id?'selected':''}>${x.nombre}</option>`).join(''));if(idiomas.success)document.querySelector('#idioma_id').insertAdjacentHTML('beforeend',idiomas.data.items.map(x=>`<option value="${x.id}" ${x.id==l.idioma_id?'selected':''}>${x.nombre}</option>`).join(''));if(paises.success)document.querySelector('#pais_id').insertAdjacentHTML('beforeend',paises.data.items.map(x=>`<option value="${x.id}" ${x.id==l.pais_id?'selected':''}>${x.nombre}</option>`).join(''));if(etiquetas.success)document.querySelector('#etiquetas').innerHTML=etiquetas.data.items.map(x=>`<label><input type="checkbox" name="etiqueta_id[]" value="${x.id}" ${l.etiquetas.includes(Number(x.id))?'checked':''}>${x.nombre}</label>`).join('');});</script><script>
const formularioJson = document.querySelector('.formulario');
const accionFormulario = formularioJson.querySelector('input[name="accion"]');
const mensajeJson = document.createElement('div');
mensajeJson.className = 'mensaje';
mensajeJson.setAttribute('role', 'status');
mensajeJson.hidden = true;
formularioJson.prepend(mensajeJson);

formularioJson.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    mensajeJson.hidden = true;
    const boton = evento.submitter;
    const destino = boton && boton.formAction ? boton.formAction : formularioJson.action;
    if (boton) boton.disabled = true;

    try {
        const respuesta = await fetch(destino, {
            method: 'POST',
            body: new FormData(formularioJson),
            headers: { 'Accept': 'application/json' }
        });
        const resultado = await respuesta.json();
        if (!respuesta.ok || !resultado.success) {
            throw new Error(resultado.error || 'No fue posible completar la operación.');
        }

        if (formularioJson.action.indexOf('ctrl_usuarios.php') !== -1 && accionFormulario && accionFormulario.value === 'crear' && resultado.data && resultado.data.clave_temporal) {
            mensajeJson.className = 'mensaje mensaje-exito';
            mensajeJson.textContent = 'Usuario creado. Clave temporal: ' + resultado.data.clave_temporal;
            mensajeJson.hidden = false;
            return;
        }

        window.location.href = 'index.php';
    } catch (error) {
        mensajeJson.className = 'mensaje mensaje-error';
        mensajeJson.textContent = error.message || 'No fue posible conectar con el servidor.';
        mensajeJson.hidden = false;
    } finally {
        if (boton) boton.disabled = false;
    }
});
</script></body></html>