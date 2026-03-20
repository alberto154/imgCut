<?php

ini_set('memory_limit', '512M');
set_time_limit(60); 

function formatearPeso($bytes) {
    $unidades = array('B', 'KB', 'MB', 'GB', 'TB');
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($unidades) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, 2) . ' ' . $unidades[$pow];
}

if (!isset($_GET['archivo'])) {
    die("❌ Error: No se indicó ningún archivo.");
}

$archivo = $_GET['archivo'];
$directorio_origen = 'imagenes/';
$ruta_original = $directorio_origen . $archivo;

if (!file_exists($ruta_original)) {
    die("❌ Error: El archivo no existe.");
}

$tiempo_inicio = microtime(true);

$peso_orig_bytes = filesize($ruta_original);
$peso_orig_txt = formatearPeso($peso_orig_bytes);

$directorio_destino = 'convertidas_webp/';
$directorio_procesadas = 'procesadas_ok/'; 
$carpeta_original_webp = $directorio_destino . 'original/';
$directorio_descartadas = 'descartadas/'; 

if (!is_dir($directorio_procesadas)) @mkdir($directorio_procesadas, 0777, true);
if (!is_dir($carpeta_original_webp)) @mkdir($carpeta_original_webp, 0777, true);
if (!is_dir($directorio_descartadas)) @mkdir($directorio_descartadas, 0777, true);

$tamanos = [800, 550, 200];
rsort($tamanos);
$calidad = 80;

$info = pathinfo($ruta_original);
$extension = strtolower($info['extension'] ?? '');
$nombre_archivo_base = $info['filename'];

$nombre_final = $nombre_archivo_base;
$contador = 1;
while (file_exists($carpeta_original_webp . $nombre_final . '.webp')) {
    $nombre_final = $nombre_archivo_base . '(' . $contador . ')';
    $contador++;
}

$imagen_orig = null;
switch ($extension) {
    case 'jpg': case 'jpeg': $imagen_orig = imagecreatefromjpeg($ruta_original); break;
    case 'png': 
        $imagen_orig = imagecreatefrompng($ruta_original);
        imagepalettetotruecolor($imagen_orig);
        imagealphablending($imagen_orig, true);
        imagesavealpha($imagen_orig, true);
        break;
    case 'gif': 
        $imagen_orig = imagecreatefromgif($ruta_original);
        imagepalettetotruecolor($imagen_orig);
        break;
}

if ($imagen_orig) {
    $ancho_orig = imagesx($imagen_orig);
    $alto_orig = imagesy($imagen_orig);

    // VALIDACION: TAMAÑO MINIMO 800x800
    if ($ancho_orig < 800 || $alto_orig < 800) {
        imagedestroy($imagen_orig); // Liberamos la memoria RAM
        
        // Movemos la foto a la carpeta de descartadas
        $ruta_descartada = $directorio_descartadas . $archivo;
        if (file_exists($ruta_descartada)) @unlink($ruta_descartada); 
        @rename($ruta_original, $ruta_descartada);

        $tiempo_ms = round((microtime(true) - $tiempo_inicio) * 1000, 2);
        
        // Imprimimos el error en rojo en la consola
        echo "<div style='display: flex; flex-direction: column; padding: 4px 0; color: #ff5252;'>";
        echo "  <div>⚠️ <strong>{$archivo}</strong> fue descartada. <span style='color:#666; font-size:12px;'>({$tiempo_ms} ms)</span></div>";
        echo "  <div style='font-size: 13px; margin-top: 4px; padding-left: 20px;'>";
        echo "    La imagen mide <strong>{$ancho_orig}x{$alto_orig}</strong>, pero el mínimo requerido es 800x800. Movida a la carpeta <em>descartadas/</em>.";
        echo "  </div>";
        echo "</div>";
        
        exit;
    }

    $ruta_webp_orig = $carpeta_original_webp . $nombre_final . '.webp';
    imagewebp($imagen_orig, $ruta_webp_orig, $calidad);
    
    $peso_webp_orig_txt = formatearPeso(filesize($ruta_webp_orig));
    
    $lienzo_previo = null;
    $pesos_nuevos = []; 

    foreach ($tamanos as $indice => $ancho_objetivo) {
        $carpeta_destino = $directorio_destino . $ancho_objetivo . '/';
        if (!is_dir($carpeta_destino)) @mkdir($carpeta_destino, 0777, true);

        $img_cuadrada = imagecreatetruecolor($ancho_objetivo, $ancho_objetivo);
        
        imagealphablending($img_cuadrada, false);
        imagesavealpha($img_cuadrada, true);
        $color_transparente = imagecolorallocatealpha($img_cuadrada, 0, 0, 0, 127);
        imagefilledrectangle($img_cuadrada, 0, 0, $ancho_objetivo, $ancho_objetivo, $color_transparente);
        imagealphablending($img_cuadrada, true);
        
        if ($indice === 0) {
            $ratio = min($ancho_objetivo / $ancho_orig, $ancho_objetivo / $alto_orig);
            if ($ratio > 1) $ratio = 1; 
            $ancho_final = floor($ancho_orig * $ratio);
            $alto_final  = floor($alto_orig * $ratio);
            $dst_x = floor(($ancho_objetivo - $ancho_final) / 2);
            $dst_y = floor(($ancho_objetivo - $alto_final) / 2);

            imagecopyresampled($img_cuadrada, $imagen_orig, $dst_x, $dst_y, 0, 0, $ancho_final, $alto_final, $ancho_orig, $alto_orig);
        } else {
            $ancho_previo = imagesx($lienzo_previo);
            imagecopyresampled($img_cuadrada, $lienzo_previo, 0, 0, 0, 0, $ancho_objetivo, $ancho_objetivo, $ancho_previo, $ancho_previo);
        }

        $ruta_recorte = $carpeta_destino . $nombre_final . '.webp';
        imagewebp($img_cuadrada, $ruta_recorte, $calidad);
        
        $pesos_nuevos[$ancho_objetivo] = formatearPeso(filesize($ruta_recorte));

        if ($lienzo_previo !== null) imagedestroy($lienzo_previo); 
        $lienzo_previo = $img_cuadrada;
    }
    imagedestroy($imagen_orig);
    if ($lienzo_previo !== null) imagedestroy($lienzo_previo);

    $ruta_procesada = $directorio_procesadas . $archivo;
    if (file_exists($ruta_procesada)) @unlink($ruta_procesada); 
    @rename($ruta_original, $ruta_procesada);

    $tiempo_ms = round((microtime(true) - $tiempo_inicio) * 1000, 2);
    
    echo "<div style='display: flex; flex-direction: column; padding: 4px 0;'>";
    echo "  <div>✅ <strong>{$archivo}</strong> <span style='color:#666; font-size:12px;'>({$tiempo_ms} ms)</span></div>";
    echo "  <div style='font-size: 13px; margin-top: 4px; padding-left: 20px;'>";
    echo "    📉 <span style='color: #ff9800;'>Crudo: <strong>{$peso_orig_txt}</strong></span> ➔ ";
    echo "    <span style='color: #2196F3;'>WebP Orig: <strong>{$peso_webp_orig_txt}</strong></span> | ";
    echo "    <span style='color: #4caf50;'>800px: <strong>{$pesos_nuevos[800]}</strong></span> | ";
    echo "    <span style='color: #4caf50;'>550px: <strong>{$pesos_nuevos[550]}</strong></span> | ";
    echo "    <span style='color: #4caf50;'>200px: <strong>{$pesos_nuevos[200]}</strong></span>";
    echo "  </div>";
    echo "</div>";

} else {
    echo "<div style='color:#ff5252;'>❌ Error al leer <strong>{$archivo}</strong></div>";
}
?>