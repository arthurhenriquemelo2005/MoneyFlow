<?php

/**
 * Carrega as variáveis definidas no arquivo .env.
 * Variáveis já definidas no ambiente do servidor têm prioridade.
 */
function carregarVariaveisAmbiente(string $caminho): void
{
    if (!is_file($caminho) || !is_readable($caminho)) {
        die('Arquivo de configuração .env não encontrado ou sem permissão de leitura.');
    }

    $linhas = file($caminho, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($linhas === false) {
        die('Não foi possível ler o arquivo de configuração.');
    }

    foreach ($linhas as $linha) {
        $linha = trim($linha);

        if ($linha === '' || str_starts_with($linha, '#')) {
            continue;
        }

        if (!str_contains($linha, '=')) {
            continue;
        }

        [$chave, $valor] = explode('=', $linha, 2);
        $chave = trim($chave);
        $valor = trim($valor);

        if ($chave === '' || getenv($chave) !== false) {
            continue;
        }

        // Remove aspas externas, caso o valor esteja entre aspas.
        if (
            strlen($valor) >= 2 &&
            (($valor[0] === '"' && substr($valor, -1) === '"') ||
             ($valor[0] === "'" && substr($valor, -1) === "'"))
        ) {
            $valor = substr($valor, 1, -1);
        }

        putenv($chave . '=' . $valor);
        $_ENV[$chave] = $valor;
    }
}

carregarVariaveisAmbiente(__DIR__ . '/.env');

$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'moneyflow';
$username = getenv('DB_USER');
$password = getenv('DB_PASSWORD');

if ($username === false || $password === false) {
    die('As variáveis DB_USER e DB_PASSWORD precisam estar configuradas no arquivo .env.');
}

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    // Não exibe detalhes da conexão para o usuário.
    error_log('MoneyFlow - Erro ao conectar ao banco de dados: ' . $e->getMessage());
    die('Não foi possível conectar ao banco de dados. Verifique as configurações.');
}

