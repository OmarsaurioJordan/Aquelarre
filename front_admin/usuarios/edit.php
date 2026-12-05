<?php session_start(); if (!isset($_SESSION['usuario_id'])||!in_array($_SESSION['usuario_estado']??'',['Administrador','Master'],true)){header('Location: ../../front_general/sesion/index.php');exit;} $id=(int)($_GET['id']??0); $master=($_SESSION['usuario_estado']??'')==='Master'; if(empty($_SESSION['csrf_token'])){$_SESSION['csrf_token']=bin2hex(random_bytes(32));} $csrf=$_SESSION['csrf_token']; ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Editar usuario | Aquelarre</title><link rel="stylesheet" href="../../front_data/estilos.css"></head><body><main class="contenido"><form class="formulario" action="../../backend/ctrl_usuarios.php" method="post"><h1 class="titulo-vista">Editar usuario</h1><input type="hidden" name="accion" value="editar"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>"><div class="campo"><label for="nombre">Nombre</label><input id="nombre" name="nombre" required></div><div class="campo"><label for="alias">Alias</label><input id="alias" name="alias" required></div><div class="campo"><label for="nacimiento">Nacimiento</label><input id="nacimiento" name="nacimiento" type="date"></div><div class="campo"><label for="genero_id">Género</label><select id="genero_id" name="genero_id" required><option value="1">Mujer</option><option value="2">Hombre</option><option value="3">Otro</option></select></div><div class="campo"><label for="pais_id">País</label><select id="pais_id" name="pais_id" required><option value="1">Colombia</option></select></div><div class="campo"><label for="zodiaco">Zodiaco</label><select id="zodiaco" name="zodiaco"><?php for($i=0;$i<=12;$i++){echo '<option value="'.$i.'">'.$i.'</option>'; } ?></select></div><div class="campo"><label for="email">Correo electrónico</label><input id="email" name="email" type="email"></div><div class="campo"><label for="telefono">Teléfono</label><input id="telefono" name="telefono"></div><div class="campo"><label for="estado_id">Estado</label><select id="estado_id" name="estado_id"><option value="1">Miembro</option><option value="2">Restringido</option><option value="3">Bloqueado</option><option value="4">Eliminado</option><?php if($master){?><option value="5">Administrador</option><option value="6">Master</option><?php } ?></select></div><fieldset class="grupo-opciones"><legend>Visibilidad</legend><label><input type="checkbox" name="is_visible" value="1" checked>Perfil público visible</label></fieldset><div class="acciones"><button class="boton" type="submit">Guardar</button><a class="boton boton-secundario" href="index.php">Cancelar</a></div></form></main><script>fetch('../../backend/ctrl_usuarios.php?accion=ver_admin&id=<?= $id ?>',{headers:{'Accept':'application/json'}}).then(r=>r.json()).then(d=>{if(!d.success)return;const u=d.data;for(const k of ['nombre','alias','nacimiento','telefono','email']){const e=document.querySelector('[name='+k+']');if(e)e.value=u[k]||'';}for(const k of ['genero_id','pais_id','zodiaco','estado_id']){const e=document.querySelector('[name='+k+']');if(e)e.value=u[k]||0;}document.querySelector('[name=is_visible]').checked=!!Number(u.is_visible);});</script><script>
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