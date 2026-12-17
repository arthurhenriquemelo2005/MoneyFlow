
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

        $erro = 'E-mail ou senha incorretos.';
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar | MoneyFlow</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: #0b1120;
        }
    </style>
</head>

<body class="min-h-screen flex items-center justify-center px-5 py-10">

<main class="w-full max-w-md">

    <div class="text-center mb-9">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-green-500/10 border border-green-500/20 mb-5">
            <i data-lucide="wallet" class="w-7 h-7 text-green-400"></i>
        </div>

        <h1 class="text-3xl font-extrabold text-white">
            Money<span class="text-green-400">Flow</span>
        </h1>

        <p class="text-slate-400 mt-2 text-sm">
            Seu controle financeiro em um só lugar.
        </p>
    </div>

    <div class="bg-[#151f32] border border-slate-700/50 rounded-2xl p-7 sm:p-8 shadow-2xl">

        <div class="mb-7">
            <h2 class="text-2xl font-bold text-white">Bem-vindo de volta!</h2>
            <p class="text-slate-400 text-sm mt-2">
                Entre com seus dados para acessar sua conta.
            </p>
        </div>

        <?php if ($erro): ?>
            <div class="bg-red-500/10 border border-red-500/20 text-red-400 text-sm rounded-xl p-3 mb-5">
                <?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-5">

            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">
                    E-mail
                </label>

                <div class="relative">
                    <i data-lucide="mail" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-500"></i>

                    <input
                        type="email"
                        name="email"
                        required
                        autocomplete="email"
                        value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="seu@email.com"
                        class="w-full bg-[#0b1120] border border-slate-700 rounded-xl py-3.5 pl-12 pr-4 text-white placeholder-slate-500 outline-none focus:border-green-500 focus:ring-2 focus:ring-green-500/10 transition"
                    >
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">
                    Senha
                </label>

                <div class="relative">
                    <i data-lucide="lock" class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-slate-500"></i>

                    <input
                        type="password"
                        name="senha"
                        required
                        autocomplete="current-password"
                        placeholder="Digite sua senha"
                        class="w-full bg-[#0b1120] border border-slate-700 rounded-xl py-3.5 pl-12 pr-4 text-white placeholder-slate-500 outline-none focus:border-green-500 focus:ring-2 focus:ring-green-500/10 transition"
                    >
                </div>
            </div>

            <button
                type="submit"
                class="w-full bg-green-500 hover:bg-green-400 text-[#0b1120] font-bold py-3.5 rounded-xl transition flex items-center justify-center gap-2"
            >
                Entrar na minha conta
                <i data-lucide="arrow-right" class="w-5 h-5"></i>
            </button>

        </form>

        <div class="border-t border-slate-700/60 mt-7 pt-6 text-center">
            <p class="text-slate-400 text-sm">
                Ainda não tem uma conta?
                <a href="register.php" class="text-green-400 font-semibold hover:text-green-300">
                    Criar conta
                </a>
            </p>
        </div>

    </div>

    <p class="text-center text-slate-600 text-xs mt-7">
        © <?= date('Y') ?> MoneyFlow. Todos os direitos reservados.
    </p>

</main>

<script>
    lucide.createIcons();
</script>

</body>
</html>
