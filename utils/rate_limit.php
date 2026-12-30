<?php

//RATELIMITING:Controla cuántas veces puede llamar una misma IP a una ruta o acción en
//  un período de tiempo, guardando las marcas de tiempo recientes en un archivo temporal para frenar abusos, scripts o ataques de fuerza bruta: si se pasa del límite permitido, corta la petición 
// con un error 429 antes de ejecutar el resto de la API, y si todo está bien anota la nueva visita

//el tope de peticiones es 20 y  en 60 segundos
function rateLimit(string $clave, int $maxIntentos = 20, int $ventanaSegundos = 60): void
{
    //Arma la ruta de una carpeta temporal del sistema para guardar los contadores
    $dir = sys_get_temp_dir() . "/api_rate_limit";
    //Crea la carpeta si no existe
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
//Toma la IP del cliente que hace la petición (o "unknown" si no viene)
    $ip = $_SERVER["REMOTE_ADDR"] ?? "unknown";
    //Arma la ruta completa del archivo .json donde se van a guardar las marcas de tiempo del cliente 
    $archivo = $dir . "/" . hash("sha256", $clave . "|" . $ip) . ".json";
//Abre el archivo para lectura y escritura, si no existe, lo crea sin borrar contenido previo
    $fp = @fopen($archivo, "c+");

    //si no puede abrir el archivo, deja pasar la petición en vez de tirar un 500 general
    if ($fp === false) {
        return; // Si el filesystem falla, no tumbar toda la app en silencio; mejor loguear.
    }
//Bloqueo exclusivo para que dos peticiones simultáneas no pisen el mismo contador
    flock($fp, LOCK_EX);
    //Lee todo el contenido actual del archivo
    $raw = stream_get_contents($fp);
    //Convierte el JSON a array PHP; si está vacío o corrupto, usa []
    $data = json_decode($raw ?: "[]", true);
    if (!is_array($data)) {
        $data = [];
    }
//Obtiene el timestamp Unix actual (en segundos)
    $ahora = time();
    // Dejar solo marcas de tiempo dentro de la ventana activa.
    $data = array_values(array_filter(
        $data,
        static fn($ts) => is_int($ts) && ($ahora - $ts) < $ventanaSegundos
    ));
//Comprueba si ya se alcanzó o superó el límite permitido en la ventana
    if (count($data) >= $maxIntentos) {
        //Libera el bloqueo y cierra el archivo antes de responder y salir (evita locks colgados)
        flock($fp, LOCK_UN);
        fclose($fp);

        Response::json([
            "error" => "Demasiadas peticiones. Intentá de nuevo en unos momentos."
        ], 429);
        exit;
    }
//Registra la petición actual como válida
    $data[] = $ahora;
    //Vacía el archivo y vuelve el cursor al inicio para sobrescribirlo limpio
    ftruncate($fp, 0);
    rewind($fp);
     //Escribe el nuevo array de timestamps y fuerza el volcado al disco
    fwrite($fp, json_encode($data));
    fflush($fp);
//Libera el bloqueo exclusivo y cierra el archivo al terminar el camino
    flock($fp, LOCK_UN);
    fclose($fp);
}