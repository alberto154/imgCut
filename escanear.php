<?php
header('Content-Type: application/json');

$directorio = 'imagenes/';
$archivos_validos = [];

if (file_exists($directorio)) {
    $archivos = scandir($directorio);
    foreach ($archivos as $archivo) {
        $ext = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));
        // Solo cogemos imágenes válidas
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
            $archivos_validos[] = $archivo;
        }
    }
}

// Devolvemos la lista en formato JSON para que JavaScript la entienda
echo json_encode($archivos_validos);
?>