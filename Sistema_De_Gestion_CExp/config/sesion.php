<?php
date_default_timezone_set('America/Mexico_City');

function iniciarSesionSegura()
{
    if (session_status() === PHP_SESSION_NONE) {
        if (!headers_sent() && PHP_SAPI !== 'cli') {
            $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'httponly' => true,
                'secure'   => $esHttps,
                'samesite' => 'Lax',
            ]);
        }
        session_start();
    }
}

function csrfToken()
{
    iniciarSesionSegura();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verificarCsrf()
{
    iniciarSesionSegura();
    $enviado = $_POST['csrf'] ?? '';
    if (!is_string($enviado) || !hash_equals($_SESSION['csrf'] ?? '', $enviado)) {
        http_response_code(403);
        exit('Solicitud no válida. Recarga la página e inténtalo de nuevo.');
    }
}

function assetUrl($rutaRelativa)
{
    $rutaAbs = realpath(__DIR__ . '/../views/' . $rutaRelativa);
    $ver = ($rutaAbs && is_file($rutaAbs)) ? @filemtime($rutaAbs) : 1;
    return $rutaRelativa . '?v=' . ($ver ?: 1);
}
