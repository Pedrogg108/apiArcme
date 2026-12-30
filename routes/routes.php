
<?php

require_once __DIR__ . "/../controllers/ProyectosController.php";
require_once __DIR__ . "/../utils/response.php";
require_once __DIR__ . "/../utils/rate_limit.php";
require_once __DIR__ . "/../utils/cors.php";

aplicarCors([
    "http://localhost:4200",
    // "https://tu-dominio-en-produccion.com",
]);

// Obtener el método HTTP.
$metodo = $_SERVER["REQUEST_METHOD"];

// Obtener la ruta sin los parámetros de consulta.
$uri = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);

// Separar la URL en segmentos.
$partes = explode("/", trim($uri, "/"));

// Buscar dónde comienza el recurso.
$indice = null;

foreach ($partes as $i => $parte) {
    if ($parte === "proyectos" || $parte === "catalogo") {
        $indice = $i;
        break;
    }
}

// Comprobar que la ruta sea válida.
if ($indice === null) {
    Response::json([
        "error" => "Ruta no válida"
    ], 404);
    exit;
}

// Obtener los segmentos del recurso.
$ruta = array_slice($partes, $indice);
// 1. Límite general para todo este archivo (antes de crear el controlador)
rateLimit("proyectos_router", 60, 60);

$controller = new ProyectosController();

// GET /catalogo
if ($ruta === ["catalogo"] && $metodo === "GET") {
    //para frenar scraping sin frenar tanto al resto
    rateLimit("catalogo_publico", 30, 60);
    $controller->listarCatalogo();
    exit;
}

// Rutas de proyectos.
if ($ruta[0] === "proyectos") {

    // GET /proyectos
    if (count($ruta) === 1 && $metodo === "GET") {
        $controller->listar();
        exit;
    }

    // POST /proyectos
    if (count($ruta) === 1 && $metodo === "POST") {

        $datos = json_decode(
            file_get_contents("php://input"),
            true
        );

        if (!is_array($datos)) {
            Response::json([
                "error" => "El cuerpo debe contener un JSON válido"
            ], 400);
            exit;
        }

        $controller->crear($datos);
        exit;
    }

    // POST /proyectos/memoria
if (
    count($ruta) === 2 &&
    $ruta[1] === "memoria" &&
    $metodo === "POST"
) {
    rateLimit("upload_memoria", 15, 60);
    $controller->subirMemoria();
    exit;
}

    // POST /proyectos/portada
if (
    count($ruta) === 2 &&
    $ruta[1] === "portada" &&
    $metodo === "POST"
) {
    rateLimit("upload_portada", 15, 60);
    $controller->subirPortada();
    exit;
}

// GET /proyectos/cliente/{id_cliente}
if (
    count($ruta) === 3 &&
    $ruta[1] === "cliente" &&
    ctype_digit($ruta[2]) &&
    $metodo === "GET"
) {
    $id_cliente = (int) $ruta[2];

    $controller->listarPorCliente($id_cliente);
    exit;
}


    // Comprobar el ID para las rutas siguientes.
    if (
        !isset($ruta[1]) ||
        !ctype_digit($ruta[1])
    ) {
        Response::json([
            "error" => "ID de proyecto no válido"
        ], 400);
        exit;
    }

    $id = (int) $ruta[1];

    // GET /proyectos/{id}
    if (count($ruta) === 2 && $metodo === "GET") {
        $controller->verUno($id);
        exit;
    }

    // PUT /proyectos/{id}
    if (count($ruta) === 2 && $metodo === "PUT") {

        $datos = json_decode(
            file_get_contents("php://input"),
            true
        );

        if (!is_array($datos)) {
            Response::json([
                "error" => "El cuerpo debe contener un JSON válido"
            ], 400);
            exit;
        }

        $controller->editar($id, $datos);
        exit;
    }

    // DELETE /proyectos/{id}
    if (count($ruta) === 2 && $metodo === "DELETE") {
        $controller->eliminar($id);
        exit;
    }
    // POST /proyectos/{id}/fotosExtra
    if (
        count($ruta) === 3 &&
        $ruta[2] === "fotosExtra" &&
        $metodo === "POST"
    ) {
        rateLimit("upload_fotos_extra", 15, 60);
        $controller->subirFotosExtra($id);
        exit;
    }

    // PATCH /proyectos/{id}/catalogo
    if (
        count($ruta) === 3 &&
        $ruta[2] === "catalogo" &&
        $metodo === "PATCH"
    ) {
        $controller->cambiarVisibilidad($id);
        exit;
    }

    
}
// Ruta o método no reconocido.
Response::json([
    "error" => "Ruta o método HTTP no válido"
], 404);