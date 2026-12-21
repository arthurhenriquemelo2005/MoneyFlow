<?php

/**
 * Inicializa a sessão com configurações de segurança consistentes.
 */
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

/**
 * Exige uma sessão autenticada e confirma que o usuário ainda existe.
 * Retorna os dados básicos do usuário autenticado.
 */
function exigirLogin(PDO $pdo): array
{
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    $userId = filter_var($_SESSION['user_id'], FILTER_VALIDATE_INT);

    if (!$userId || $userId <= 0) {
        encerrarSessaoInvalida();
    }

    $stmt = $pdo->prepare(
        'SELECT id, name, email FROM users WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$userId]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        encerrarSessaoInvalida();
    }

    return $usuario;
}

/** Limpa e encerra uma sessão inválida. */
function encerrarSessaoInvalida(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax'
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }

    header('Location: login.php');
    exit;
}
