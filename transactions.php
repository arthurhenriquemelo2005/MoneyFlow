
<?php
session_start();
require_once 'database.php';

date_default_timezone_set('America/Sao_Paulo');

// Identificar usuário Arthur temporariamente
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute(['arthur@bjj.com']);
$user = $stmt->fetch();

if (!$user) {
    die('Usuário não encontrado. Confira o cadastro.');
}

$userId = (int) $user['id'];

$mensagem = '';
$erro = '';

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

// Buscar categorias
$stmt = $pdo->prepare("
    SELECT id, name, type
    FROM categories
    WHERE user_id IS NULL OR user_id = ?
    ORDER BY name
");
$stmt->execute([$userId]);
$categories = $stmt->fetchAll();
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

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Movimentações | MoneyFlow</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Configuração do tema -->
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

    <!-- Fonte -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Ícones -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        input, select, textarea {
            color-scheme: dark;
        }

        .custom-input {
            background: #0b1120;
            border: 1px solid #334155;
            transition: all .2s;
        }

        .custom-input:focus {
            outline: none;
            border-color: #22c55e;
            box-shadow: 0 0 0 3px rgba(34,197,94,.10);
        }

        .transaction-row:hover {
            background: rgba(255,255,255,.025);
        }

        select option {
            background: #151f32;
            color: white;
        }

        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }

        ::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 10px;
        }
    </style>
</head>

<body class="bg-dark text-slate-100 min-h-screen">

    <main class="max-w-7xl mx-auto px-5 py-10">

        <!-- CABEÇALHO -->
        <header class="flex flex-col md:flex-row md:items-center md:justify-between gap-5 mb-10">

            <div>
                <div class="flex items-center gap-2 text-xs font-bold tracking-widest text-accent mb-3">
                    <span class="w-2 h-2 bg-accent rounded-full"></span>
                    MONEYFLOW / FINANÇAS
                </div>

                <h1 class="text-3xl font-extrabold tracking-tight">
                    Movimentações
                </h1>

                <p class="text-muted text-sm mt-2">
                    Gerencie suas receitas e despesas.
                </p>
            </div>

            <a href="index.php"
               class="inline-flex items-center gap-2 text-sm font-semibold text-accent hover:text-green-300 transition">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Voltar ao painel
            </a>

        </header>

        <!-- ALERTAS -->
        <?php if ($mensagem): ?>
            <div class="flex items-center gap-3 p-4 mb-6 rounded-xl bg-green-500/10 border border-green-500/20 text-green-400 text-sm">
                <i data-lucide="check-circle" class="w-5 h-5"></i>
                <?= e($mensagem) ?>
            </div>
        <?php endif; ?>

        <?php if ($erro): ?>
            <div class="flex items-center gap-3 p-4 mb-6 rounded-xl bg-red-500/10 border border-red-500/20 text-red-400 text-sm">
                <i data-lucide="alert-circle" class="w-5 h-5"></i>
                <?= e($erro) ?>
            </div>
        <?php endif; ?>

        <!-- FORMULÁRIO -->
        <section class="bg-panel border border-slate-700/60 rounded-2xl p-6 md:p-8 mb-8 shadow-xl shadow-black/10">

            <div class="flex items-center justify-between mb-8">

                <div>
                    <span class="text-accent text-[10px] font-extrabold tracking-widest">
                        NOVA OPERAÇÃO
                    </span>

                    <h2 class="text-xl font-bold mt-2">
                        Adicionar movimentação
                    </h2>

                    <p class="text-muted text-xs mt-2">
                        Informe os dados da sua receita ou despesa.
                    </p>
                </div>

                <div class="w-12 h-12 rounded-xl bg-green-500/10 text-accent flex items-center justify-center">
                    <i data-lucide="plus" class="w-6 h-6"></i>
                </div>

            </div>

            <form method="POST">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    <!-- DESCRIÇÃO -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-2">
                            Descrição
                        </label>

                        <input
                            type="text"
                            name="description"
                            maxlength="255"
                            placeholder="Ex: Salário, mercado, aluguel..."
                            required
                            class="custom-input w-full rounded-xl px-4 py-3 text-sm placeholder-slate-600"
                        >
                    </div>

                    <!-- VALOR -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-2">
                            Valor da movimentação
                        </label>

                        <div class="flex">
                            <span class="bg-slate-800 border border-slate-700 border-r-0 rounded-l-xl px-4 flex items-center text-accent text-sm font-bold">
                                R$
                            </span>

                            <input
                                type="text"
                                name="amount"
                                placeholder="0,00"
                                inputmode="decimal"
                                required
                                class="custom-input w-full rounded-r-xl px-4 py-3 text-sm placeholder-slate-600"
                            >
                        </div>
                    </div>

                    <!-- TIPO -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-2">
                            Tipo de movimentação
                        </label>

                        <select
                            name="type"
                            id="type"
                            required
                            class="custom-input w-full rounded-xl px-4 py-3 text-sm"
                        >
                            <option value="expense" selected>Despesa</option>
                            <option value="income">Receita</option>
                        </select>
                    </div>

                    <!-- CATEGORIA -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-2">
                            Categoria
                        </label>

                        <select
                            name="category_id"
                            id="category"
                            required
                            class="custom-input w-full rounded-xl px-4 py-3 text-sm"
                        >
                            <option value="">Selecione uma categoria</option>

                            <?php foreach ($categories as $category): ?>
                                <option
                                    value="<?= (int) $category['id'] ?>"
                                    data-type="<?= e($category['type']) ?>"
                                    <?= $category['type'] === 'expense' ? '' : 'hidden' ?>
                                >
                                    <?= e($category['name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <!-- DATA -->
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-2">
                            Data
                        </label>

                        <input
                            type="date"
                            name="transaction_date"
                            value="<?= date('Y-m-d') ?>"
                            required
                            class="custom-input w-full rounded-xl px-4 py-3 text-sm"
                        >
                    </div>

                    <!-- OBSERVAÇÕES -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-300 mb-2">
                            Observações
                        </label>

                        <textarea
                            name="notes"
                            rows="3"
                            placeholder="Adicione alguma informação sobre essa movimentação..."
                            class="custom-input w-full rounded-xl px-4 py-3 text-sm placeholder-slate-600 resize-y"
                        ></textarea>
                    </div>

                </div>

                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-5 mt-8 pt-6 border-t border-slate-700/60">

                    <span class="flex items-center gap-2 text-xs text-muted">
                        <span class="w-2 h-2 rounded-full bg-accent"></span>
                        Dados salvos diretamente no banco de dados.
                    </span>

                    <button
                        type="submit"
                        class="flex items-center justify-center gap-3 bg-accent hover:bg-green-500 text-green-950 font-bold text-sm px-6 py-3.5 rounded-xl transition hover:-translate-y-0.5 shadow-lg shadow-green-500/10"
                    >
                        Salvar movimentação
                        <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </button>

                </div>

            </form>

        </section>

        <!-- HISTÓRICO -->
        <section class="bg-panel border border-slate-700/60 rounded-2xl p-6 md:p-8 shadow-xl shadow-black/10">

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-7">

                <div>
                    <span class="text-accent text-[10px] font-extrabold tracking-widest">
                        SEU HISTÓRICO
                    </span>

                    <h2 class="text-xl font-bold mt-2">
                        Últimas movimentações
                    </h2>

                    <p class="text-muted text-xs mt-2">
                        Acompanhe seus lançamentos financeiros.
                    </p>
                </div>

                <span class="bg-slate-800 border border-slate-700 rounded-lg px-3 py-2 text-xs text-slate-400">
                    <?= count($transactions) ?> registros
                </span>

            </div>

            <?php if (count($transactions) > 0): ?>

                <div class="overflow-x-auto">

                    <table class="w-full min-w-[700px] text-left">

                        <thead>
                            <tr class="border-b border-slate-700 text-[10px] uppercase tracking-wider text-muted">
                                <th class="pb-4 font-bold">Descrição</th>
                                <th class="pb-4 font-bold">Categoria</th>
                                <th class="pb-4 font-bold">Data</th>
                                <th class="pb-4 font-bold">Tipo</th>
                                <th class="pb-4 font-bold text-right">Valor</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($transactions as $item): ?>

                                <tr class="transaction-row border-b border-slate-700/50 last:border-0 transition">

                                    <!-- DESCRIÇÃO -->
                                    <td class="py-5">

                                        <div class="flex items-center gap-3">

                                            <div class="w-10 h-10 rounded-xl flex items-center justify-center
                                                <?= $item['type'] === 'income' ? 'bg-green-500/10 text-green-400' : 'bg-rose-500/10 text-rose-400' ?>">

                                                <i data-lucide="<?= $item['type'] === 'income' ? 'trending-up' : 'trending-down' ?>" class="w-5 h-5"></i>

                                            </div>

                                            <div>
                                                <p class="text-sm font-semibold text-slate-100">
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
                                    <td class="py-5 text-sm text-slate-400">
                                        <?= e($item['category_name'] ?? 'Sem categoria') ?>
                                    </td>

                                    <!-- DATA -->
                                    <td class="py-5 text-sm text-slate-400">
                                        <?= date('d/m/Y', strtotime($item['transaction_date'])) ?>
                                    </td>

                                    <!-- TIPO -->
                                    <td class="py-5">

                                        <?php if ($item['type'] === 'income'): ?>

                                            <span class="inline-flex items-center px-3 py-1.5 rounded-full bg-green-500/10 text-green-400 text-[10px] font-bold">
                                                Receita
                                            </span>

                                        <?php else: ?>

                                            <span class="inline-flex items-center px-3 py-1.5 rounded-full bg-rose-500/10 text-rose-400 text-[10px] font-bold">
                                                Despesa
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <!-- VALOR -->
                                    <td class="py-5 text-right">

                                        <strong class="text-sm <?= $item['type'] === 'income' ? 'text-green-400' : 'text-rose-400' ?>">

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

                    <div class="w-16 h-16 mx-auto rounded-2xl bg-green-500/10 text-accent flex items-center justify-center mb-5">
                        <i data-lucide="receipt" class="w-8 h-8"></i>
                    </div>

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
        <footer class="text-center text-slate-600 text-xs mt-8">
            MoneyFlow © <?= date('Y') ?> — Controle financeiro simplificado.
        </footer>

    </main>

    <!-- FILTRAR CATEGORIAS -->
    <script>
        const typeSelect = document.getElementById('type');
        const categorySelect = document.getElementById('category');

        function filterCategories() {
            const selectedType = typeSelect.value;

            categorySelect.value = '';

            [...categorySelect.options].forEach(option => {
                if (!option.value) return;

                option.hidden = option.dataset.type !== selectedType;
            });
        }

        typeSelect.addEventListener('change', filterCategories);
        filterCategories();

        lucide.createIcons();
    </script>

</body>
</html>
