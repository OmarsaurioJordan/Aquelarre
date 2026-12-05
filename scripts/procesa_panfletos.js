async function procesaPanfleto(input) {
    const archivo = input.files?.[0];
    if (!archivo) return;
    input.dataset.procesado = 'false';

    if (archivo.size > 30 * 1024 * 1024) {
        throw new Error('La imagen supera el tamaño permitido.');
    }

    const extensionesPermitidas = /\.(png|jpe?g|bmp|webp|jif|jfif)$/i;
    if (!archivo.type.startsWith('image/') && !extensionesPermitidas.test(archivo.name)) {
        throw new Error('Selecciona una imagen PNG, JPG, BMP, WebP o JIF.');
    }

    const bitmap = await createImageBitmap(archivo);
    if (bitmap.width < 1 || bitmap.height < 1) {
        bitmap.close();
        throw new Error('No fue posible procesar la imagen.');
    }
    const ancho = Math.min(1024, bitmap.width);
    const alto = Math.round(bitmap.height * (ancho / bitmap.width));
    const canvas = document.createElement('canvas');
    canvas.width = ancho;
    canvas.height = alto;
    const contexto = canvas.getContext('2d');
    if (!contexto) {
        bitmap.close();
        throw new Error('No fue posible procesar la imagen.');
    }
    let blob;
    try {
        contexto.drawImage(bitmap, 0, 0, ancho, alto);
        blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/webp', 0.88));
    } finally {
        bitmap.close();
    }
    if (!blob || blob.type !== 'image/webp') {
        throw new Error('El navegador no pudo generar una imagen WebP.');
    }

    const procesado = new File([blob], 'panfleto.webp', { type: 'image/webp' });
    const transferencia = new DataTransfer();
    transferencia.items.add(procesado);
    input.files = transferencia.files;
    input.dataset.procesado = 'true';
}

const imagenEventoProcesada = document.querySelector('#imagen');
imagenEventoProcesada?.form?.addEventListener('submit', event => {
    if (imagenEventoProcesada.files.length && imagenEventoProcesada.dataset.procesado !== 'true') {
        event.preventDefault();
        alert('Espera a que termine el procesamiento de la imagen o vuelve a seleccionarla.');
    }
});