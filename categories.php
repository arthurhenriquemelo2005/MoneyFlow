
<?php
require_once 'database.php';

session_start();

/* =========================================
   CONFIGURAÇÃO DO USUÁRIO
========================================= */

$emailUsuario = 'arthur@bjj.com';

$stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ?");
$stmt->execute([$emailUsuario]);
$user = $stmt->fetch();

if (!$user) {
    die('Usuário não encontrado.');
}

$userId = (int) $user['id'];

function e($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

/* =========================================
   IDENTIFICAR COR AUTOMATICAMENTE
========================================= */

function normalizarTexto($texto) {
    $texto = mb_strtolower(trim($texto), 'UTF-8');

    return strtr($texto, [
        'á'=>'a', 'à'=>'a', 'ã'=>'a', 'â'=>'a',
        'é'=>'e', 'ê'=>'e',
        'í'=>'i',
        'ó'=>'o', 'ô'=>'o', 'õ'=>'o',
        'ú'=>'u',
        'ç'=>'c'
    ]);
}

function corAutomatica($nome, $tipo) {
    $nome = normalizarTexto($nome);

    if ($tipo === 'income') {
        return '#22c55e';
    }

    $cores = [
        'alimentacao' => '#f97316',
        'mercado' => '#f97316',
        'comida' => '#f97316',
        'transporte' => '#eab308',
        'combustivel' => '#eab308',
        'carro' => '#eab308',
        'moradia' => '#6366f1',
        'aluguel' => '#6366f1',
        'casa' => '#6366f1',
        'saude' => '#ec4899',
        'farmacia' => '#ec4899',
        'medico' => '#ec4899',
        'lazer' => '#a855f7',
        'entretenimento' => '#a855f7',
        'educacao' => '#06b6d4',
        'estudos' => '#06b6d4',
        'cursos' => '#06b6d4',
        'contas' => '#64748b',
        'internet' => '#64748b',
        'agua' => '#64748b',
        'energia' => '#64748b',
        'outros gastos' => '#94a3b8'
    ];

    foreach ($cores as $palavra => $cor) {
        if (strpos($nome, $palavra) !== false) {
            return $cor;
        }
    }

    // Cor automática para categorias personalizadas
    $paleta = [
        '#8b5cf6',
        '#0ea5e9',
        '#d946ef',
        '#14b8a6',
        '#f43f5e',
        '#84cc16',
        '#6366f1',
        '#f97316'
    ];

    $indice = abs(crc32($nome)) % count($paleta);

    return $paleta[$indice];
}

/* =========================================
   IDENTIFICAR ÍCONE LUCIDE AUTOMATICAMENTE
========================================= */

function iconeAutomatico($nome, $tipo) {
    $nome = normalizarTexto($nome);

    $icones = [
        'salario' => 'wallet',
        'freelance' => 'laptop',
        'investimentos' => 'trending-up',
        'alimentacao' => 'utensils',
        'mercado' => 'shopping-cart',
        'comida' => 'utensils',
        'transporte' => 'car',
        'combustivel' => 'fuel',
        'moradia' => 'house',
        'aluguel' => 'house',
        'casa' => 'house',
        'saude' => 'heart-pulse',
        'farmacia' => 'pill',
        'medico' => 'stethoscope',
        'lazer' => 'gamepad-2',
        'entretenimento' => 'clapperboard',
        'educacao' => 'book-open',
        'estudos' => 'graduation-cap',
        'cursos' => 'graduation-cap',
        'contas' => 'receipt',
        'internet' => 'wifi',
        'agua' => 'droplets',
        'energia' => 'zap',
        'outros gastos' => 'circle-help',
        'outros ganhos' => 'plus-circle'
    ];

    foreach ($icones as $palavra => $icone) {
        if ($nome === $palavra || strpos($nome, $palavra) !== false) {
            return $icone;
        }
    }

    return $tipo === 'income' ? 'wallet' : 'circle-help';
}

/* =========================================
   MENSAGENS
========================================= */

$mensagem = '';
$tipoMensagem = 'success';

/* =========================================
   CADASTRAR / EDITAR CATEGORIA
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar'])) {

    $nome = trim($_POST['name'] ?? '');
    $tipo = $_POST['type'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($nome === '' || !in_array($tipo, ['income', 'expense'], true)) {
        $mensagem = 'Preencha o nome e o tipo da categoria.';
        $tipoMensagem = 'error';
    } elseif (mb_strlen($nome, 'UTF-8') > 100) {
        $mensagem = 'O nome deve ter no máximo 100 caracteres.';
        $tipoMensagem = 'error';
    } else {

        $cor = corAutomatica($nome, $tipo);
        $icone = iconeAutomatico($nome, $tipo);

        if ($id > 0) {

            $stmt = $pdo->prepare("
                UPDATE categories
                SET name = ?, type = ?, color = ?, icon = ?
                WHERE id = ? AND user_id = ?
            ");

            $stmt->execute([
                $nome,
                $tipo,
                $cor,
                $icone,
                $id,
                $userId
            ]);

            if ($stmt->rowCount() > 0) {
                $mensagem = 'Categoria atualizada com sucesso!';
            } else {
                $stmt = $pdo->prepare("
                    SELECT id FROM categories
                    WHERE id = ? AND user_id = ?
                ");
                $stmt->execute([$id, $userId]);

                $mensagem = $stmt->fetch()
                    ? 'Nenhuma alteração foi realizada.'
                    : 'Categoria não encontrada ou sem permissão.';
                $tipoMensagem = $stmt->fetch() ? 'success' : 'error';
            }

        } else {

            $stmt = $pdo->prepare("
                INSERT INTO categories
                (user_id, name, type, color, icon)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $userId,
                $nome,
                $tipo,
                $cor,
                $icone
            ]);

            $mensagem = 'Categoria criada com sucesso!';
        }
    }

    if ($tipoMensagem === 'success') {
        header('Location: categories.php?msg=' . urlencode($mensagem));
        exit;
    }
}

/* =========================================
   EXCLUIR CATEGORIA
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir'])) {

    $id = (int)($_POST['id'] ?? 0);

    $stmt = $pdo->prepare("
        DELETE FROM categories
        WHERE id = ? AND user_id = ?
    ");

    $stmt->execute([$id, $userId]);

    $mensagem = $stmt->rowCount() > 0
        ? 'Categoria excluída com sucesso!'
        : 'Não foi possível excluir a categoria.';

    header('Location: categories.php?msg=' . urlencode($mensagem));
    exit;
}

if (isset($_GET['msg'])) {
    $mensagem = $_GET['msg'];
}

/* =========================================
   BUSCAR CATEGORIA PARA EDIÇÃO
========================================= */

$categoriaEdicao = null;

if (isset($_GET['edit'])) {
    $idEdicao = (int)$_GET['edit'];

    $stmt = $pdo->prepare("
        SELECT *
        FROM categories
        WHERE id = ? AND user_id = ?
    ");

    $stmt->execute([$idEdicao, $userId]);
    $categoriaEdicao = $stmt->fetch();
}

/* =========================================
   BUSCAR CATEGORIAS
========================================= */

$stmt = $pdo->prepare("
    SELECT
        c.*,
        COUNT(t.id) AS total_transacoes
    FROM categories c
    LEFT JOIN transactions t
        ON t.category_id = c.id
        AND t.user_id = ?
    WHERE c.user_id IS NULL OR c.user_id = ?
    GROUP BY c.id
    ORDER BY c.name ASC
");

$stmt->execute([$userId, $userId]);
$categorias = $stmt->fetchAll();

$receitas = [];
$despesas = [];

foreach ($categorias as $categoria) {
    if ($categoria['type'] === 'income') {
        $receitas[] = $categoria;
    } else {
        $despesas[] = $categoria;
    }
}

$totalCategorias = count($categorias);
$totalReceitas = count($receitas);
$totalDespesas = count($despesas);

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categorias | MoneyFlow</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        dark: '#0b1120',
                        panel: '#151f32',
                        accent: '#22c55e',
                        muted: '#8492a6'
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif']
                    }
                }
            }
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        .sidebar {
            transition: transform .3s ease;
        }

        .overlay {
            display: none;
        }

        .overlay.active {
            display: block;
        }

        .category-card {
            transition: transform .2s, border-color .2s;
        }

        .category-card:hover {
            transform: translateY(-3px);
            border-color: #334155;
        }
    </style>
</head>

<body class="bg-dark text-white min-h-screen">

<div id="overlay" class="overlay fixed inset-0 bg-black/60 z-40 lg:hidden"
     onclick="toggleSidebar()"></div>

<!-- SIDEBAR -->

<aside id="sidebar"
       class="sidebar fixed inset-y-0 left-0 z-50 w-64 bg-[#0f172a] border-r border-white/5
              -translate-x-full lg:translate-x-0">

    <div class="p-6 flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-green-500 flex items-center justify-center">
            <i data-lucide="wallet" class="w-6 h-6 text-white"></i>
        </div>

        <div>
            <h1 class="text-xl font-extrabold">Money<span class="text-green-400">Flow</span></h1>
            <p class="text-xs text-slate-500">Controle financeiro</p>
        </div>
    </div>

    <nav class="px-4 mt-5 space-y-2">

        <a href="index.php"
           class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:bg-white/5 hover:text-white">
            <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
            Dashboard
        </a>

        <a href="transactions.php"
           class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:bg-white/5 hover:text-white">
            <i data-lucide="arrow-left-right" class="w-5 h-5"></i>
            Transações
        </a>

        <a href="categories.php"
           class="flex items-center gap-3 px-4 py-3 rounded-xl bg-green-500/10 text-green-400">
            <i data-lucide="tags" class="w-5 h-5"></i>
            Categorias
        </a>

        <a href="reports.php"
           class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-400 hover:bg-white/5 hover:text-white">
            <i data-lucide="chart-pie" class="w-5 h-5"></i>
            Relatórios
        </a>

    </nav>

    <div class="absolute bottom-0 left-0 right-0 p-5 border-t border-white/5">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-green-500/15 text-green-400 flex items-center justify-center font-bold">
                <?= e(strtoupper(substr($user['name'], 0, 1))) ?>
            </div>

            <div class="min-w-0">
                <p class="font-semibold text-sm truncate"><?= e($user['name']) ?></p>
                <p class="text-xs text-slate-500">Minha conta</p>
            </div>
        </div>
    </div>

</aside>

<!-- CONTEÚDO -->

<main class="lg:ml-64 min-h-screen">

    <!-- HEADER -->

    <header class="h-20 px-5 md:px-8 flex items-center justify-between border-b border-white/5 bg-[#0b1120]">

        <div class="flex items-center gap-4">
            <button onclick="toggleSidebar()" class="lg:hidden text-slate-300">
                <i data-lucide="menu" class="w-6 h-6"></i>
            </button>

            <div>
                <h2 class="text-lg md:text-xl font-bold">Categorias</h2>
                <p class="text-xs md:text-sm text-slate-500">Organize suas receitas e despesas</p>
            </div>
        </div>

        <div class="hidden sm:flex items-center gap-2 text-sm text-slate-400">
            <i data-lucide="calendar-days" class="w-4 h-4"></i>
            <?= date('d/m/Y') ?>
        </div>

    </header>

    <div class="p-5 md:p-8 max-w-7xl mx-auto">

        <?php if ($mensagem): ?>
            <div class="mb-6 p-4 rounded-xl border
                <?= $tipoMensagem === 'error'
                    ? 'bg-red-500/10 border-red-500/20 text-red-300'
                    : 'bg-green-500/10 border-green-500/20 text-green-300' ?>">
                <?= e($mensagem) ?>
            </div>
        <?php endif; ?>

        <!-- RESUMO -->

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">

            <div class="bg-panel border border-white/5 rounded-2xl p-5">
                <div class="flex justify-between items-center">
                    <p class="text-sm text-slate-400">Total de categorias</p>
                    <i data-lucide="layers" class="w-5 h-5 text-blue-400"></i>
                </div>
                <h3 class="text-3xl font-bold mt-3"><?= $totalCategorias ?></h3>
                <p class="text-xs text-slate-500 mt-1">Categorias cadastradas</p>
            </div>

            <div class="bg-panel border border-white/5 rounded-2xl p-5">
                <div class="flex justify-between items-center">
                    <p class="text-sm text-slate-400">Receitas</p>
                    <i data-lucide="trending-up" class="w-5 h-5 text-green-400"></i>
                </div>
                <h3 class="text-3xl font-bold text-green-400 mt-3"><?= $totalReceitas ?></h3>
                <p class="text-xs text-slate-500 mt-1">Categorias de entrada</p>
            </div>

            <div class="bg-panel border border-white/5 rounded-2xl p-5">
                <div class="flex justify-between items-center">
                    <p class="text-sm text-slate-400">Despesas</p>
                    <i data-lucide="trending-down" class="w-5 h-5 text-red-400"></i>
                </div>
                <h3 class="text-3xl font-bold text-red-400 mt-3"><?= $totalDespesas ?></h3>
                <p class="text-xs text-slate-500 mt-1">Categorias de saída</p>
            </div>

        </div>

        <!-- FORMULÁRIO -->

        <section class="bg-panel border border-white/5 rounded-2xl p-5 md:p-6 mb-8">

            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 rounded-xl bg-green-500/10 flex items-center justify-center">
                    <i data-lucide="<?= $categoriaEdicao ? 'pencil' : 'plus' ?>" class="w-5 h-5 text-green-400"></i>
                </div>

                <div>
                    <h3 class="font-bold text-lg">
                        <?= $categoriaEdicao ? 'Editar categoria' : 'Nova categoria' ?>
                    </h3>
                    <p class="text-sm text-slate-500">A cor e o ícone serão definidos automaticamente.</p>
                </div>
            </div>

            <form method="POST" class="grid grid-cols-1 md:grid-cols-12 gap-4">

                <input type="hidden" name="id"
                       value="<?= $categoriaEdicao ? (int)$categoriaEdicao['id'] : 0 ?>">

                <div class="md:col-span-6">
                    <label class="block text-sm text-slate-300 mb-2">Nome da categoria</label>
                    <input
                        type="text"
                        name="name"
                        required
                        maxlength="100"
                        placeholder="Ex: Alimentação, Salário, Transporte..."
                        value="<?= e($categoriaEdicao['name'] ?? '') ?>"
                        class="w-full bg-[#0b1120] border border-white/10 rounded-xl px-4 py-3 outline-none focus:border-green-500 transition"
                    >
                </div>

                <div class="md:col-span-3">
                    <label class="block text-sm text-slate-300 mb-2">Tipo</label>

                    <select name="type" required
                            class="w-full bg-[#0b1120] border border-white/10 rounded-xl px-4 py-3 outline-none focus:border-green-500">

                        <option value="income"
                            <?= ($categoriaEdicao['type'] ?? '') === 'income' ? 'selected' : '' ?>>
                            Receita
                        </option>

                        <option value="expense"
                            <?= ($categoriaEdicao['type'] ?? 'expense') === 'expense' ? 'selected' : '' ?>>
                            Despesa
                        </option>

                    </select>
                </div>

                <div class="md:col-span-3 flex items-end gap-2">

                    <button type="submit" name="salvar"
                            class="flex-1 bg-green-500 hover:bg-green-600 text-white font-semibold rounded-xl px-5 py-3 transition flex justify-center items-center gap-2">

                        <i data-lucide="save" class="w-4 h-4"></i>

                        <?= $categoriaEdicao ? 'Salvar' : 'Cadastrar' ?>

                    </button>

                    <?php if ($categoriaEdicao): ?>
                        <a href="categories.php"
                           class="px-4 py-3 rounded-xl bg-white/5 hover:bg-white/10 text-slate-300">
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </a>
                    <?php endif; ?>

                </div>

            </form>

            <div class="mt-4 flex items-center gap-2 text-xs text-slate-500">
                <i data-lucide="sparkles" class="w-4 h-4 text-green-400"></i>
                O MoneyFlow identifica a categoria e escolhe automaticamente sua cor e seu ícone.
            </div>

        </section>

        <!-- LISTA DE CATEGORIAS -->

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

            <!-- RECEITAS -->

            <section class="bg-panel border border-white/5 rounded-2xl p-5">

                <div class="flex items-center justify-between mb-5">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-green-500/10 flex items-center justify-center">
                            <i data-lucide="trending-up" class="w-5 h-5 text-green-400"></i>
                        </div>
                        <div>
                            <h3 class="font-bold">Receitas</h3>
                            <p class="text-xs text-slate-500">Categorias de entrada</p>
                        </div>
                    </div>

                    <span class="text-xs bg-green-500/10 text-green-400 px-3 py-1.5 rounded-full">
                        <?= count($receitas) ?> categorias
                    </span>
                </div>

                <div class="space-y-3">

                    <?php if (empty($receitas)): ?>
                        <p class="text-center text-slate-500 py-8 text-sm">
                            Nenhuma categoria de receita cadastrada.
                        </p>
                    <?php endif; ?>

                    <?php foreach ($receitas as $cat):
                        $cor = corAutomatica($cat['name'], $cat['type']);
                        $icone = iconeAutomatico($cat['name'], $cat['type']);
                    ?>

                        <div class="category-card flex items-center justify-between gap-3 p-4 bg-[#0b1120] border border-white/5 rounded-xl">

                            <div class="flex items-center gap-3 min-w-0">

                                <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0"
                                     style="background-color: <?= e($cor) ?>20; color: <?= e($cor) ?>">

                                    <i data-lucide="<?= e($icone) ?>" class="w-5 h-5"></i>

                                </div>

                                <div class="min-w-0">
                                    <h4 class="font-semibold text-sm truncate"><?= e($cat['name']) ?></h4>

                                    <p class="text-xs text-slate-500 mt-1">
                                        <?= (int)$cat['total_transacoes'] ?>
                                        <?= (int)$cat['total_transacoes'] === 1 ? 'transação' : 'transações' ?>
                                    </p>
                                </div>

                            </div>

                            <div class="flex items-center gap-2 shrink-0">

                                <?php if ($cat['user_id'] === null): ?>
                                    <span class="text-[10px] sm:text-xs text-slate-500 bg-white/5 px-2 py-1 rounded-lg">
                                        Padrão
                                    </span>
                                <?php else: ?>

                                    <a href="categories.php?edit=<?= (int)$cat['id'] ?>"
                                       title="Editar"
                                       class="p-2 rounded-lg text-slate-400 hover:text-green-400 hover:bg-green-500/10">
                                        <i data-lucide="pencil" class="w-4 h-4"></i>
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Deseja realmente excluir esta categoria?')">

                                        <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">

                                        <button type="submit" name="excluir"
                                                title="Excluir"
                                                class="p-2 rounded-lg text-slate-400 hover:text-red-400 hover:bg-red-500/10">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </section>

            <!-- DESPESAS -->

            <section class="bg-panel border border-white/5 rounded-2xl p-5">

                <div class="flex items-center justify-between mb-5">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-red-500/10 flex items-center justify-center">
                            <i data-lucide="trending-down" class="w-5 h-5 text-red-400"></i>
                        </div>
                        <div>
                            <h3 class="font-bold">Despesas</h3>
                            <p class="text-xs text-slate-500">Categorias de saída</p>
                        </div>
                    </div>

                    <span class="text-xs bg-red-500/10 text-red-400 px-3 py-1.5 rounded-full">
                        <?= count($despesas) ?> categorias
                    </span>
                </div>

                <div class="space-y-3">

                    <?php if (empty($despesas)): ?>
                        <p class="text-center text-slate-500 py-8 text-sm">
                            Nenhuma categoria de despesa cadastrada.
                        </p>
                    <?php endif; ?>

                    <?php foreach ($despesas as $cat):
                        $cor = corAutomatica($cat['name'], $cat['type']);
                        $icone = iconeAutomatico($cat['name'], $cat['type']);
                    ?>

                        <div class="category-card flex items-center justify-between gap-3 p-4 bg-[#0b1120] border border-white/5 rounded-xl">

                            <div class="flex items-center gap-3 min-w-0">

                                <div class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0"
                                     style="background-color: <?= e($cor) ?>20; color: <?= e($cor) ?>">

                                    <i data-lucide="<?= e($icone) ?>" class="w-5 h-5"></i>

                                </div>

                                <div class="min-w-0">
                                    <h4 class="font-semibold text-sm truncate"><?= e($cat['name']) ?></h4>

                                    <p class="text-xs text-slate-500 mt-1">
                                        <?= (int)$cat['total_transacoes'] ?>
                                        <?= (int)$cat['total_transacoes'] === 1 ? 'transação' : 'transações' ?>
                                    </p>
                                </div>

                            </div>

                            <div class="flex items-center gap-2 shrink-0">

                                <?php if ($cat['user_id'] === null): ?>
                                    <span class="text-[10px] sm:text-xs text-slate-500 bg-white/5 px-2 py-1 rounded-lg">
                                        Padrão
                                    </span>
                                <?php else: ?>

                                    <a href="categories.php?edit=<?= (int)$cat['id'] ?>"
                                       title="Editar"
                                       class="p-2 rounded-lg text-slate-400 hover:text-green-400 hover:bg-green-500/10">
                                        <i data-lucide="pencil" class="w-4 h-4"></i>
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Deseja realmente excluir esta categoria?')">

                                        <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">

                                        <button type="submit" name="excluir"
                                                title="Excluir"
                                                class="p-2 rounded-lg text-slate-400 hover:text-red-400 hover:bg-red-500/10">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </section>

        </div>

        <footer class="text-center text-xs text-slate-600 mt-10 pb-5">
            MoneyFlow © <?= date('Y') ?> — Controle financeiro inteligente.
        </footer>

    </div>

</main>

<script>
    lucide.createIcons();
                                    
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');

        sidebar.classList.toggle('-translate-x-full');
        overlay.classList.toggle('active');
    }
</script>

</body>
</html>
