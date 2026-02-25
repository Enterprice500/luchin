<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

/* ==========================
   VALIDAR MÉTODO
========================== */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(["error" => "Método no permitido"]));
}

/* ==========================
   LEER INPUT
========================== */
$input = json_decode(file_get_contents("php://input"), true);

$correo  = strtolower(trim($input["variables"]["desde"] ?? ''));
$content = $input["variables"]["content"] ?? "";

if (!$correo || !$content) {
    echo json_encode(["status" => "ok", "mensaje" => "Correo o contenido vacío"]);
    exit;
}

/* ==========================
   EXTRAER CÓDIGO (6 DÍGITOS)
========================== */
$content = str_replace("\r", "", $content);
$codigo = null;

// Prioridad: línea que tenga SOLO 6 dígitos
if (preg_match('/^\s*(\d{6})\s*$/m', $content, $m)) {
    $codigo = $m[1];
}
// Fallback: cualquier número de 6 dígitos
elseif (preg_match('/\b(\d{6})\b/', $content, $m)) {
    $codigo = $m[1];
}

if (!$codigo) {
    echo json_encode(["status" => "ok", "mensaje" => "Código no encontrado"]);
    exit;
}

/* ==========================
   LEER email.json
========================== */
$file = __DIR__ . '/email.json';
$data = file_exists($file) ? json_decode(file_get_contents($file), true) : [];

if (!isset($data['tokens']) || !is_array($data['tokens'])) {
    echo json_encode(["error" => "Formato email.json inválido"]);
    exit;
}

/* ==========================
   BUSCAR CORREO Y GUARDAR CÓDIGO
========================== */
$guardado = false;

foreach ($data['tokens'] as &$tokenObj) {
    if (!isset($tokenObj['emails']) || !is_array($tokenObj['emails'])) continue;

    foreach ($tokenObj['emails'] as &$emailObj) {
        // Normalizar a objeto
        if (is_string($emailObj)) {
            $emailObj = [
                "email"   => $emailObj,
                "codigos" => []
            ];
        }

        if (!isset($emailObj['email'])) continue;

        // Comparar correo recibido con correo en texto plano
        if (strtolower($emailObj['email']) === $correo) {
            if (!isset($emailObj['codigos']) || !is_array($emailObj['codigos'])) {
                $emailObj['codigos'] = [];
            }

            if (!in_array($codigo, $emailObj['codigos'], true)) {
                $emailObj['codigos'][] = $codigo;
            }

            $guardado = true;
            break 2; // salir de ambos foreach al encontrar
        }
    }
    unset($emailObj);
}
unset($tokenObj);

/* ==========================
   GUARDAR email.json
========================== */
if ($guardado) {
    file_put_contents(
        $file,
        json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );
}

/* ==========================
   RESPUESTA
========================== */
echo json_encode([
    "status"   => $guardado ? "success" : "ok",
    "correo"   => $correo,
    "codigo"   => $codigo,
    "guardado" => $guardado,
    "mensaje"  => $guardado ? "Código guardado correctamente" : "Correo no encontrado en ningún token"
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

