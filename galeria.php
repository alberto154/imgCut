<?php
// Rutas a las carpetas de las imágenes procesadas
$dir_grandes = 'convertidas_webp/800/';
$dir_minis = 'convertidas_webp/200/';

// Leer las imágenes de la carpeta
$imagenes = [];
if (file_exists($dir_grandes)) {
    $archivos = scandir($dir_grandes);
    foreach ($archivos as $archivo) {
        // Solo cogemos los archivos .webp
        if (pathinfo($archivo, PATHINFO_EXTENSION) === 'webp') {
            $imagenes[] = $archivo;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visor de Producto Dinámico</title>
    <style>
        /* ESTILOS GENERALES */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background-color: #121212;
            color: #ffffff;
            font-family: sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .galeria-producto {
            display: flex;
            flex-direction: column;
            align-items: center;
            max-width: 800px;
            width: 100%;
        }
        .visor-principal {
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.5);
        }
        .visor-principal img {
            max-width: 100%;
            height: auto;
            display: block;
        }
        .tira-miniaturas {
            display: flex;
            justify-content: center;
            flex-wrap: wrap; /* Por si hay muchas imágenes, que pasen a la siguiente línea */
            gap: 10px;
            list-style: none;
            width: 100%;
            padding: 0;
        }
        .miniaturas-item {
            width: calc(25% - 10px);
            max-width: 90px;
            height: 90px;
            cursor: pointer;
            border: 2px solid #ccc;
            border-radius: 4px;
            overflow: hidden;
            transition: all 0.2s ease;
            display: flex;
            justify-content: center;
            align-items: center;
            background-color: #fff;
        }
        .miniaturas-item:hover { border-color: #000; }
        .miniaturas-item.activa { border: 3px solid #000; }
        .miniaturas-item img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }
    </style>
</head>
<body>

    <div class="galeria-producto">
        <?php if (count($imagenes) > 0): ?>
            
            <div class="visor-principal">
                <img id="imagen-principal" src="<?= $dir_grandes . $imagenes[0] ?>" alt="Visión general del producto">
            </div>

            <ul class="tira-miniaturas" id="lista-miniaturas">
                <?php foreach ($imagenes as $index => $img): ?>
                    <li class="miniaturas-item <?= $index === 0 ? 'activa' : '' ?>" data-full-image="<?= $dir_grandes . $img ?>">
                        <img src="<?= $dir_minis . $img ?>" alt="Vista miniatura <?= $index + 1 ?>">
                    </li>
                <?php endforeach; ?>
            </ul>

        <?php else: ?>
            <p>No se encontraron imágenes procesadas. ¡Ejecuta el optimizador primero!</p>
        <?php endif; ?>
    </div>

    <script>
        // Seleccionamos los elementos clave
        const visorPrincipal = document.getElementById('imagen-principal');
        const listaMiniaturas = document.getElementById('lista-miniaturas');
        
        if (listaMiniaturas) {
            const miniaturas = listaMiniaturas.querySelectorAll('.miniaturas-item');

            // Para cada miniatura...
            miniaturas.forEach(miniatura => {
                miniatura.addEventListener('click', function() {
                    // Quita la clase 'activa' a la actual
                    listaMiniaturas.querySelector('.miniaturas-item.activa').classList.remove('activa');
                    // Añade la clase 'activa' a la clickeada
                    this.classList.add('activa');
                    // Actualiza la imagen del visor principal
                    visorPrincipal.src = this.getAttribute('data-full-image');
                });
            });
        }
    </script>

</body>
</html>