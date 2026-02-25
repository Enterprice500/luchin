<?php
session_start();

/* =========================
   HEADERS
   ========================= */
header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

/* =========================
   VALIDAR SESIÓN
   ========================= */
if (!isset($_SESSION['token'])) {
    http_response_code(403);
    echo json_encode([
        "error" => "Sesión no iniciada. Por favor, ingrese su token de nuevo."
    ]);
    exit;
}

$userToken = trim($_SESSION['token']);

/* =========================
   LEER INPUT
   ========================= */
$rawInput = file_get_contents("php://input");
$input = json_decode($rawInput, true);

$correo = strtolower(trim(
    $input['email'] ?? $_POST['email'] ?? ''
));

if ($correo === '') {
    http_response_code(400);
    echo json_encode([
        "error" => "Correo requerido"
    ]);
    exit;
}

/* =========================
   LEER JSON
   ========================= */
$disneyFile = __DIR__ . '/email.json';

if (!file_exists($disneyFile)) {
    http_response_code(500);
    echo json_encode([
        "error" => "Archivo de datos no encontrado"
    ]);
    exit;
}

$disneyData = json_decode(file_get_contents($disneyFile), true);
if ($disneyData === null) {
    http_response_code(500);
    echo json_encode([
        "error" => "JSON inválido"
    ]);
    exit;
}

/* =========================
   BUSCAR TOKEN + CORREO
   ========================= */
$codigos = null;

if (isset($disneyData['tokens'])) {
    foreach ($disneyData['tokens'] as $tokenObj) {

        if (!isset($tokenObj['token'])) continue;

        if (!hash_equals(trim($tokenObj['token']), $userToken)) continue;

        foreach ($tokenObj['emails'] as $emailObj) {
            if (strtolower(trim($emailObj['email'])) === $correo) {
                $codigos = $emailObj['codigos'] ?? [];
                break 2;
            }
        }
    }
}

/* =========================
   RESPUESTA
   ========================= */
if ($codigos === null) {
    http_response_code(403);
    echo json_encode([
        "error" => "Correo no autorizado para este token"
    ]);
    exit;
}

/* 👉 CASO CLAVE: no hay códigos */
if (empty($codigos)) {
    echo json_encode([
        "mensaje" => "Este correo no tiene códigos disponibles"
    ]);
    exit;
}

/* 👉 DEVOLVER CÓDIGOS */
echo json_encode($codigos);
