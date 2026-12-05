async function procesaFoto(input) {
    const archivo = input.files?.[0];
    if (!archivo) return;
    input.dataset.procesado = 'false';

    if (archivo.size > 15 * 1024 * 1024) {
        throw new Error('La imagen supera el tamaño permitido.');
    }

    const extensionesPermitidas = /\.(png|jpe?g|bmp|webp|jif|jfif)$/i;
    if (!archivo.type.startsWith('image/') && !extensionesPermitidas.test(archivo.name)) {
        throw new Error('Selecciona una imagen PNG, JPG, BMP, WebP o JIF.');
    }

    const bitmap = await createImageBitmap(archivo);
    const lado = 128;
    const canvas = document.createElement('canvas');
    canvas.width = lado;
    canvas.height = lado;
    const contexto = canvas.getContext('2d');
    if (!contexto || bitmap.width < 1 || bitmap.height < 1) {
        bitmap.close();
        throw new Error('No fue posible procesar la imagen.');
    }

    const recorte = Math.min(bitmap.width, bitmap.height);
    const origenX = (bitmap.width - recorte) / 2;
    const origenY = (bitmap.height - recorte) / 2;
    let blob;
    try {
        contexto.drawImage(bitmap, origenX, origenY, recorte, recorte, 0, 0, lado, lado);
        blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/webp', 0.88));
    } finally {
        bitmap.close();
    }
    if (!blob || blob.type !== 'image/webp') {
        throw new Error('El navegador no pudo generar una imagen WebP.');
    }

    const procesado = new File([blob], 'avatar.webp', { type: 'image/webp' });
    const transferencia = new DataTransfer();
    transferencia.items.add(procesado);
    input.files = transferencia.files;
    input.dataset.procesado = 'true';
}

const avatarInputProcesado = document.querySelector('#avatar');
avatarInputProcesado?.form?.addEventListener('submit', event => {
    if (avatarInputProcesado.files.length && avatarInputProcesado.dataset.procesado !== 'true') {
        event.preventDefault();
        alert('Espera a que termine el procesamiento del avatar o vuelve a seleccionar la imagen.');
    }
});