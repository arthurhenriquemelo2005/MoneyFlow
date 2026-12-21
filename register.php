
<?php
require_once 'auth.php';
require_once 'database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $confirmacao = $_POST['confirmacao'] ?? '';

    if ($nome === '' || $email === '' || $senha === '' || $confirmacao === '') {
        $erro = 'Preencha todos os campos.';
    } elseif (strlen($nome) > 100) {
        $erro = 'O nome deve ter no máximo 100 caracteres.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um e-mail válido.';
    } elseif (strlen($email) > 150) {
        $erro = 'O e-mail deve ter no máximo 150 caracteres.';
    } elseif (strlen($senha) < 6) {
        $erro = 'A senha precisa ter pelo menos 6 caracteres.';
    } elseif ($senha !== $confirmacao) {
        $erro = 'As senhas não são iguais.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $erro = 'Este e-mail já está cadastrado.';
        } else {
            $hash = password_hash($senha, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password) VALUES (?, ?, ?)"
            );

            $stmt->execute([$nome, $email, $hash]);

            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $pdo->lastInsertId();
            $_SESSION['user_name'] = $nome;
            $_SESSION['user_email'] = $email;

            header('Location: index.php');
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar conta | MoneyFlow</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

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

    <div class="text-center mb-8">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-green-500/10 border border-green-500/20 mb-5">
            <i data-lucide="wallet" class="w-7 h-7 text-green-400"></i>
        </div>

        <h1 class="text-3xl font-extrabold text-white">
            Money<span class="text-green-400">Flow</span>
        </h1>

        <p class="text-slate-400 mt-2 text-sm">
            Comece a organizar suas finanças.
        </p>
    </div>

    <div class="bg-[#151f32] border border-slate-700/50 rounded-2xl p-7 shadow-2xl">

        <h2 class="text-2xl font-bold text-white">Criar sua conta</h2>

        <p class="text-slate-400 text-sm mt-2 mb-6">
            Preencha os dados para começar.
        </p>

        <?php if ($erro): ?>
            <div class="bg-red-500/10 border border-red-500/20 text-red-400 text-sm rounded-xl p-3 mb-5">
                <?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

            <div>
                <label class="block text-sm text-slate-300 mb-2">Nome</label>
                <input
                    type="text"
                    name="nome"
                    required
                    maxlength="100"
                    autocomplete="name"
                    value="<?= htmlspecialchars($_POST['nome'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Seu nome"
                    class="w-full bg-[#0b1120] border border-slate-700 rounded-xl px-4 py-3 text-white outline-none focus:border-green-500"
                >
            </div>

            <div>
                <label class="block text-sm text-slate-300 mb-2">E-mail</label>
                <input
                    type="email"
                    name="email"
                    required
                    maxlength="150"
                    autocomplete="email"
                    value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="seu@email.com"
                    class="w-full bg-[#0b1120] border border-slate-700 rounded-xl px-4 py-3 text-white outline-none focus:border-green-500"
                >
            </div>

            <div>
                <label class="block text-sm text-slate-300 mb-2">Senha</label>
                <input
                    type="password"
                    name="senha"
                    required
                    minlength="6"
                    autocomplete="new-password"
                    placeholder="Mínimo de 6 caracteres"
                    class="w-full bg-[#0b1120] border border-slate-700 rounded-xl px-4 py-3 text-white outline-none focus:border-green-500"
                >
            </div>

            <div>
                <label class="block text-sm text-slate-300 mb-2">Confirmar senha</label>
                <input
                    type="password"
                    name="confirmacao"
                    required
                    minlength="6"
                    autocomplete="new-password"
                    placeholder="Digite a senha novamente"
                    class="w-full bg-[#0b1120] border border-slate-700 rounded-xl px-4 py-3 text-white outline-none focus:border-green-500"
                >
            </div>

            <button
                type="submit"
                class="w-full bg-green-500 hover:bg-green-400 text-[#0b1120] font-bold py-3.5 rounded-xl transition"
            >
                Criar minha conta
            </button>

        </form>

        <div class="border-t border-slate-700 mt-6 pt-5 text-center">
            <p class="text-slate-400 text-sm">
                Já possui uma conta?
                <a href="login.php" class="text-green-400 font-semibold">
                    Entrar
                </a>
            </p>
        </div>

    </div>

</main>

<script>
    lucide.createIcons();
</script>

</body>
</html>
