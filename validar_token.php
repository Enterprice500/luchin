<?php
session_start();

// =======================
// CONFIGURACIÓN DEL TOKEN MAESTRO
// =======================
$TOKEN_MAESTRO = "SuperSecretMasterToken123!"; // 🔑 Cambia esto a algo muy seguro

// 1. VALIDAR TOKEN RECIBIDO
$token = trim($_POST['token'] ?? '');
if ($token === '') {
    exit("Token requerido");
}

// 2. LEER email.json (Base de datos maestra)
$emailFile = __DIR__ . '/email.json';
if (!file_exists($emailFile)) {
    exit("Archivo email.json no encontrado");
}

$emailData = json_decode(file_get_contents($emailFile), true);

// =======================
// 3. VERIFICAR SI ES TOKEN MAESTRO
// =======================
$emailsToken = [];
$tokenValido = false;

if ($token === $TOKEN_MAESTRO) {
    // Acceso maestro: traer todos los emails de todos los tokens
    if (isset($emailData['tokens']) && is_array($emailData['tokens'])) {
        foreach ($emailData['tokens'] as $item) {
            if (isset($item['emails']) && is_array($item['emails'])) {
                $emailsToken = array_merge($emailsToken, $item['emails']);
            }
        }
    }
    $tokenValido = true;
} else {
    // Acceso normal: buscar token específico
    if (isset($emailData['tokens']) && is_array($emailData['tokens'])) {
        foreach ($emailData['tokens'] as $item) {
            if (isset($item['token']) && $item['token'] === $token) {
                $tokenValido = true;
                $emailsToken = $item['emails'] ?? [];
                break;
            }
        }
    }
}

if (!$tokenValido) {
    http_response_code(403);
    exit("Token inválido");
}

// 4. GUARDAR TOKEN EN LA SESIÓN
$_SESSION['token'] = $token;

// 5. ACTUALIZAR disney.json (solo si no es maestro)
if ($token !== $TOKEN_MAESTRO) {
    $disneyFile = __DIR__ . '/email.json';
    $disneyData = file_exists($disneyFile) ? json_decode(file_get_contents($disneyFile), true) : ["tokens" => []];

    $found = false;
    foreach ($disneyData['tokens'] as &$item) {
        if (isset($item['token']) && $item['token'] === $token) {
            $item['emails'] = $emailsToken;
            $found = true;
            break;
        }
    }
    unset($item);

    if (!$found) {
        $disneyData['tokens'][] = ["token" => $token, "emails" => $emailsToken];
    }

    file_put_contents($disneyFile, json_encode($disneyData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// 6. REDIRECCIÓN
header("Location: codigos.html");
exit;

