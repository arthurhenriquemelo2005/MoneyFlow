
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
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg: #101713;
            --text: #edf7f0;
            --muted: #91a69a;
            --accent: #35e08b;
            --accent-light: #75f3ae;
            --error: #ff9292;
            --line: rgba(167, 197, 178, .14);
            --soft: rgba(255, 255, 255, .018);
            --field: rgba(255, 255, 255, .025);
        }

        * {
            box-sizing: border-box;
            margin: 0;
        }

        body {
            min-height: 100vh;
            font-family: 'Manrope', sans-serif;
            font-size: 15px;
            line-height: 1.5;
            color: var(--text);
            background:
                radial-gradient(circle at 80% 15%, rgba(53, 224, 139, .07), transparent 30%),
                var(--bg);
            -webkit-font-smoothing: antialiased;
        }

        .page {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        /* LOGO */

        .logo {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 700;
            letter-spacing: -.4px;
            color: #f0fff5;
        }

        .logo::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--accent);
            box-shadow: 0 0 12px rgba(53, 224, 139, .65);
        }

        /* PAINEL INFORMATIVO */

        .info {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 56px 64px;
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(ellipse at 15% 85%, rgba(53, 224, 139, .07), transparent 42%),
                var(--soft);
            border-right: 1px solid rgba(53, 224, 139, .13);
            animation: fadeIn .8s ease both;
        }

        .info > * {
            position: relative;
            z-index: 1;
        }

        .info h2 {
            max-width: 14ch;
            font-size: 40px;
            font-weight: 600;
            letter-spacing: -.04em;
            line-height: 1.12;
            color: #f0fff5;
            animation: slideUp .7s ease .1s both;
        }

        .info .sub {
            margin-top: 16px;
            max-width: 38ch;
            color: var(--muted);
            animation: slideUp .7s ease .2s both;
        }

        .points {
            list-style: none;
            padding: 0;
            max-width: 380px;
        }

        .points li {
            padding: 16px 0;
            border-top: 1px solid var(--line);
            color: var(--muted);
            font-size: 14px;
            opacity: 0;
            animation: pointEntrance .6s ease forwards;
            transition: transform .25s ease, border-color .25s ease;
        }

        .points li:nth-child(1) { animation-delay: .3s; }
        .points li:nth-child(2) { animation-delay: .45s; }
        .points li:nth-child(3) { animation-delay: .6s; }

        .points li strong {
            display: block;
            margin-bottom: 2px;
            color: #e6f5eb;
            font-size: 15px;
            font-weight: 600;
            transition: color .25s ease;
        }

        .points li:hover {
            transform: translateX(5px);
            border-color: var(--accent);
        }

        .points li:hover strong {
            color: var(--accent);
        }

        .info::before {
            content: "";
            position: absolute;
            width: 300px;
            height: 300px;
            top: 25%;
            left: -180px;
            border-radius: 50%;
            background: rgba(53, 224, 139, .09);
            filter: blur(100px);
            pointer-events: none;
            animation: glow 9s ease-in-out infinite alternate;
        }

        /* ÁREA DE LOGIN */

        .login {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px 24px;
        }

        .login main {
            width: 100%;
            max-width: 360px;
        }

        .mobile-logo {
            display: none;
            margin-bottom: 56px;
        }

        h1 {
            font-size: 30px;
            font-weight: 600;
            letter-spacing: -.035em;
            line-height: 1.15;
            color: #f0fff5;
        }

        .lead {
            margin: 8px 0 40px;
            color: var(--muted);
            font-size: 14px;
        }

        /* FORMULÁRIO COMPACTO */

        form {
            display: grid;
            gap: 32px;
        }

        .field label {
            display: block;
            margin-bottom: 2px;
            color: #a5c4b0;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .02em;
            transition: color .2s ease;
        }

        .field:focus-within label {
            color: var(--accent);
        }

        .control {
            position: relative;
        }

        input {
            width: 100%;
            height: 44px;
            padding: 0;
            font-family: inherit;
            font-size: 15px;
            color: var(--text);
            background: transparent;
            border: 0;
            border-bottom: 1px solid rgba(167, 197, 178, .25);
            border-radius: 0;
            outline: none;
            transition: border-color .2s ease, box-shadow .2s ease;
        }

        input::placeholder {
            color: #71877a;
            opacity: .7;
        }

        input:hover {
            border-bottom-color: rgba(53, 224, 139, .5);
        }

        input:focus {
            border-bottom-color: var(--accent);
            box-shadow: 0 1px 0 var(--accent);
        }

        input.has-toggle {
            padding-right: 75px;
        }

        .toggle {
            position: absolute;
            top: 50%;
            right: 0;
            transform: translateY(-50%);
            padding: 5px 0 5px 10px;
            font: inherit;
            font-size: 12px;
            font-weight: 600;
            color: var(--muted);
            background: none;
            border: 0;
            cursor: pointer;
            transition: color .2s ease;
        }

        .toggle:hover {
            color: var(--accent);
        }

        /* ERRO */

        .error {
            margin-bottom: 24px;
            color: var(--error);
            font-size: 13px;
        }

        /* BOTÃO */

        button.submit {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            width: 100%;
            height: 46px;
            margin-top: 4px;
            border: 0;
            border-radius: 7px;
            font: inherit;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: .01em;
            color: #07150d;
            background: linear-gradient(110deg, #35e08b, #75f3ae);
            cursor: pointer;
            box-shadow: 0 4px 18px rgba(53, 224, 139, .12);
            transition: transform .2s ease, filter .2s ease, box-shadow .2s ease;
        }

        button.submit:hover {
            filter: brightness(1.08);
            transform: translateY(-2px);
            box-shadow: 0 7px 22px rgba(53, 224, 139, .2);
        }

        button.submit:active {
            transform: translateY(0);
        }

        button.submit:disabled {
            opacity: .7;
            cursor: progress;
        }

        /* CADASTRO */

        .signup {
            margin-top: 32px;
            text-align: center;
            font-size: 12px;
            color: var(--muted);
        }

        .signup a {
            color: var(--accent);
            font-weight: 700;
            text-decoration: none;
            transition: color .2s ease;
        }

        .signup a:hover {
            color: var(--accent-light);
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        :focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 4px;
        }

        input:focus-visible {
            outline: none;
        }

        /* ANIMAÇÕES */

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(14px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pointEntrance {
            from {
                opacity: 0;
                translate: 0 12px;
            }
            to {
                opacity: 1;
                translate: 0 0;
            }
        }

        @keyframes glow {
            from { transform: translate(0, 0); }
            to { transform: translate(90px, 35px); }
        }

        /* RESPONSIVIDADE */

        @media (max-width: 900px) {
            .page {
                grid-template-columns: 1fr;
            }

            .info {
                display: none;
            }

            .mobile-logo {
                display: flex;
            }

            .login {
                align-items: flex-start;
                padding-top: 56px;
            }
        }

        @media (max-width: 480px) {
            .login {
                padding-right: 26px;
                padding-left: 26px;
            }

            .login main {
                max-width: 100%;
            }

            h1 {
                font-size: 27px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation: none !important;
                transition: none !important;
            }

            .points li {
                opacity: 1;
                translate: none;
            }
        }
    </style>
</head>

<body>

<div class="page">

    <aside class="info">

        <div class="logo">MoneyFlow</div>

        <div>
            <h2>Mais controle. Mais possibilidades.</h2>

            <p class="sub">
                Tenha uma visão clara do seu dinheiro.
                Organize suas finanças, acompanhe seus resultados
                e tome decisões com mais confiança.
            </p>
        </div>

        <ul class="points">
            <li>
                <strong>Organize seu dinheiro</strong>
                Receitas e despesas reunidas em um só lugar.
            </li>

            <li>
                <strong>Entenda seus gastos</strong>
                Acompanhe seus resultados e veja para onde seu dinheiro vai.
            </li>

            <li>
                <strong>Planeje com mais clareza</strong>
                Tenha informações para tomar decisões financeiras melhores.
            </li>
        </ul>

    </aside>

    <div class="login">

        <main>

            <div class="logo mobile-logo">MoneyFlow</div>

            <h1>Bem-vindo de volta</h1>

            <p class="lead">Entre para acessar sua conta.</p>

            <?php if ($erro): ?>
                <p class="error" role="alert">
                    <?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form method="POST" id="login-form">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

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
                        >

                        <button
                            type="button"
                            class="toggle"
                            id="toggle"
                            aria-controls="senha"
                        >
                            Mostrar
                        </button>
                    </div>
                </div>

                <button type="submit" class="submit" id="submit">
                    <span id="submit-text">Entrar</span>
                </button>

            </form>

            <p class="signup">
                Não tem conta?
                <a href="register.php">Criar conta</a>
            </p>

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
        submit.disabled = true;
    });
})();
</script>

</body>
</html>
