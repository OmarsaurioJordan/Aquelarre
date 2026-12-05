<?php session_start(); if (!isset($_SESSION['usuario_id'])||!in_array($_SESSION['usuario_estado']??'',['Administrador','Master'],true)){header('Location: ../../front_general/sesion/index.php');exit;} if(empty($_SESSION['csrf_token'])){$_SESSION['csrf_token']=bin2hex(random_bytes(32));} $csrf=$_SESSION['csrf_token']; ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Crear evento | Aquelarre</title><link rel="stylesheet" href="../../front_data/estilos.css"></head><body><main class="contenido"><form class="formulario" action="../../backend/ctrl_eventos.php" method="post" enctype="multipart/form-data"><h1 class="titulo-vista">Crear evento</h1><input type="hidden" name="accion" value="crear"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>"><div class="campo"><label for="nombre">Nombre</label><input id="nombre" name="nombre" required></div><div class="campo"><label for="cuando">Fecha y hora</label><input id="cuando" name="cuando" type="datetime-local" required></div><div class="campo"><label for="donde">Lugar</label><input id="donde" name="donde"></div><div class="campo"><label for="responsable_id">Responsable</label><select id="responsable_id" name="responsable_id" required><option value="<?= (int) $_SESSION['usuario_id'] ?>">Usuario actual</option></select></div><div class="campo"><label for="etiqueta_id">Etiqueta</label><select id="etiqueta_id" name="etiqueta_id"><option value="">Sin etiqueta</option></select></div><div class="campo"><label for="libro_id">Libro relacionado</label><select id="libro_id" name="libro_id"><option value="">Sin libro</option></select></div><div class="campo"><label for="link">Enlace</label><input id="link" name="link" type="url" maxlength="2048"></div><div class="campo"><label for="costo">Costo COP</label><input id="costo" name="costo" type="number" min="0" value="0"></div><div class="campo"><label for="aforo">Aforo</label><input id="aforo" name="aforo" type="number" min="0" value="0"></div><div class="campo"><label for="imagen">Imagen promocional</label><input id="imagen" name="imagen" type="file" accept="image/png,image/jpeg,image/bmp,image/webp,image/jif,image/jfif,.jif,.jfif"></div><div class="campo"><label for="description">Descripción</label><textarea id="description" name="description" maxlength="2000"></textarea></div><fieldset class="grupo-opciones"><legend>Opciones</legend><label><input type="checkbox" name="is_solofile" value="1">Mostrar principalmente la imagen</label><label><input type="checkbox" name="is_activo" value="1" checked>Evento activo</label></fieldset><div class="acciones"><button class="boton" type="submit">Guardar</button><a class="boton boton-secundario" href="index.php">Cancelar</a></div></form></main><script src="../../scripts/procesa_panfletos.js"></script><script>const imagen=document.querySelector('#imagen');imagen.addEventListener('change',async()=>{try{await procesaPanfleto(imagen);}catch(error){alert(error.message);}});Promise.all([fetch('../../backend/ctrl_etiquetas.php',{headers:{'Accept':'application/json'}}).then(r=>r.json()),fetch('../../backend/ctrl_libros.php?accion=buscar',{headers:{'Accept':'application/json'}}).then(r=>r.json()),fetch('../../backend/ctrl_usuarios.php?accion=buscar',{headers:{'Accept':'application/json'}}).then(r=>r.json())]).then(([e,l,u])=>{if(e.success)document.querySelector('#etiqueta_id').insertAdjacentHTML('beforeend',e.data.items.map(x=>`<option value="${x.id}">${x.nombre}</option>`).join(''));if(l.success)document.querySelector('#libro_id').insertAdjacentHTML('beforeend',l.data.items.map(x=>`<option value="${x.id}">${x.nombre}</option>`).join(''));if(u.success)document.querySelector('#responsable_id').insertAdjacentHTML('beforeend',u.data.items.map(x=>`<option value="${x.id}">${x.alias}</option>`).join(''));});</script><script>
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