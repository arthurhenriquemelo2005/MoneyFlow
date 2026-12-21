
<?php
require_once 'database.php';
require_once 'auth.php';

date_default_timezone_set('America/Sao_Paulo');

$user = exigirLogin($pdo);
$userId = (int) $user['id'];

/* =========================================
   FUNÇÕES AUXILIARES
========================================= */

/* =========================================
   FUNÇÕES AUXILIARES
========================================= */

function e($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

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

/* =========================================
   CORES AUTOMÁTICAS
========================================= */

function corAutomatica($nome, $tipo) {
    $nome = normalizarTexto($nome);

    if ($tipo === 'income') {
        return '#35E08B';
    }

    $cores = [
        'alimentacao' => '#F97316',
        'mercado' => '#F97316',
        'comida' => '#F97316',
        'transporte' => '#EAB308',
        'combustivel' => '#EAB308',
        'carro' => '#EAB308',
        'moradia' => '#818CF8',
        'aluguel' => '#818CF8',
        'casa' => '#818CF8',
        'saude' => '#EC4899',
        'farmacia' => '#EC4899',
        'medico' => '#EC4899',
        'lazer' => '#A855F7',
        'entretenimento' => '#A855F7',
        'educacao' => '#06B6D4',
        'estudos' => '#06B6D4',
        'cursos' => '#06B6D4',
        'contas' => '#94A3B8',
        'internet' => '#94A3B8',
        'agua' => '#94A3B8',
        'energia' => '#94A3B8',
        'outros gastos' => '#94A3B8'
    ];

    foreach ($cores as $palavra => $cor) {
        if (strpos($nome, $palavra) !== false) {
            return $cor;
        }
    }

    $paleta = [
        '#8B5CF6',
        '#0EA5E9',
        '#D946EF',
        '#14B8A6',
        '#F43F5E',
        '#84CC16',
        '#6366F1',
        '#F97316'
    ];

    $indice = abs(crc32($nome)) % count($paleta);

    return $paleta[$indice];
}

/* =========================================
   ÍCONES AUTOMÁTICOS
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

$mensagem = $_GET['msg'] ?? '';
$tipoMensagem = 'success';

/* =========================================
   CADASTRAR / EDITAR CATEGORIA
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar'])) {

    $nome = trim($_POST['name'] ?? '');
    $tipo = $_POST['type'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if (
        $nome === '' ||
        !in_array($tipo, ['income', 'expense'], true)
    ) {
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
                    SELECT id
                    FROM categories
                    WHERE id = ? AND user_id = ?
                ");

                $stmt->execute([$id, $userId]);
                $categoriaExiste = $stmt->fetch();

                if ($categoriaExiste) {
                    $mensagem = 'Nenhuma alteração foi realizada.';
                } else {
                    $mensagem = 'Categoria não encontrada ou sem permissão.';
                    $tipoMensagem = 'error';
                }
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

    $id = (int) ($_POST['id'] ?? 0);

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

/* =========================================
   BUSCAR CATEGORIA PARA EDIÇÃO
========================================= */

$categoriaEdicao = null;

if (isset($_GET['edit'])) {

    $idEdicao = (int) $_GET['edit'];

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
                        dark: '#101713',
                        panel: '#19251E',
                        accent: '#35E08B',
                        muted: '#91A69A'
                    },
                    fontFamily: {
                        sans: ['Manrope', 'sans-serif']
                    }
                }
            }
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Manrope', sans-serif;
            background: #101713;
            color: #EDF7F0;
        }

        .sidebar {
            transition: transform .3s ease;
            background: #121C16;
        }

        .overlay {
            display: none;
        }

        .overlay.active {
            display: block;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 13px;
            border-radius: 9px;
            color: #91A69A;
            font-size: 13px;
            font-weight: 600;
            transition: .2s ease;
        }

        .nav-link:hover {
            color: #EDF7F0;
            background: rgba(255,255,255,.04);
        }

        .nav-link.active {
            color: #35E08B;
            background: rgba(53,224,139,.09);
        }

        .field {
            width: 100%;
            background: transparent;
            border: none;
            border-bottom: 1px solid #34443A;
            border-radius: 0;
            padding: 12px 2px;
            color: #EDF7F0;
            outline: none;
            transition: border-color .2s;
        }

        .field:focus {
            border-color: #35E08B;
        }

        .field::placeholder {
            color: #687B6E;
        }

        .field option {
            background: #19251E;
            color: #EDF7F0;
        }

        .category-row {
            transition: background .2s ease;
        }

        .category-row:hover {
            background: rgba(255,255,255,.025);
        }

        .action-button {
            transition: color .2s, background .2s;
        }

        @media (max-width: 1023px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.open {
                transform: translateX(0);
            }
        }
    </style>
</head>

<body class="min-h-screen">

<div
    id="overlay"
    class="overlay fixed inset-0 bg-black/70 z-40 lg:hidden"
    onclick="toggleSidebar()">
</div>

<!-- SIDEBAR -->

<aside
    id="sidebar"
    class="sidebar fixed inset-y-0 left-0 z-50 w-64 border-r border-white/[0.06] flex flex-col">

    <div class="px-6 py-7">

        <div class="flex items-center gap-3">

            <div class="w-9 h-9 rounded-lg bg-[#35E08B] flex items-center justify-center">
                <i data-lucide="wallet" class="w-5 h-5 text-[#101713]"></i>
            </div>

            <div>
                <h1 class="text-lg font-extrabold tracking-tight">
                    Money<span class="text-[#35E08B]">Flow</span>
                </h1>

                <p class="text-[10px] text-[#718477]">
                    Controle financeiro
                </p>
            </div>

        </div>

    </div>

    <div class="px-5 mb-3">
        <p class="text-[10px] uppercase tracking-[2px] text-[#627468] font-bold">
            Menu principal
        </p>
    </div>

    <nav class="px-3 space-y-1">

        <a href="index.php" class="nav-link">
            <i data-lucide="layout-dashboard" class="w-[18px] h-[18px]"></i>
            Dashboard
        </a>

        <a href="transactions.php" class="nav-link">
            <i data-lucide="arrow-left-right" class="w-[18px] h-[18px]"></i>
            Transações
        </a>

        <a href="categories.php" class="nav-link active">
            <i data-lucide="tags" class="w-[18px] h-[18px]"></i>
            Categorias
        </a>

                <a href="budget.php" class="nav-link">
                    <i data-lucide="target" class="w-[18px] h-[18px]"></i>
                    Planejamento
                </a>

        <a href="reports.php" class="nav-link">
            <i data-lucide="chart-pie" class="w-[18px] h-[18px]"></i>
            Relatórios
        </a>

        <a href="balance.php" class="nav-link">
            <i data-lucide="scale" class="w-[18px] h-[18px]"></i>
            Balanço
        </a>

    </nav>

    <div class="mt-auto border-t border-white/[0.06] p-4">

        <div class="flex items-center gap-3 px-2 py-3">

            <div class="w-9 h-9 rounded-full bg-[#35E08B]/10 text-[#35E08B] flex items-center justify-center font-bold text-sm shrink-0">
                <?= e(mb_strtoupper(mb_substr($user['name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
            </div>

            <div class="min-w-0">
                <p class="text-sm font-bold truncate">
                    <?= e($user['name']) ?>
                </p>

                <p class="text-[11px] text-[#718477]">
                    Minha conta
                </p>
            </div>

        </div>

        <form method="POST" action="logout.php" class="inline">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<button type="submit" class="nav-link hover:!text-red-400 mt-2" style="background:none;border:0;cursor:pointer;">
            <i data-lucide="log-out" class="w-[18px] h-[18px]"></i>
            Sair da conta
        </button>
</form>

    </div>

</aside>

<!-- CONTEÚDO PRINCIPAL -->

<main class="lg:ml-64 min-h-screen">

    <!-- CABEÇALHO -->

    <header class="min-h-[88px] px-5 md:px-9 flex items-center justify-between border-b border-white/[0.06]">

        <div class="flex items-center gap-4">

            <button
                onclick="toggleSidebar()"
                class="lg:hidden text-[#91A69A] hover:text-white">

                <i data-lucide="menu" class="w-6 h-6"></i>

            </button>

            <div>
                <h2 class="text-xl font-bold tracking-tight">
                    Categorias
                </h2>

                <p class="text-xs text-[#819488] mt-1">
                    Organize suas receitas e despesas
                </p>
            </div>

        </div>

        <div class="hidden sm:flex items-center gap-2 text-xs text-[#91A69A]">
            <i data-lucide="calendar-days" class="w-4 h-4"></i>
            <?= date('d/m/Y') ?>
        </div>

    </header>

    <div class="max-w-7xl mx-auto px-5 md:px-9 py-8">

        <!-- MENSAGEM -->

        <?php if ($mensagem): ?>

            <div class="mb-7 flex items-center gap-3 text-sm
                <?= $tipoMensagem === 'error' ? 'text-red-400' : 'text-[#35E08B]' ?>">

                <i data-lucide="<?= $tipoMensagem === 'error' ? 'alert-circle' : 'check-circle' ?>" class="w-4 h-4"></i>

                <?= e($mensagem) ?>

            </div>

        <?php endif; ?>

        <!-- RESUMO -->

        <section class="grid grid-cols-1 sm:grid-cols-3 gap-7 mb-12">

            <div>
                <p class="text-sm text-[#91A69A]">
                    Total de categorias
                </p>

                <div class="flex items-baseline gap-2 mt-2">
                    <span class="text-3xl font-bold">
                        <?= $totalCategorias ?>
                    </span>

                    <span class="text-xs text-[#718477]">
                        cadastradas
                    </span>
                </div>
            </div>

            <div>
                <p class="text-sm text-[#91A69A]">
                    Categorias de receita
                </p>

                <div class="flex items-baseline gap-2 mt-2">
                    <span class="text-3xl font-bold text-[#35E08B]">
                        <?= $totalReceitas ?>
                    </span>

                    <span class="text-xs text-[#718477]">
                        entradas
                    </span>
                </div>
            </div>

            <div>
                <p class="text-sm text-[#91A69A]">
                    Categorias de despesa
                </p>

                <div class="flex items-baseline gap-2 mt-2">
                    <span class="text-3xl font-bold text-[#F07878]">
                        <?= $totalDespesas ?>
                    </span>

                    <span class="text-xs text-[#718477]">
                        saídas
                    </span>
                </div>
            </div>

        </section>

        <!-- FORMULÁRIO -->

        <section class="mb-14">

            <div class="flex items-center justify-between flex-wrap gap-3 mb-7">

                <div>
                    <h3 class="text-lg font-bold">
                        <?= $categoriaEdicao ? 'Editar categoria' : 'Nova categoria' ?>
                    </h3>

                    <p class="text-xs text-[#819488] mt-1">
                        <?= $categoriaEdicao
                            ? 'Atualize as informações da categoria.'
                            : 'Adicione uma categoria para organizar suas movimentações.' ?>
                    </p>
                </div>

                <?php if ($categoriaEdicao): ?>

                    <a href="categories.php"
                       class="text-xs text-[#91A69A] hover:text-white flex items-center gap-2">

                        <i data-lucide="x" class="w-4 h-4"></i>
                        Cancelar edição

                    </a>

                <?php endif; ?>

            </div>

            <form method="POST">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                <input
                    type="hidden"
                    name="id"
                    value="<?= $categoriaEdicao ? (int) $categoriaEdicao['id'] : 0 ?>">

                <div class="grid grid-cols-1 md:grid-cols-12 gap-7 items-end">

                    <div class="md:col-span-6">

                        <label class="block text-xs font-semibold text-[#91A69A] mb-1">
                            Nome da categoria
                        </label>

                        <input
                            type="text"
                            name="name"
                            required
                            maxlength="100"
                            placeholder="Ex: Alimentação, Salário, Transporte..."
                            value="<?= e($categoriaEdicao['name'] ?? '') ?>"
                            class="field">

                    </div>

                    <div class="md:col-span-3">

                        <label class="block text-xs font-semibold text-[#91A69A] mb-1">
                            Tipo
                        </label>

                        <select name="type" required class="field">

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

                    <div class="md:col-span-3">

                        <button
                            type="submit"
                            name="salvar"
                            class="w-full flex items-center justify-center gap-2 bg-[#35E08B] hover:bg-[#75F3AE] text-[#101713] font-bold text-sm rounded-lg px-5 py-3 transition">

                            <i data-lucide="plus" class="w-4 h-4"></i>

                            <?= $categoriaEdicao ? 'Salvar alterações' : 'Adicionar categoria' ?>

                        </button>

                    </div>

                </div>

                <p class="flex items-center gap-2 text-[11px] text-[#718477] mt-5">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5 text-[#35E08B]"></i>
                    A cor e o ícone são escolhidos automaticamente pelo MoneyFlow.
                </p>

            </form>

        </section>

        <div class="border-t border-white/[0.07] mb-10"></div>

        <!-- LISTAGEM -->

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-12">

            <!-- RECEITAS -->

            <section>

                <div class="flex items-center justify-between mb-6">

                    <div>
                        <div class="flex items-center gap-2">
                            <i data-lucide="trending-up" class="w-5 h-5 text-[#35E08B]"></i>

                            <h3 class="font-bold">
                                Receitas
                            </h3>
                        </div>

                        <p class="text-xs text-[#718477] mt-1">
                            Categorias de entrada
                        </p>
                    </div>

                    <span class="text-xs text-[#35E08B]">
                        <?= count($receitas) ?> categorias
                    </span>

                </div>

                <div>

                    <?php if (empty($receitas)): ?>

                        <p class="text-sm text-[#718477] py-8">
                            Nenhuma categoria de receita cadastrada.
                        </p>

                    <?php endif; ?>

                    <?php foreach ($receitas as $cat):

                        $cor = corAutomatica($cat['name'], $cat['type']);
                        $icone = iconeAutomatico($cat['name'], $cat['type']);

                    ?>

                        <div class="category-row flex items-center justify-between gap-3 py-4 border-b border-white/[0.06]">

                            <div class="flex items-center gap-3 min-w-0">

                                <div
                                    class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0"
                                    style="background: <?= e($cor) ?>18; color: <?= e($cor) ?>">

                                    <i data-lucide="<?= e($icone) ?>" class="w-5 h-5"></i>

                                </div>

                                <div class="min-w-0">

                                    <h4 class="text-sm font-semibold truncate">
                                        <?= e($cat['name']) ?>
                                    </h4>

                                    <p class="text-[11px] text-[#718477] mt-1">
                                        <?= (int) $cat['total_transacoes'] ?>
                                        <?= (int) $cat['total_transacoes'] === 1 ? 'transação' : 'transações' ?>
                                    </p>

                                </div>

                            </div>

                            <div class="flex items-center gap-1 shrink-0">

                                <?php if ($cat['user_id'] === null): ?>

                                    <span class="text-[10px] text-[#718477]">
                                        Padrão
                                    </span>

                                <?php else: ?>

                                    <a
                                        href="categories.php?edit=<?= (int) $cat['id'] ?>"
                                        title="Editar categoria"
                                        class="action-button p-2 text-[#819488] hover:text-[#35E08B] hover:bg-[#35E08B]/10 rounded-lg">

                                        <i data-lucide="pencil" class="w-4 h-4"></i>

                                    </a>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Deseja realmente excluir esta categoria?')">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $cat['id'] ?>">

                                        <button
                                            type="submit"
                                            name="excluir"
                                            title="Excluir categoria"
                                            class="action-button p-2 text-[#819488] hover:text-red-400 hover:bg-red-500/10 rounded-lg">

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

            <section>

                <div class="flex items-center justify-between mb-6">

                    <div>
                        <div class="flex items-center gap-2">

                            <i data-lucide="trending-down" class="w-5 h-5 text-[#F07878]"></i>

                            <h3 class="font-bold">
                                Despesas
                            </h3>

                        </div>

                        <p class="text-xs text-[#718477] mt-1">
                            Categorias de saída
                        </p>
                    </div>

                    <span class="text-xs text-[#F07878]">
                        <?= count($despesas) ?> categorias
                    </span>

                </div>

                <div>

                    <?php if (empty($despesas)): ?>

                        <p class="text-sm text-[#718477] py-8">
                            Nenhuma categoria de despesa cadastrada.
                        </p>

                    <?php endif; ?>

                    <?php foreach ($despesas as $cat):

                        $cor = corAutomatica($cat['name'], $cat['type']);
                        $icone = iconeAutomatico($cat['name'], $cat['type']);

                    ?>

                        <div class="category-row flex items-center justify-between gap-3 py-4 border-b border-white/[0.06]">

                            <div class="flex items-center gap-3 min-w-0">

                                <div
                                    class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0"
                                    style="background: <?= e($cor) ?>18; color: <?= e($cor) ?>">

                                    <i data-lucide="<?= e($icone) ?>" class="w-5 h-5"></i>

                                </div>

                                <div class="min-w-0">

                                    <h4 class="text-sm font-semibold truncate">
                                        <?= e($cat['name']) ?>
                                    </h4>

                                    <p class="text-[11px] text-[#718477] mt-1">
                                        <?= (int) $cat['total_transacoes'] ?>
                                        <?= (int) $cat['total_transacoes'] === 1 ? 'transação' : 'transações' ?>
                                    </p>

                                </div>

                            </div>

                            <div class="flex items-center gap-1 shrink-0">

                                <?php if ($cat['user_id'] === null): ?>

                                    <span class="text-[10px] text-[#718477]">
                                        Padrão
                                    </span>

                                <?php else: ?>

                                    <a
                                        href="categories.php?edit=<?= (int) $cat['id'] ?>"
                                        title="Editar categoria"
                                        class="action-button p-2 text-[#819488] hover:text-[#35E08B] hover:bg-[#35E08B]/10 rounded-lg">

                                        <i data-lucide="pencil" class="w-4 h-4"></i>

                                    </a>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Deseja realmente excluir esta categoria?')">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int) $cat['id'] ?>">

                                        <button
                                            type="submit"
                                            name="excluir"
                                            title="Excluir categoria"
                                            class="action-button p-2 text-[#819488] hover:text-red-400 hover:bg-red-500/10 rounded-lg">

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

        <footer class="text-center text-[11px] text-[#607267] mt-16 pb-6">
            MoneyFlow © <?= date('Y') ?> — Controle financeiro inteligente.
        </footer>

    </div>

</main>

<script>
    lucide.createIcons();

    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('overlay');

        sidebar.classList.toggle('open');
        overlay.classList.toggle('active');
    }
</script>

</body>
</html>
