<?php
// CORS: Revisa de qué página viene el pedido y, solo si está en nuestra "lista blanca" (urls confiables),
//  le agrega las cabeceras de CORS para habilitar los métodos, encabezados y cookies 
// de sesión de  Angular; si el navegador solo manda una consulta previa OPTIONS
// , responde 204 y corta ahí para no ejecutar el resto de la API

//Define la función aplicarCors, exige un array con los orígenes permitidos
//  y aclara que no devuelve ningún valor (void)
function aplicarCors(array $origenesPermitidos): void
{
    //Lee el origen desde donde el navegador dice que se hizo la petición; si no viene
    //  (por ejemplo en una llamada directa sin ese encabezado), usa cadena vacía ""
    $origen = $_SERVER["HTTP_ORIGIN"] ?? "";

    //Comprueba que $origen no esté vacío y exista exactamente en $origenesPermitidos
    if ($origen !== "" && in_array($origen, $origenesPermitidos, true)) {
        //Le dice al navegador que ese origen exacto tiene permiso para leer la respuesta
        header("Access-Control-Allow-Origin: " . $origen);
        //Indica a cachés o proxies que la respuesta depende del Origin
        header("Vary: Origin");
        //Permite que el navegador envíe y reciba credenciales (como cookies de sesión)
        header("Access-Control-Allow-Credentials: true");
        //Declara qué métodos HTTP puede usar el frontend contra la API
        header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
        //Declara qué encabezados personalizados puede mandar el frontend (por ejemplo JSON o tokens)
        header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
    }

    // Responder rápido al preflight de Angular

    //Detecta si la petición es un preflight OPTIONS
    if (($_SERVER["REQUEST_METHOD"] ?? "") === "OPTIONS") {
        http_response_code(204);

        //Corta la ejecución acá para que el OPTIONS 
        // no llegue al controlador ni ejecute lógica de negocio
        exit;
    }
}