<?php
require_once 'database.php';
require_once 'auth.php';
date_default_timezone_set('America/Sao_Paulo');

$user = exigirLogin($pdo);
$userId = (int) $user['id'];

function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function moeda($value): string {
    return 'R$ ' . number_format((float) $value, 2, ',', '.');
}

$mesAtual = date('Y-m');
$mesSelecionado = $_GET['mes'] ?? $mesAtual;

if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mesSelecionado)) {
    $mesSelecionado = $mesAtual;
}

$inicioMes = $mesSelecionado . '-01';
$fimMes = date('Y-m-t', strtotime($inicioMes));
$mesAnterior = date('Y-m', strtotime($inicioMes . ' -1 month'));
$proximoMes = date('Y-m', strtotime($inicioMes . ' +1 month'));

if (class_exists('IntlDateFormatter')) {
    $formatter = new IntlDateFormatter(
        'pt_BR',
        IntlDateFormatter::LONG,
        IntlDateFormatter::NONE,
        'America/Sao_Paulo',
        IntlDateFormatter::GREGORIAN,
        'MMMM yyyy'
    );

    $mesExtenso = ucfirst($formatter->format(strtotime($inicioMes)));
} else {
    $meses = [
        1 => 'janeiro', 'fevereiro', 'março', 'abril',
        'maio', 'junho', 'julho', 'agosto',
        'setembro', 'outubro', 'novembro', 'dezembro'
    ];

    $mesExtenso = $meses[(int)date('n', strtotime($inicioMes))]
        . ' de ' . date('Y', strtotime($inicioMes));
}

$mensagem = '';
$tipoMensagem = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $categoriaId = (int) ($_POST['category_id'] ?? 0);
    $mesPost = $_POST['reference_month'] ?? $mesSelecionado;

    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mesPost)) {
        $mensagem = 'Mês informado inválido.';
        $tipoMensagem = 'error';

    } elseif ($acao === 'salvar') {
        $valorTexto = str_replace(',', '.', trim($_POST['limit_amount'] ?? ''));
        $limite = filter_var($valorTexto, FILTER_VALIDATE_FLOAT);

        $check = $pdo->prepare("
            SELECT id
            FROM categories
            WHERE id = ?
            AND type = 'expense'
            AND (user_id IS NULL OR user_id = ?)
        ");

        $check->execute([$categoriaId, $userId]);

        if (!$check->fetch() || $limite === false || $limite <= 0) {
            $mensagem = 'Escolha uma categoria de despesa e informe um limite maior que zero.';
            $tipoMensagem = 'error';

        } else {
            $stmt = $pdo->prepare("
                INSERT INTO budgets
                    (user_id, category_id, reference_month, limit_amount)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    limit_amount = VALUES(limit_amount),
                    updated_at = CURRENT_TIMESTAMP
            ");

            $stmt->execute([
                $userId,
                $categoriaId,
                $mesPost . '-01',
                $limite
            ]);

            header('Location: budget.php?mes=' . urlencode($mesPost) . '&salvo=1');
            exit;
        }

    } elseif ($acao === 'excluir') {
        $stmt = $pdo->prepare("
            DELETE FROM budgets
            WHERE user_id = ?
            AND category_id = ?
            AND reference_month = ?
        ");

        $stmt->execute([
            $userId,
            $categoriaId,
            $mesPost . '-01'
        ]);

        header('Location: budget.php?mes=' . urlencode($mesPost) . '&excluido=1');
        exit;
    }
}

if (isset($_GET['salvo'])) {
    $mensagem = 'Planejamento salvo com sucesso!';
}

if (isset($_GET['excluido'])) {
    $mensagem = 'Limite removido.';
}

$stmt = $pdo->prepare("
    SELECT id, name
    FROM categories
    WHERE type = 'expense'
    AND (user_id IS NULL OR user_id = ?)
    ORDER BY name
");

$stmt->execute([$userId]);
$categorias = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT
        b.category_id,
        b.limit_amount,
        c.name,
        c.color,
        c.icon,
        COALESCE(SUM(t.amount), 0) AS total_gasto
    FROM budgets b
    INNER JOIN categories c ON c.id = b.category_id
    LEFT JOIN transactions t
        ON t.category_id = b.category_id
        AND t.user_id = b.user_id
        AND t.type = 'expense'
        AND t.transaction_date BETWEEN ? AND ?
    WHERE b.user_id = ?
    AND b.reference_month = ?
    GROUP BY
        b.id,
        b.category_id,
        b.limit_amount,
        c.name,
        c.color,
        c.icon
    ORDER BY c.name
");

$stmt->execute([
    $inicioMes,
    $fimMes,
    $userId,
    $inicioMes
]);

$planejamentos = $stmt->fetchAll();

$totalLimites = 0.0;
$totalGastoPlanejado = 0.0;

foreach ($planejamentos as $item) {
    $totalLimites += (float) $item['limit_amount'];
    $totalGastoPlanejado += (float) $item['total_gasto'];
}

$totalRestante = $totalLimites - $totalGastoPlanejado;

$percentualGeral = $totalLimites > 0
    ? ($totalGastoPlanejado / $totalLimites) * 100
    : 0;

$percentualBarraGeral = min(100, max(0, $percentualGeral));

$primeiroNome = explode(' ', trim($user['name']))[0];
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#101713">

<title>Planejamento financeiro | MoneyFlow</title>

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

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<script src="https://unpkg.com/lucide@latest"></script>

<style>
* {
    box-sizing: border-box;
}

body {
    background: #101713;
    color: #EDF7F0;
    font-family: Manrope, sans-serif;
}

.sidebar {
    background: #101713;
    border-right: 1px solid rgba(255,255,255,.06);
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border-radius: 12px;
    color: #91A69A;
    font-size: 13px;
    font-weight: 600;
    transition: .2s;
}

.nav-link:hover,
.nav-link.active {
    background: rgba(53,224,139,.09);
    color: #35E08B;
}

.mobile-link {
    display: flex;
    align-items: center;
    gap: 7px;
    white-space: nowrap;
    padding: 10px 2px;
    margin-right: 16px;
    color: #91A69A;
    font-size: 12px;
}

.mobile-link.active {
    color: #35E08B;
    border-bottom: 2px solid #35E08B;
}

.surface {
    background: linear-gradient(
        145deg,
        rgba(25,37,30,.98),
        rgba(20,31,24,.96)
    );
    border: 1px solid rgba(255,255,255,.06);
}

.field {
    width: 100%;
    background: #101A14;
    border: 1px solid rgba(255,255,255,.1);
    border-radius: 12px;
    padding: 12px 14px;
    color: #EDF7F0;
    outline: none;
}

.field:focus {
    border-color: #35E08B;
    box-shadow: 0 0 0 3px rgba(53,224,139,.1);
}

.progress {
    height: 9px;
    border-radius: 99px;
    background: #26352B;
    overflow: hidden;
}

.progress > span {
    display: block;
    height: 100%;
    border-radius: 99px;
    transition: width .3s;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: #35E08B;
    color: #082013;
    font-weight: 800;
    border-radius: 12px;
    padding: 12px 17px;
    transition: .2s;
}

.btn:hover {
    background: #75F3AE;
}

.muted {
    color: #91A69A;
}
</style>

</head>

<body class="min-h-screen">

<aside class="sidebar fixed inset-y-0 left-0 z-30 hidden w-64 flex-col md:flex">

    <div class="border-b border-white/[.06] px-6 py-6">
        <a href="index.php" class="flex items-center gap-3">

            <div class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-green-300 to-green-600 text-dark">
                <i data-lucide="wallet" class="h-5 w-5"></i>
            </div>

            <div>
                <div class="text-lg font-extrabold">MoneyFlow</div>
                <div class="text-[10px] tracking-wider muted">CONTROLE FINANCEIRO</div>
            </div>

        </a>
    </div>

    <div class="flex-1 px-4 py-7">

        <p class="mb-4 px-3 text-[10px] font-bold uppercase tracking-[.18em] text-slate-500">
            Menu principal
        </p>

        <nav class="space-y-1">

            <a href="index.php" class="nav-link">
                <i data-lucide="layout-dashboard" class="h-5 w-5"></i>
                Dashboard
            </a>

            <a href="transactions.php" class="nav-link">
                <i data-lucide="arrow-left-right" class="h-5 w-5"></i>
                Transações
            </a>

            <a href="categories.php" class="nav-link">
                <i data-lucide="tags" class="h-5 w-5"></i>
                Categorias
            </a>

            <a href="budget.php" class="nav-link active">
                <i data-lucide="target" class="h-5 w-5"></i>
                Planejamento
            </a>

            <a href="reports.php" class="nav-link">
                <i data-lucide="chart-no-axes-combined" class="h-5 w-5"></i>
                Relatórios
            </a>

            <a href="balance.php" class="nav-link">
                <i data-lucide="scale" class="h-5 w-5"></i>
                Balanço
            </a>

        </nav>
    </div>

    <div class="border-t border-white/[.06] p-5">

        <div class="flex items-center gap-3">

            <div class="grid h-10 w-10 place-items-center rounded-full bg-accent/10 font-bold text-accent">
                <?= e(mb_strtoupper(mb_substr($user['name'], 0, 1, 'UTF-8'), 'UTF-8')) ?>
            </div>

            <div class="min-w-0">
                <p class="truncate text-sm font-bold"><?= e($user['name']) ?></p>
                <p class="text-xs muted">Minha conta</p>
            </div>

            <form method="POST" action="logout.php" class="inline">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<button type="submit" class="ml-auto text-rose-300" title="Sair" style="background:none;border:0;cursor:pointer;">
                <i data-lucide="log-out" class="h-4 w-4"></i>
            </button>
</form>

        </div>

    </div>

</aside>

<main class="min-h-screen px-4 pb-10 pt-5 sm:px-7 md:ml-64 md:px-9 md:pt-9 xl:px-12">

<div class="mx-auto max-w-7xl">

    <div class="mb-7 flex items-center justify-between md:hidden">

        <a href="index.php" class="flex items-center gap-2 font-extrabold">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-accent text-dark">
                <i data-lucide="wallet"></i>
            </span>
            MoneyFlow
        </a>

        <form method="POST" action="logout.php" class="inline">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<button type="submit" class="text-rose-300" style="background:none;border:0;cursor:pointer;">
            <i data-lucide="log-out"></i>
        </button>
</form>

    </div>

    <nav class="mb-8 flex gap-1 overflow-x-auto border-b border-white/[.07] md:hidden">

        <a class="mobile-link" href="index.php">
            <i data-lucide="layout-dashboard" class="h-4 w-4"></i>
            Dashboard
        </a>

        <a class="mobile-link" href="transactions.php">
            <i data-lucide="arrow-left-right" class="h-4 w-4"></i>
            Transações
        </a>

        <a class="mobile-link" href="categories.php">
            <i data-lucide="tags" class="h-4 w-4"></i>
            Categorias
        </a>

        <a class="mobile-link active" href="budget.php">
            <i data-lucide="target" class="h-4 w-4"></i>
            Planejamento
        </a>

        <a class="mobile-link" href="reports.php">
            <i data-lucide="chart-no-axes-combined" class="h-4 w-4"></i>
            Relatórios
        </a>

        <a class="mobile-link" href="balance.php">
            <i data-lucide="scale" class="h-4 w-4"></i>
            Balanço
        </a>

    </nav>

    <header class="mb-8 flex flex-col justify-between gap-5 sm:flex-row sm:items-end">

        <div>
            <p class="mb-2 text-xs font-extrabold uppercase tracking-[.18em] text-accent">
                Organize seus gastos
            </p>

            <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">
                Planejamento financeiro
            </h1>

            <p class="mt-2 max-w-2xl text-sm leading-6 muted">
                Defina limites para cada categoria e acompanhe seu orçamento ao longo do mês.
            </p>
        </div>

        <div class="text-sm muted">
            Olá, <span class="font-bold text-white"><?= e($primeiroNome) ?></span> 👋
        </div>

    </header>

    <?php if ($mensagem): ?>

        <div class="mb-6 rounded-xl border px-4 py-3 text-sm <?= $tipoMensagem === 'error' ? 'border-rose-400/20 bg-rose-400/10 text-rose-200' : 'border-accent/20 bg-accent/10 text-accentLight' ?>">
            <?= e($mensagem) ?>
        </div>

    <?php endif; ?>

    <section class="surface mb-6 flex flex-col justify-between gap-4 rounded-2xl p-5 sm:flex-row sm:items-center">

        <div>
            <p class="text-xs font-bold uppercase tracking-wider muted">
                Mês de referência
            </p>

            <h2 class="mt-1 text-xl font-extrabold capitalize">
                <?= e($mesExtenso) ?>
            </h2>
        </div>

        <div class="flex items-center gap-2">

            <a href="?mes=<?= e($mesAnterior) ?>"
               class="rounded-xl border border-white/10 p-3 text-muted hover:text-accent"
               aria-label="Mês anterior">
                <i data-lucide="chevron-left" class="h-5 w-5"></i>
            </a>

            <form method="get">
                <input
                    type="month"
                    name="mes"
                    value="<?= e($mesSelecionado) ?>"
                    class="field min-w-0"
                >
            </form>

            <a href="?mes=<?= e($proximoMes) ?>"
               class="rounded-xl border border-white/10 p-3 text-muted hover:text-accent"
               aria-label="Próximo mês">
                <i data-lucide="chevron-right" class="h-5 w-5"></i>
            </a>

        </div>

    </section>

    <section class="mb-7 grid gap-4 sm:grid-cols-3">

        <div class="surface rounded-2xl p-5">

            <div class="mb-3 flex items-center justify-between">
                <span class="text-sm muted">Limites definidos</span>

                <span class="grid h-9 w-9 place-items-center rounded-xl bg-accent/10 text-accent">
                    <i data-lucide="wallet" class="h-5 w-5"></i>
                </span>
            </div>

            <p class="text-2xl font-extrabold">
                <?= moeda($totalLimites) ?>
            </p>

            <p class="mt-1 text-xs muted">
                <?= count($planejamentos) ?> categoria(s) planejada(s)
            </p>

        </div>

        <div class="surface rounded-2xl p-5">

            <div class="mb-3 flex items-center justify-between">
                <span class="text-sm muted">Total utilizado</span>

                <span class="grid h-9 w-9 place-items-center rounded-xl bg-sky-400/10 text-sky-300">
                    <i data-lucide="chart-no-axes-column-increasing" class="h-5 w-5"></i>
                </span>
            </div>

            <p class="text-2xl font-extrabold">
                <?= moeda($totalGastoPlanejado) ?>
            </p>

            <p class="mt-1 text-xs muted">
                <?= number_format($percentualGeral, 1, ',', '.') ?>% dos limites
            </p>

        </div>

        <div class="surface rounded-2xl p-5">

            <div class="mb-3 flex items-center justify-between">
                <span class="text-sm muted">Saldo dos limites</span>

                <span class="grid h-9 w-9 place-items-center rounded-xl <?= $totalRestante < 0 ? 'bg-rose-400/10 text-rose-300' : 'bg-accent/10 text-accent' ?>">
                    <i data-lucide="piggy-bank" class="h-5 w-5"></i>
                </span>
            </div>

            <p class="text-2xl font-extrabold <?= $totalRestante < 0 ? 'text-rose-300' : 'text-accentLight' ?>">
                <?= moeda($totalRestante) ?>
            </p>

            <p class="mt-1 text-xs muted">
                <?= $totalRestante < 0 ? 'Você ultrapassou os limites somados.' : 'Valor ainda disponível nos limites.' ?>
            </p>

        </div>

    </section>

    <section class="mb-7 grid gap-6 lg:grid-cols-[minmax(0,1.35fr)_minmax(300px,.65fr)]">

        <div class="surface rounded-2xl p-5 sm:p-6">

            <div class="mb-5 flex items-center justify-between gap-3">

                <div>
                    <h2 class="text-lg font-extrabold">
                        Acompanhamento por categoria
                    </h2>

                    <p class="mt-1 text-xs muted">
                        O gasto é calculado pelas despesas registradas no mês.
                    </p>
                </div>

                <i data-lucide="chart-pie" class="h-6 w-6 text-accent"></i>

            </div>

            <?php if (!$planejamentos): ?>

                <div class="rounded-xl border border-dashed border-white/10 px-5 py-10 text-center">

                    <i data-lucide="target" class="mx-auto mb-3 h-9 w-9 text-accent"></i>

                    <p class="font-bold">
                        Nenhum limite definido neste mês
                    </p>

                    <p class="mt-1 text-sm muted">
                        Cadastre um limite para começar a acompanhar seus gastos.
                    </p>

                </div>

            <?php else: ?>

                <div class="space-y-6">

                    <?php foreach ($planejamentos as $item):

                        $limite = (float) $item['limit_amount'];
                        $gasto = (float) $item['total_gasto'];

                        $percentual = $limite > 0
                            ? ($gasto / $limite) * 100
                            : 0;

                        $barra = min(100, max(0, $percentual));

                        $estourado = $percentual > 100;
                        $alerta = $percentual >= 80;

                        $cor = $estourado
                            ? '#F07878'
                            : ($alerta ? '#FBBF24' : '#35E08B');

                    ?>

                        <article>

                            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">

                                <div class="flex items-center gap-3">

                                    <span
                                        class="grid h-10 w-10 place-items-center rounded-xl"
                                        style="background:<?= e($item['color'] ?: '#35E08B') ?>20;color:<?= e($item['color'] ?: '#35E08B') ?>"
                                    >
                                        <i
                                            data-lucide="<?= e($item['icon'] ?: 'tag') ?>"
                                            class="h-5 w-5"
                                        ></i>
                                    </span>

                                    <div>
                                        <h3 class="text-sm font-bold">
                                            <?= e($item['name']) ?>
                                        </h3>

                                        <p class="text-xs muted">
                                            <?= moeda($gasto) ?> de <?= moeda($limite) ?>
                                        </p>
                                    </div>

                                </div>

                                <div class="text-right">

                                    <p class="text-sm font-extrabold" style="color:<?= $cor ?>">
                                        <?= number_format($percentual, 1, ',', '.') ?>%
                                    </p>

                                    <p class="text-[11px] muted">
                                        <?= $estourado
                                            ? 'Limite ultrapassado'
                                            : ($alerta ? 'Próximo do limite' : 'Dentro do planejado') ?>
                                    </p>

                                </div>

                            </div>

                            <div class="progress">
                                <span style="width:<?= $barra ?>%;background:<?= $cor ?>"></span>
                            </div>

                            <div class="mt-2 flex items-center justify-between gap-3">

                                <span class="text-xs <?= $alerta ? ($estourado ? 'text-rose-300' : 'text-amber-300') : 'muted' ?>">

                                    <?= $estourado
                                        ? 'Você passou ' . moeda($gasto - $limite) . ' do limite.'
                                        : ($alerta
                                            ? 'Atenção: você já utilizou boa parte do limite.'
                                            : 'Restam ' . moeda($limite - $gasto) . '.') ?>

                                </span>

                                <form
                                    method="post"
                                    onsubmit="return confirm('Remover este limite do planejamento?')"
                                >
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                                    <input type="hidden" name="acao" value="excluir">

                                    <input
                                        type="hidden"
                                        name="category_id"
                                        value="<?= (int) $item['category_id'] ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="reference_month"
                                        value="<?= e($mesSelecionado) ?>"
                                    >

                                    <button
                                        class="text-xs font-bold text-muted transition hover:text-rose-300"
                                        title="Remover limite"
                                    >
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                    </button>

                                </form>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

        <div class="surface h-fit rounded-2xl p-5 sm:p-6">

            <div class="mb-5">

                <span class="mb-3 grid h-11 w-11 place-items-center rounded-xl bg-accent/10 text-accent">
                    <i data-lucide="plus" class="h-5 w-5"></i>
                </span>

                <h2 class="text-lg font-extrabold">
                    Definir limite
                </h2>

                <p class="mt-1 text-xs leading-5 muted">
                    Escolha uma categoria de despesa e informe quanto pretende gastar neste mês.
                </p>

            </div>

            <form method="post" class="space-y-4">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                <input type="hidden" name="acao" value="salvar">

                <input
                    type="hidden"
                    name="reference_month"
                    value="<?= e($mesSelecionado) ?>"
                >

                <div>

                    <label
                        class="mb-2 block text-xs font-bold muted"
                        for="category_id"
                    >
                        Categoria
                    </label>

                    <select
                        class="field"
                        id="category_id"
                        name="category_id"
                        required
                    >

                        <option value="">
                            Selecione uma categoria
                        </option>

                        <?php foreach ($categorias as $categoria): ?>

                            <option value="<?= (int) $categoria['id'] ?>">
                                <?= e($categoria['name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div>

                    <label
                        class="mb-2 block text-xs font-bold muted"
                        for="limit_amount"
                    >
                        Limite mensal (R$)
                    </label>

                    <input
                        class="field"
                        id="limit_amount"
                        name="limit_amount"
                        type="number"
                        min="0.01"
                        step="0.01"
                        placeholder="Ex.: 600,00"
                        required
                    >

                </div>

                <button class="btn w-full" type="submit">

                    <i data-lucide="save" class="h-4 w-4"></i>

                    Salvar planejamento

                </button>

                <p class="text-[11px] leading-5 muted">
                    Se já existir um limite para essa categoria e mês, ele será atualizado.
                </p>

            </form>

        </div>

    </section>

    <div class="rounded-2xl border border-accent/15 bg-accent/[.06] p-4 sm:p-5">

        <div class="flex gap-3">

            <i data-lucide="lightbulb" class="mt-0.5 h-5 w-5 shrink-0 text-accent"></i>

            <div>

                <p class="text-sm font-bold text-accentLight">
                    Como os alertas funcionam?
                </p>

                <p class="mt-1 text-xs leading-5 muted">
                    Ao atingir 80% do limite, a categoria recebe um aviso de atenção.
                    Acima de 100%, o sistema sinaliza que o orçamento foi ultrapassado.
                    Os valores são atualizados automaticamente conforme você cadastra
                    ou altera suas despesas.
                </p>

            </div>

        </div>

    </div>

    <footer class="mt-10 text-center text-xs muted">
        MoneyFlow · Seu dinheiro sob controle.
    </footer>

</div>

</main>

<script>
lucide.createIcons();
</script>

</body>
</html>