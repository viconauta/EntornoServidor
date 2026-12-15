const salida = document.getElementById('salida');

fetch('../api.php')
    .then(res => res.json())
    .then(datos => {
        salida.innerHTML = datos.data.map(mueble => `
            <p>
                <strong>${mueble.title}</strong> (${mueble.company}) - ${mueble.price} €<br>
                <img src="${mueble.image}" alt="${mueble.title}" width="120">
            </p>
        `).join('');
    });