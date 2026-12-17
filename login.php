<?php
require_once 'auth.php';
require_once 'database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($email === '' || $senha === '') {
        $erro = 'Preencha todos os campos.';
    } else {
        $sql = "SELECT id, name, email, password FROM users WHERE email = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email]);

        $usuario = $stmt->fetch();

        if ($usuario && password_verify($senha, $usuario['password'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = $usuario['id'];
            $_SESSION['user_name'] = $usuario['name'];
            $_SESSION['user_email'] = $usuario['email'];

            header('Location: index.php');
            exit;
        }

        $erro = 'E-mail ou senha incorretos. Confira os dados e tente de novo.';
    }
}

$emailValue = htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar | MoneyFlow</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg: #121816;
            --text: #e8eeea;
            --muted: #94a39b;
            --accent: #5fd49a;
            --error: #ff9b9b;
            --line: rgba(232, 238, 234, .16);
            --soft: rgba(232, 238, 234, .035);
            --field: rgba(232, 238, 234, .05);
            --radius: 10px;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; }

        body {
            min-height: 100vh;
            min-height: 100dvh;
            font-family: 'Manrope', system-ui, sans-serif;
            font-size: 15px;
            line-height: 1.5;
            color: var(--text);
            background: var(--bg);
            -webkit-font-smoothing: antialiased;
        }

        .page {
            min-height: 100vh;
            min-height: 100dvh;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
        }

        .logo::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--accent);
        }

        /* ---------- Metade de informação ---------- */
        .info {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 56px 64px;
            background: var(--soft);
            border-right: 1px solid var(--line);
        }

        .info h2 {
            max-width: 14ch;
            font-size: 40px;
            font-weight: 600;
            letter-spacing: -.03em;
            line-height: 1.12;
        }

        .info .sub {
            margin-top: 16px;
            max-width: 38ch;
            color: var(--muted);
        }

        .points { list-style: none; padding: 0; max-width: 380px; }

        .points li {
            padding: 16px 0;
            border-top: 1px solid var(--line);
            color: var(--muted);
            font-size: 14px;
        }

        .points li strong {
            display: block;
            color: var(--text);
            font-weight: 500;
            font-size: 15px;
        }

        /* ---------- Metade do login ---------- */
        .login {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 24px;
        }

        .login main { width: 100%; max-width: 360px; }

        .mobile-logo { display: none; margin-bottom: 56px; }

        h1 {
            font-size: 30px;
            font-weight: 600;
            letter-spacing: -.025em;
            line-height: 1.15;
        }

        .lead {
            margin: 8px 0 40px;
            color: var(--muted);
        }

        form { display: grid; gap: 32px; }

        .field label {
            display: block;
            margin-bottom: 2px;
            font-size: 13px;
            font-weight: 500;
            color: var(--muted);
        }

        .control { position: relative; }

        input {
            width: 100%;
            height: 44px;
            padding: 0;
            font: inherit;
            font-size: 16px;
            color: var(--text);
            background: transparent;
            border: 0;
            border-bottom: 1px solid var(--line);
            border-radius: 0;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }

        input::placeholder { color: var(--muted); opacity: .5; }
        input:hover { border-bottom-color: rgba(232, 238, 234, .35); }

        input:focus {
            border-bottom-color: var(--accent);
            box-shadow: 0 1px 0 0 var(--accent);
        }

        input:-webkit-autofill {
            -webkit-text-fill-color: var(--text);
            box-shadow: 0 0 0 100px var(--bg) inset;
            caret-color: var(--text);
        }

        input.has-toggle { padding-right: 64px; }

        .toggle {
            position: absolute;
            top: 50%;
            right: 0;
            transform: translateY(-50%);
            height: 36px;
            padding: 0 0 0 12px;
            font: inherit;
            font-size: 13px;
            font-weight: 500;
            color: var(--muted);
            background: none;
            border: 0;
            border-radius: 6px;
            cursor: pointer;
            transition: color .15s;
        }

        .toggle:hover { color: var(--text); }

        .error {
            margin-bottom: 24px;
            font-size: 13px;
            font-weight: 500;
            color: var(--error);
        }

        button.submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            height: 52px;
            width: 100%;
            margin-top: 16px;
            font: inherit;
            font-weight: 600;
            color: var(--bg);
            background: var(--accent);
            border: 0;
            border-radius: 999px;
            cursor: pointer;
            box-shadow: 0 8px 24px -10px rgba(95, 212, 154, .6);
            transition: transform .2s, box-shadow .2s, filter .2s;
        }

        button.submit:hover {
            transform: translateY(-1px);
            filter: brightness(1.05);
            box-shadow: 0 12px 28px -10px rgba(95, 212, 154, .7);
        }

        button.submit:active { transform: translateY(0) scale(.99); }

        button.submit .arrow { transition: transform .2s; }
        button.submit:hover .arrow { transform: translateX(3px); }

        .spinner {
            display: none;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(18, 24, 22, .25);
            border-top-color: var(--bg);
            border-radius: 50%;
            animation: spin .7s linear infinite;
        }

        button.submit.loading .arrow { display: none; }
        button.submit.loading .spinner { display: block; }

        button.submit:disabled {
            cursor: progress;
            opacity: .85;
            transform: none;
            box-shadow: none;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        .signup {
            margin-top: 32px;
            text-align: center;
            font-size: 13px;
            color: var(--muted);
        }

        .signup a {
            color: var(--text);
            font-weight: 500;
            text-underline-offset: 3px;
            transition: color .15s;
        }

        .signup a:hover { color: var(--accent); }

        :focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; }
        input:focus-visible { outline: none; }

        @media (max-width: 900px) {
            .page { grid-template-columns: 1fr; }
            .info { display: none; }
            .mobile-logo { display: flex; }
            .login { align-items: flex-start; padding-top: 56px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; }
        }
    </style>
</head>

<body>
<div class="page">

    <!-- Metade de informação -->
    <aside class="info">
        <div class="logo">MoneyFlow</div>

        <div>
            <h2>Seu dinheiro, sem complicação.</h2>
            <p class="sub">Registre o que entra e o que sai e acompanhe o saldo do mês em um só lugar.</p>
        </div>

        <ul class="points">
            <li><strong>Registre em segundos</strong>Entradas e saídas, com categoria e data.</li>
            <li><strong>Veja o saldo do mês</strong>Quanto entrou, quanto saiu e quanto sobrou.</li>
            <li><strong>Entenda seus gastos</strong>Descubra para onde seu dinheiro está indo.</li>
        </ul>
    </aside>

    <!-- Metade do login -->
    <div class="login">
        <main>
            <div class="logo mobile-logo">MoneyFlow</div>

            <h1>Bem-vindo de volta</h1>
            <p class="lead">Entre para acessar sua conta.</p>

            <?php if ($erro): ?>
                <p class="error" role="alert"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form method="POST" id="login-form">

                <div class="field">
                    <label for="email">E-mail</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        required
                        autocomplete="email"
                        inputmode="email"
                        value="<?= $emailValue ?>"
                        placeholder="seu@email.com"
                        <?= $emailValue === '' ? 'autofocus' : '' ?>
                    >
                </div>

                <div class="field">
                    <label for="senha">Senha</label>
                    <div class="control">
                        <input
                            class="has-toggle"
                            type="password"
                            id="senha"
                            name="senha"
                            required
                            autocomplete="current-password"
                            placeholder="Sua senha"
                            <?= $emailValue !== '' ? 'autofocus' : '' ?>
                        >
                        <button type="button" class="toggle" id="toggle" aria-controls="senha">Mostrar</button>
                    </div>
                </div>

                <button type="submit" class="submit" id="submit">
                    <span id="submit-text">Entrar</span>
                    <svg class="arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    <span class="spinner" aria-hidden="true"></span>
                </button>

            </form>

            <p class="signup">Não tem conta? <a href="register.php">Criar conta</a></p>
        </main>
    </div>

</div>

<script>
    (function () {
        var senha = document.getElementById('senha');
        var toggle = document.getElementById('toggle');
        var form = document.getElementById('login-form');
        var submit = document.getElementById('submit');

        toggle.addEventListener('click', function () {
            var mostrar = senha.type === 'password';
            senha.type = mostrar ? 'text' : 'password';
            toggle.textContent = mostrar ? 'Ocultar' : 'Mostrar';
            senha.focus();
        });

        form.addEventListener('submit', function () {
            document.getElementById('submit-text').textContent = 'Entrando...';
            submit.classList.add('loading');
            setTimeout(function () { submit.disabled = true; }, 0);
        });
    })();
</script>

</body>
</html>