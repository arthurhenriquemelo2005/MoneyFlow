
<?php
require_once 'database.php';
require_once 'auth.php';

date_default_timezone_set('America/Sao_Paulo');

$user = exigirLogin($pdo);
$userId = (int) $user['id'];

$mensagem = '';
$erro = '';

// Manter valores preenchidos em caso de erro
$description = '';
$amountText = '';
$type = 'expense';
$categoryId = 0;
$date = date('Y-m-d');
$notes = '';

// Cadastrar movimentação
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = trim($_POST['description'] ?? '');

    $amountText = trim($_POST['amount'] ?? '');
    $amountText = str_replace('.', '', $amountText);
    $amountText = str_replace(',', '.', $amountText);
    $amount = (float) $amountText;

    $type = $_POST['type'] ?? '';
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $date = $_POST['transaction_date'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    if (
        $description === '' ||
        $amount <= 0 ||
        !in_array($type, ['income', 'expense'], true) ||
        !$date
    ) {
        $erro = 'Preencha todos os campos corretamente.';
    } else {
        $check = $pdo->prepare("
            SELECT id FROM categories
            WHERE id = ?
            AND type = ?
            AND (user_id IS NULL OR user_id = ?)
        ");

        $check->execute([$categoryId, $type, $userId]);

        if (!$check->fetch()) {
            $erro = 'Selecione uma categoria válida.';
        } else {
            $insert = $pdo->prepare("
                INSERT INTO transactions
                (user_id, category_id, description, amount, type, transaction_date, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $insert->execute([
                $userId,
                $categoryId,
                $description,
                $amount,
                $type,
                $date,
                $notes ?: null
            ]);

            header('Location: transactions.php?sucesso=1');
            exit;
        }
    }
}

if (isset($_GET['sucesso'])) {
    $mensagem = 'Movimentação cadastrada com sucesso!';
}

// Buscar categorias disponíveis
$stmt = $pdo->prepare("
    SELECT id, name, type
    FROM categories
    WHERE user_id IS NULL OR user_id = ?
    ORDER BY name
");
$stmt->execute([$userId]);
$categories = $stmt->fetchAll();

// Buscar movimentações do usuário
$stmt = $pdo->prepare("
    SELECT
        t.*,
        c.name AS category_name,
        c.color AS category_color
    FROM transactions t
    LEFT JOIN categories c ON c.id = t.category_id
    WHERE t.user_id = ?
    ORDER BY t.transaction_date DESC, t.id DESC
");

$stmt->execute([$userId]);
$transactions = $stmt->fetchAll();

// Função de segurança para saída HTML
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Primeiro nome
$primeiroNome = explode(' ', trim($user['name']))[0];
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Transações | MoneyFlow</title>

    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        dark: '#101713',
                        panel: '#19251E',
                        panelLight: '#202F26',
                        accent: '#35E08B',
                        accentLight: '#75F3AE',
                        muted: '#91A69A',
                        danger: '#F07878'
                    },
                    fontFamily: {
                        sans: ['Manrope', 'sans-serif']
                    }
                }
            }
        }
    </script>

    <!-- Fonte -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Ícones -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background: #101713;
            color: #EDF7F0;
            font-family: 'Manrope', sans-serif;
        }

        /* MENU LATERAL */

        .sidebar {
            background: #101713;
            border-right: 1px solid rgba(255,255,255,.055);
        }

        .sidebar-link {
            color: #91A69A;
            transition: color .2s ease;
        }

        .sidebar-link:hover {
            color: #75F3AE;
        }

        .sidebar-active {
            color: #35E08B;
        }

        /* MENU MOBILE */

        .mobile-nav {
            scrollbar-width: none;
        }

        .mobile-nav::-webkit-scrollbar {
            display: none;
        }

        .mobile-nav-link {
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
            color: #91A69A;
            font-size: 12px;
            padding: 10px 0;
            margin-right: 18px;
            transition: color .2s ease;
        }

        .mobile-nav-link:hover,
        .mobile-nav-link.active {
            color: #35E08B;
        }

        .mobile-nav-link.active {
            border-bottom: 2px solid #35E08B;
        }

        /* CAMPOS */

        .custom-input {
            width: 100%;
            background: transparent;
            border: none;
            border-bottom: 1px solid rgba(255,255,255,.13);
            border-radius: 0;
            color: #EDF7F0;
            padding: 13px 2px;
            font-size: 13px;
            transition: border-color .2s ease;
        }

        .custom-input:focus {
            outline: none;
            border-color: #35E08B;
        }

        .custom-input::placeholder {
            color: #66776C;
        }

        .custom-input option {
            background: #19251E;
            color: #EDF7F0;
        }

        input[type="date"] {
            color-scheme: dark;
        }

        textarea.custom-input {
            resize: vertical;
            min-height: 90px;
        }

        /* BOTÃO */

        .primary-button {
            background: #35E08B;
            color: #101713;
            transition: all .2s ease;
        }

        .primary-button:hover {
            background: #75F3AE;
            transform: translateY(-2px);
        }

        /* HISTÓRICO */

        .transaction-row {
            transition: background .2s ease;
        }

        .transaction-row:hover {
            background: rgba(53,224,139,.035);
        }

        .section-divider {
            border-top: 1px solid rgba(255,255,255,.07);
        }

        /* ANIMAÇÃO */

        .fade-in {
            animation: fadeIn .5s ease both;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* SCROLL */

        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }

        ::-webkit-scrollbar-thumb {
            background: #35463B;
            border-radius: 10px;
        }

        @media (max-width: 640px) {
            .page-title {
                font-size: 27px;
            }
        }
    </style>
</head>

<body class="min-h-screen">

<div class="min-h-screen">

    <!-- MENU LATERAL DESKTOP -->
    <aside class="sidebar hidden md:flex w-64 flex-col fixed inset-y-0 left-0 z-40">

        <div class="px-7 py-7">

            <div class="flex items-center gap-3">

                <div class="w-9 h-9 rounded-xl bg-accent flex items-center justify-center">
                    <i data-lucide="wallet" class="w-5 h-5 text-dark"></i>
                </div>

                <div>
                    <h1 class="text-lg font-extrabold tracking-tight">
                        MoneyFlow
                    </h1>

                    <p class="text-[11px] text-muted">
                        Controle financeiro
                    </p>
                </div>

            </div>

        </div>

        <div class="px-6 pt-7 flex-1">

            <p class="text-[10px] uppercase tracking-[.18em] text-muted font-bold mb-5">
                Menu principal
            </p>

            <nav class="space-y-5">

                <a href="index.php" class="sidebar-link flex items-center gap-3 text-sm font-medium">
                    <i data-lucide="layout-dashboard" class="w-[18px] h-[18px]"></i>
                    Dashboard
                </a>

                <a href="transactions.php" class="sidebar-link sidebar-active flex items-center gap-3 text-sm font-bold">
                    <i data-lucide="arrow-left-right" class="w-[18px] h-[18px]"></i>
                    Transações
                </a>

                <a href="categories.php" class="sidebar-link flex items-center gap-3 text-sm font-medium">
                    <i data-lucide="tags" class="w-[18px] h-[18px]"></i>
                    Categorias
                </a>

                <a href="budget.php" class="sidebar-link flex items-center gap-3 text-sm font-medium">
                    <i data-lucide="target" class="w-[18px] h-[18px]"></i>
                    Planejamento
                </a>

                <a href="reports.php" class="sidebar-link flex items-center gap-3 text-sm font-medium">
                    <i data-lucide="chart-pie" class="w-[18px] h-[18px]"></i>
                    Relatórios
                </a>

                <a href="balance.php" class="sidebar-link flex items-center gap-3 text-sm font-medium">
                    <i data-lucide="wallet" class="w-[18px] h-[18px]"></i>
                    Balanço
                </a>

                <form method="POST" action="logout.php" class="inline">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<button type="submit" class="flex items-center gap-3 text-sm font-medium text-rose-300 hover:text-rose-200 transition mt-10" style="background:none;border:0;cursor:pointer;">
                    <i data-lucide="log-out" class="w-[18px] h-[18px]"></i>
                    Sair da conta
                </button>
</form>

            </nav>

        </div>

        <!-- USUÁRIO -->
        <div class="px-6 py-6 border-t border-white/[0.06]">

            <div class="flex items-center gap-3">

                <div class="w-9 h-9 rounded-full bg-accent/10 flex items-center justify-center text-accent font-bold">
                    <?= e(strtoupper(substr($user['name'], 0, 1))) ?>
                </div>

                <div class="min-w-0">
                    <p class="font-bold text-sm truncate">
                        <?= e($user['name']) ?>
                    </p>

                    <p class="text-xs text-muted">
                        Minha conta
                    </p>
                </div>

            </div>

        </div>

    </aside>

    <!-- CONTEÚDO PRINCIPAL -->
    <main class="md:ml-64 min-w-0 px-5 py-6 sm:px-8 sm:py-9 lg:px-12 lg:py-10">

        <!-- CABEÇALHO MOBILE -->
        <div class="md:hidden flex items-center justify-between mb-7">

            <div class="flex items-center gap-3">

                <div class="w-9 h-9 rounded-xl bg-accent flex items-center justify-center">
                    <i data-lucide="wallet" class="w-5 h-5 text-dark"></i>
                </div>

                <div>
                    <h1 class="font-extrabold">MoneyFlow</h1>
                    <p class="text-[10px] text-muted">Controle financeiro</p>
                </div>

            </div>

            <form method="POST" action="logout.php" class="inline">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<button type="submit" class="text-rose-300 p-2 hover:text-rose-200 transition" style="background:none;border:0;cursor:pointer;">
                <i data-lucide="log-out" class="w-5 h-5"></i>
            </button>
</form>

        </div>

        <!-- MENU MOBILE COMPLETO -->
        <nav class="md:hidden flex gap-1 overflow-x-auto mobile-nav mb-8 border-b border-white/[0.07]">

            <a href="index.php" class="mobile-nav-link">
                <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                Dashboard
            </a>

            <a href="transactions.php" class="mobile-nav-link active">
                <i data-lucide="arrow-left-right" class="w-4 h-4"></i>
                Transações
            </a>

            <a href="categories.php" class="mobile-nav-link">
                <i data-lucide="tags" class="w-4 h-4"></i>
                Categorias
            </a>

            <a href="reports.php" class="mobile-nav-link">
                <i data-lucide="chart-pie" class="w-4 h-4"></i>
                Relatórios
            </a>

            <a href="balance.php" class="mobile-nav-link">
                <i data-lucide="wallet" class="w-4 h-4"></i>
                Balanço
            </a>

        </nav>

        <!-- CABEÇALHO -->
        <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5 mb-12 fade-in">

            <div>

                <p class="text-accent text-[11px] font-bold uppercase tracking-[.18em] mb-2">
                    Gestão financeira
                </p>

                <h1 class="page-title text-3xl font-extrabold tracking-tight">
                    Transações
                </h1>

                <p class="text-muted text-sm mt-2">
                    Olá, <?= e($primeiroNome) ?>. Gerencie suas receitas e despesas.
                </p>

            </div>

            <a href="index.php" class="inline-flex items-center gap-2 text-sm font-semibold text-muted hover:text-accent transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Voltar ao dashboard
            </a>

        </header>

        <!-- ALERTAS -->
        <?php if ($mensagem): ?>

            <div class="flex items-center gap-3 py-4 mb-7 text-accent text-sm border-b border-accent/20 fade-in">
                <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0"></i>
                <?= e($mensagem) ?>
            </div>

        <?php endif; ?>

        <?php if ($erro): ?>

            <div class="flex items-center gap-3 py-4 mb-7 text-danger text-sm border-b border-danger/20 fade-in">
                <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
                <?= e($erro) ?>
            </div>

        <?php endif; ?>

        <!-- FORMULÁRIO -->
        <section class="fade-in">

            <div class="flex items-start justify-between gap-4 mb-9">

                <div>
                    <p class="text-accent text-[10px] font-extrabold tracking-[.18em]">
                        NOVA OPERAÇÃO
                    </p>

                    <h2 class="text-xl font-extrabold mt-2">
                        Adicionar movimentação
                    </h2>

                    <p class="text-muted text-xs mt-2">
                        Informe os dados da sua receita ou despesa.
                    </p>
                </div>

                <div class="text-accent">
                    <i data-lucide="plus-circle" class="w-7 h-7"></i>
                </div>

            </div>

            <form method="POST">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-8">

                    <!-- DESCRIÇÃO -->
                    <div>
                        <label for="description" class="block text-xs font-semibold text-muted mb-1">
                            Descrição
                        </label>

                        <input
                            type="text"
                            id="description"
                            name="description"
                            maxlength="255"
                            placeholder="Ex: Salário, mercado, aluguel..."
                            value="<?= e($description) ?>"
                            required
                            class="custom-input"
                        >
                    </div>

                    <!-- VALOR -->
                    <div>
                        <label for="amount" class="block text-xs font-semibold text-muted mb-1">
                            Valor da movimentação
                        </label>

                        <div class="flex items-center gap-3 border-b border-white/[0.13] focus-within:border-accent transition">

                            <span class="text-accent text-sm font-bold">
                                R$
                            </span>

                            <input
                                type="text"
                                id="amount"
                                name="amount"
                                placeholder="0,00"
                                value="<?= e($_POST['amount'] ?? '') ?>"
                                inputmode="decimal"
                                required
                                class="w-full bg-transparent border-0 outline-none py-3 text-sm text-white placeholder-[#66776C]"
                            >

                        </div>
                    </div>

                    <!-- TIPO -->
                    <div>
                        <label for="type" class="block text-xs font-semibold text-muted mb-1">
                            Tipo de movimentação
                        </label>

                        <select
                            name="type"
                            id="type"
                            required
                            class="custom-input"
                        >
                            <option value="expense" <?= $type === 'expense' ? 'selected' : '' ?>>
                                Despesa
                            </option>

                            <option value="income" <?= $type === 'income' ? 'selected' : '' ?>>
                                Receita
                            </option>
                        </select>
                    </div>

                    <!-- CATEGORIA -->
                    <div>
                        <label for="category" class="block text-xs font-semibold text-muted mb-1">
                            Categoria
                        </label>

                        <select
                            name="category_id"
                            id="category"
                            required
                            class="custom-input"
                        >
                            <option value="">Selecione uma categoria</option>

                            <?php foreach ($categories as $category): ?>

                                <option
                                    value="<?= (int) $category['id'] ?>"
                                    data-type="<?= e($category['type']) ?>"
                                    <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>
                                >
                                    <?= e($category['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <!-- DATA -->
                    <div>
                        <label for="transaction_date" class="block text-xs font-semibold text-muted mb-1">
                            Data
                        </label>

                        <input
                            type="date"
                            id="transaction_date"
                            name="transaction_date"
                            value="<?= e($date) ?>"
                            required
                            class="custom-input"
                        >
                    </div>

                    <!-- OBSERVAÇÕES -->
                    <div class="md:col-span-2">

                        <label for="notes" class="block text-xs font-semibold text-muted mb-1">
                            Observações
                        </label>

                        <textarea
                            name="notes"
                            id="notes"
                            rows="3"
                            placeholder="Adicione alguma informação sobre essa movimentação..."
                            class="custom-input"
                        ><?= e($notes) ?></textarea>

                    </div>

                </div>

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-5 mt-9 pt-6 border-t border-white/[0.07]">

                    <span class="flex items-center gap-2 text-xs text-muted">
                        <i data-lucide="shield-check" class="w-4 h-4 text-accent"></i>
                        Seus dados são vinculados à sua conta.
                    </span>

                    <button
                        type="submit"
                        class="primary-button flex items-center justify-center gap-3 font-bold text-sm px-6 py-3.5 rounded-xl"
                    >
                        Salvar movimentação
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>

                </div>

            </form>

        </section>

        <!-- HISTÓRICO -->
        <section class="section-divider mt-12 pt-9">

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">

                <div>
                    <p class="text-accent text-[10px] font-extrabold tracking-[.18em]">
                        SEU HISTÓRICO
                    </p>

                    <h2 class="text-xl font-extrabold mt-2">
                        Últimas movimentações
                    </h2>

                    <p class="text-muted text-xs mt-2">
                        Acompanhe seus lançamentos financeiros.
                    </p>
                </div>

                <span class="text-xs text-muted">
                    <?= count($transactions) ?> registros
                </span>

            </div>

            <?php if (count($transactions) > 0): ?>

                <div class="overflow-x-auto">

                    <table class="w-full min-w-[700px] text-left">

                        <thead>
                            <tr class="border-b border-white/[0.07] text-[10px] uppercase tracking-wider text-muted">
                                <th class="pb-4 font-bold">Descrição</th>
                                <th class="pb-4 font-bold">Categoria</th>
                                <th class="pb-4 font-bold">Data</th>
                                <th class="pb-4 font-bold">Tipo</th>
                                <th class="pb-4 font-bold text-right">Valor</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($transactions as $item): ?>

                                <tr class="transaction-row border-b border-white/[0.055] last:border-0">

                                    <!-- DESCRIÇÃO -->
                                    <td class="py-5">

                                        <div class="flex items-center gap-3">

                                            <div class="<?= $item['type'] === 'income' ? 'text-accent' : 'text-danger' ?>">

                                                <i
                                                    data-lucide="<?= $item['type'] === 'income' ? 'trending-up' : 'trending-down' ?>"
                                                    class="w-5 h-5"
                                                ></i>

                                            </div>

                                            <div>
                                                <p class="text-sm font-semibold text-white">
                                                    <?= e($item['description']) ?>
                                                </p>

                                                <?php if (!empty($item['notes'])): ?>

                                                    <p class="text-[11px] text-muted mt-1 max-w-[200px] truncate">
                                                        <?= e($item['notes']) ?>
                                                    </p>

                                                <?php endif; ?>
                                            </div>

                                        </div>

                                    </td>

                                    <!-- CATEGORIA -->
                                    <td class="py-5 text-sm text-muted">
                                        <?= e($item['category_name'] ?? 'Sem categoria') ?>
                                    </td>

                                    <!-- DATA -->
                                    <td class="py-5 text-sm text-muted whitespace-nowrap">
                                        <?= date('d/m/Y', strtotime($item['transaction_date'])) ?>
                                    </td>

                                    <!-- TIPO -->
                                    <td class="py-5">

                                        <?php if ($item['type'] === 'income'): ?>

                                            <span class="text-xs font-semibold text-accent">
                                                Receita
                                            </span>

                                        <?php else: ?>

                                            <span class="text-xs font-semibold text-danger">
                                                Despesa
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <!-- VALOR -->
                                    <td class="py-5 text-right">

                                        <strong class="text-sm <?= $item['type'] === 'income' ? 'text-accent' : 'text-danger' ?>">

                                            <?= $item['type'] === 'income' ? '+' : '-' ?>

                                            R$ <?= number_format((float) $item['amount'], 2, ',', '.') ?>

                                        </strong>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="py-14 text-center">

                    <i data-lucide="receipt" class="w-9 h-9 text-muted mx-auto mb-4"></i>

                    <h3 class="font-bold text-base mb-2">
                        Nenhuma movimentação ainda
                    </h3>

                    <p class="text-muted text-xs">
                        Cadastre sua primeira receita ou despesa acima.
                    </p>

                </div>

            <?php endif; ?>

        </section>

        <!-- RODAPÉ -->
        <footer class="section-divider text-center text-muted text-xs mt-10 pt-7 pb-3">
            MoneyFlow © <?= date('Y') ?> — Controle suas finanças com inteligência.
        </footer>

    </main>

</div>

<!-- SCRIPTS -->
<script>
    lucide.createIcons();

    // Filtrar categorias conforme o tipo de movimentação
    const typeSelect = document.getElementById('type');
    const categorySelect = document.getElementById('category');

    function filterCategories() {
        const selectedType = typeSelect.value;
        const selectedCategory = categorySelect.value;

        [...categorySelect.options].forEach(option => {
            if (!option.value) return;

            const corresponde = option.dataset.type === selectedType;

            option.hidden = !corresponde;
            option.disabled = !corresponde;
        });

        const opcaoSelecionada = categorySelect.selectedOptions[0];

        if (
            opcaoSelecionada &&
            opcaoSelecionada.value &&
            opcaoSelecionada.dataset.type !== selectedType
        ) {
            categorySelect.value = '';
        }
    }

    typeSelect.addEventListener('change', filterCategories);

    filterCategories();
</script>

</body>
</html>
