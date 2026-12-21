
<?php
require_once 'database.php';
require_once 'auth.php';

date_default_timezone_set('America/Sao_Paulo');

$user = exigirLogin($pdo);
$userId = (int) $user['id'];

function moeda($valor) {
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

function e($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

// BALANÇO TOTAL
$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS receitas,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS despesas
    FROM transactions
    WHERE user_id = ?
");

$stmt->execute([$userId]);
$dados = $stmt->fetch();

$receitas = (float) $dados['receitas'];
$despesas = (float) $dados['despesas'];
$saldo = $receitas - $despesas;

// BALANÇO DO MÊS ATUAL
$inicioMes = date('Y-m-01');
$fimMes = date('Y-m-t');

$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS receitas,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS despesas
    FROM transactions
    WHERE user_id = ?
    AND transaction_date BETWEEN ? AND ?
");

$stmt->execute([$userId, $inicioMes, $fimMes]);
$dadosMes = $stmt->fetch();

$receitasMes = (float) $dadosMes['receitas'];
$despesasMes = (float) $dadosMes['despesas'];
$saldoMes = $receitasMes - $despesasMes;

// PERCENTUAIS
$totalMovimentado = $receitas + $despesas;

$percentualReceitas = $totalMovimentado > 0
    ? ($receitas / $totalMovimentado) * 100
    : 0;

$percentualDespesas = $totalMovimentado > 0
    ? ($despesas / $totalMovimentado) * 100
    : 0;

$totalMes = $receitasMes + $despesasMes;

$percentualReceitasMes = $totalMes > 0
    ? ($receitasMes / $totalMes) * 100
    : 0;

$percentualDespesasMes = $totalMes > 0
    ? ($despesasMes / $totalMes) * 100
    : 0;

// DISTRIBUIÇÃO FINANCEIRA
$percentualGastoSobreReceita = $receitas > 0
    ? min(($despesas / $receitas) * 100, 100)
    : 0;

$percentualRestanteSobreReceita = $receitas > 0
    ? max(($saldo / $receitas) * 100, 0)
    : 0;

// EVOLUÇÃO FINANCEIRA - ÚLTIMOS 12 MESES
$inicioHistorico = date('Y-m-01', strtotime('-11 months'));
$fimHistorico = date('Y-m-t');

// Saldo anterior ao período
$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(
            CASE
                WHEN type = 'income' THEN amount
                WHEN type = 'expense' THEN -amount
                ELSE 0
            END
        ), 0) AS saldo_anterior
    FROM transactions
    WHERE user_id = ?
    AND transaction_date < ?
");

$stmt->execute([$userId, $inicioHistorico]);
$saldoAnterior = (float) $stmt->fetchColumn();

// Movimentações agrupadas por mês
$stmt = $pdo->prepare("
    SELECT
        DATE_FORMAT(transaction_date, '%Y-%m') AS periodo,
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS receitas,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS despesas
    FROM transactions
    WHERE user_id = ?
    AND transaction_date BETWEEN ? AND ?
    GROUP BY DATE_FORMAT(transaction_date, '%Y-%m')
    ORDER BY periodo ASC
");

$stmt->execute([$userId, $inicioHistorico, $fimHistorico]);
$movimentacoesMensais = $stmt->fetchAll(PDO::FETCH_ASSOC);

$movimentacoesPorMes = [];

foreach ($movimentacoesMensais as $movimentacao) {
    $movimentacoesPorMes[$movimentacao['periodo']] = $movimentacao;
}

$nomesMeses = [
    1 => 'Jan', 2 => 'Fev', 3 => 'Mar',
    4 => 'Abr', 5 => 'Mai', 6 => 'Jun',
    7 => 'Jul', 8 => 'Ago', 9 => 'Set',
    10 => 'Out', 11 => 'Nov', 12 => 'Dez'
];

$labelsGrafico = [];
$dadosSaldo = [];
$dadosReceitas = [];
$dadosDespesas = [];

$saldoEvolucao = $saldoAnterior;

for ($i = 0; $i < 12; $i++) {
    $dataMes = new DateTime($inicioHistorico);
    $dataMes->modify("+{$i} months");

    $periodo = $dataMes->format('Y-m');
    $mesNumero = (int) $dataMes->format('n');
    $ano = $dataMes->format('Y');

    $receitaMesGrafico = isset($movimentacoesPorMes[$periodo])
        ? (float) $movimentacoesPorMes[$periodo]['receitas']
        : 0;

    $despesaMesGrafico = isset($movimentacoesPorMes[$periodo])
        ? (float) $movimentacoesPorMes[$periodo]['despesas']
        : 0;

    $saldoEvolucao += $receitaMesGrafico - $despesaMesGrafico;

    $labelsGrafico[] = $nomesMeses[$mesNumero] . '/' . $ano;
    $dadosSaldo[] = round($saldoEvolucao, 2);
    $dadosReceitas[] = round($receitaMesGrafico, 2);
    $dadosDespesas[] = round($despesaMesGrafico, 2);
}

$nomeUsuario = e($user['name']);

$inicialUsuario = mb_strtoupper(
    mb_substr($user['name'], 0, 1, 'UTF-8'),
    'UTF-8'
);

$meses = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março',
    4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
    7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro',
    10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];

$mesAtual = $meses[(int) date('n')];

$ultimoSaldoGrafico = end($dadosSaldo);
$primeiroSaldoGrafico = reset($dadosSaldo);
$variacaoHistorico = $ultimoSaldoGrafico - $primeiroSaldoGrafico;

$percentualVariacao = abs($primeiroSaldoGrafico) > 0
    ? ($variacaoHistorico / abs($primeiroSaldoGrafico)) * 100
    : null;
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#101713">

    <title>MoneyFlow | Balanço financeiro</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        dark: '#101713',
                        panel: '#19251E',
                        surface: '#202F26',
                        accent: '#35E08B',
                        accentLight: '#75F3AE',
                        muted: '#91A69A',
                        expense: '#F07878'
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

    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            color-scheme: dark;
            --page: #101713;
            --panel: #19251E;
            --green: #35E08B;
            --green-light: #75F3AE;
            --red: #F07878;
            --muted: #91A69A;
            --text: #EDF7F0;
            --line: rgba(255,255,255,.07);
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            background:
                radial-gradient(
                    ellipse at 75% -15%,
                    rgba(53,224,139,.045),
                    transparent 34rem
                ),
                var(--page);
            color: var(--text);
            font-family: 'Manrope', sans-serif;
        }

        .muted {
            color: var(--muted);
        }

        .tabular {
            font-variant-numeric: tabular-nums lining-nums;
        }

        .sidebar {
            background: #131D17;
            border-right: 1px solid var(--line);
            transition: transform .25s ease;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 13px;
            color: #91A69A;
            border-radius: 10px;
            transition: background .18s ease, color .18s ease;
        }

        .nav-link:hover {
            color: var(--text);
            background: rgba(255,255,255,.045);
        }

        .nav-link.active {
            color: var(--green-light);
            background: rgba(53,224,139,.09);
        }

        .nav-link.active i {
            color: var(--green);
        }

        .logout-link {
            color: #C18F8F;
        }

        .logout-link:hover {
            color: var(--red);
            background: rgba(240,120,120,.07);
        }

        .hero-card {
            position: relative;
            isolation: isolate;
            overflow: hidden;
            background:
                radial-gradient(
                    ellipse at 85% 15%,
                    rgba(53,224,139,.14),
                    transparent 42%
                ),
                linear-gradient(115deg, #1B3024 0%, #19271F 58%, #17221B 100%);
            border: 1px solid rgba(53,224,139,.11);
            border-radius: 26px;
        }

        .hero-card::after {
            content: "";
            position: absolute;
            z-index: -1;
            width: 280px;
            height: 200px;
            right: 5%;
            bottom: -140px;
            background: rgba(53,224,139,.13);
            filter: blur(65px);
            border-radius: 50%;
        }

        .hero-content {
            animation: enter .5s ease both;
        }

        .section-divider {
            border-top: 1px solid var(--line);
        }

        .chart-area {
            position: relative;
            width: 100%;
            height: 340px;
        }

        .chart-heading {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .chart-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .stat-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 17px 0;
            border-bottom: 1px solid var(--line);
        }

        .stat-line:last-child {
            border-bottom: 0;
        }

        .distribution-track {
            height: 8px;
            width: 100%;
            overflow: hidden;
            display: flex;
            border-radius: 999px;
            background: #29372E;
        }

        .distribution-track > div {
            height: 100%;
            transition: width .8s ease;
        }

        .month-column {
            padding: 0 20px;
        }

        .result-positive {
            color: var(--green-light);
        }

        .result-negative {
            color: #F59A9A;
        }

        button:focus-visible,
        a:focus-visible {
            outline: 2px solid var(--green);
            outline-offset: 4px;
        }

        .mobile-overlay {
            display: none;
        }

        @keyframes enter {
            from {
                opacity: 0;
                transform: translateY(8px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 767px) {
            .sidebar {
                width: 280px;
                transform: translateX(-100%);
                z-index: 60;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .mobile-overlay.open {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 50;
                background: rgba(0,0,0,.7);
                backdrop-filter: blur(3px);
            }

            body.menu-open {
                overflow: hidden;
            }

            .chart-area {
                height: 290px;
            }

            .month-column {
                padding: 0;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: .01ms !important;
                transition-duration: .01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
</head>

<body class="min-h-screen">

<div class="min-h-screen">

    <div id="mobileOverlay" class="mobile-overlay" aria-hidden="true"></div>

    <!-- SIDEBAR -->

    <aside id="sidebar" class="sidebar fixed inset-y-0 left-0 flex w-64 flex-col">

        <div class="border-b border-white/[0.06] px-6 py-6">
            <a href="index.php" class="flex items-center gap-3">

                <div class="grid h-10 w-10 place-items-center rounded-xl bg-accent text-[#092014]">
                    <i data-lucide="wallet" class="h-5 w-5"></i>
                </div>

                <div>
                    <h1 class="text-lg font-extrabold tracking-tight">MoneyFlow</h1>
                    <p class="mt-0.5 text-xs muted">Controle financeiro</p>
                </div>

            </a>
        </div>

        <div class="flex-1 px-4 py-6">

            <p class="mb-3 px-3 text-[10px] font-bold tracking-[.15em] text-[#65766A]">
                MENU PRINCIPAL
            </p>

            <nav class="space-y-1" aria-label="Menu principal">

                <a href="index.php" class="nav-link">
                    <i data-lucide="layout-dashboard" class="h-[18px] w-[18px]"></i>
                    <span class="text-sm font-semibold">Dashboard</span>
                </a>

                <a href="transactions.php" class="nav-link">
                    <i data-lucide="arrow-left-right" class="h-[18px] w-[18px]"></i>
                    <span class="text-sm font-semibold">Transações</span>
                </a>

                <a href="categories.php" class="nav-link">
                    <i data-lucide="tags" class="h-[18px] w-[18px]"></i>
                    <span class="text-sm font-semibold">Categorias</span>
                </a>

                <a href="budget.php" class="nav-link">
                    <i data-lucide="target" class="w-[18px] h-[18px]"></i>
                    Planejamento
                </a>

                <a href="reports.php" class="nav-link">
                    <i data-lucide="chart-no-axes-combined" class="h-[18px] w-[18px]"></i>
                    <span class="text-sm font-semibold">Relatórios</span>
                </a>

                <a href="balance.php" class="nav-link active" aria-current="page">
                    <i data-lucide="scale" class="h-[18px] w-[18px]"></i>
                    <span class="text-sm font-bold">Balanço</span>
                </a>

            </nav>

            <div class="my-6 border-t border-white/[0.06]"></div>

            <form method="POST" action="logout.php" class="inline">
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
<button type="submit" class="nav-link logout-link" style="background:none;border:0;cursor:pointer;">
                <i data-lucide="log-out" class="h-[18px] w-[18px]"></i>
                <span class="text-sm font-semibold">Sair da conta</span>
            </button>
</form>

        </div>

        <div class="border-t border-white/[0.06] p-5">

            <div class="flex items-center gap-3">

                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-accent/20 bg-accent/10 font-bold text-accent">
                    <?= e($inicialUsuario) ?>
                </div>

                <div class="min-w-0">
                    <p class="truncate text-sm font-bold"><?= $nomeUsuario ?></p>
                    <p class="mt-0.5 text-xs muted">Minha conta</p>
                </div>

            </div>

        </div>

    </aside>

    <!-- CONTEÚDO -->

    <main class="min-h-screen md:ml-64">

        <div class="mx-auto max-w-[1440px] px-5 py-5 sm:px-7 sm:py-7 lg:px-10 lg:py-9">

            <!-- CABEÇALHO -->

            <header class="mb-9">

                <div class="mb-7 flex items-center justify-between gap-4">

                    <div class="flex items-center gap-2 text-xs font-semibold muted">
                        <span>Financeiro</span>
                        <i data-lucide="chevron-right" class="h-3.5 w-3.5"></i>
                        <span class="text-accent">Balanço</span>
                    </div>

                    <button
                        id="menuButton"
                        type="button"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-white/10 bg-panel text-slate-200 md:hidden"
                        aria-label="Abrir menu"
                        aria-expanded="false"
                        aria-controls="sidebar"
                    >
                        <i data-lucide="menu" class="h-5 w-5"></i>
                    </button>

                </div>

                <div>
                    <p class="mb-2 text-sm font-bold text-accent">
                        Visão consolidada
                    </p>

                    <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">
                        Balanço financeiro
                    </h2>

                    <p class="mt-2 max-w-2xl text-sm leading-6 muted">
                        Uma visão clara da evolução do seu dinheiro, das entradas e das saídas.
                    </p>
                </div>

            </header>

            <!-- SALDO PRINCIPAL -->

            <section class="hero-card mb-10 p-6 sm:p-8 lg:p-9">

                <div class="hero-content relative z-10">

                    <div class="mb-7 flex flex-wrap items-center gap-3">

                        <div class="flex items-center gap-2 text-sm font-bold text-green-200">
                            <i data-lucide="wallet" class="h-[18px] w-[18px]"></i>
                            Seu patrimônio acumulado
                        </div>

                        <span class="inline-flex items-center gap-2 rounded-full bg-black/15 px-3 py-1.5 text-[11px] font-bold <?= $saldo >= 0 ? 'text-green-200' : 'text-rose-200' ?>">
                            <span class="h-1.5 w-1.5 rounded-full <?= $saldo >= 0 ? 'bg-green-400' : 'bg-rose-400' ?>"></span>
                            <?= $saldo >= 0 ? 'Saldo positivo' : 'Saldo negativo' ?>
                        </span>

                    </div>

                    <p class="mb-2 text-sm text-slate-300/75">
                        Resultado de todas as movimentações
                    </p>

                    <h3 class="tabular break-words text-4xl font-extrabold tracking-[-.05em] sm:text-5xl lg:text-[3.5rem] <?= $saldo >= 0 ? 'text-green-100' : 'text-rose-200' ?>">
                        <?= moeda($saldo) ?>
                    </h3>

                    <p class="mt-4 max-w-lg text-sm leading-6 text-slate-300/75">
                        O resultado entre tudo que entrou e tudo que saiu da sua conta.
                    </p>

                    <div class="mt-8 grid gap-6 border-t border-white/10 pt-6 sm:grid-cols-2 sm:gap-10">

                        <div>
                            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-slate-300/70">
                                <span class="h-2 w-2 rounded-full bg-green-400"></span>
                                Total de receitas
                            </div>

                            <p class="tabular text-xl font-extrabold text-green-300 sm:text-2xl">
                                <?= moeda($receitas) ?>
                            </p>
                        </div>

                        <div>
                            <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-slate-300/70">
                                <span class="h-2 w-2 rounded-full bg-rose-400"></span>
                                Total de despesas
                            </div>

                            <p class="tabular text-xl font-extrabold text-rose-300 sm:text-2xl">
                                <?= moeda($despesas) ?>
                            </p>
                        </div>

                    </div>

                </div>

            </section>

            <!-- GRÁFICO -->

            <section class="mb-12">

                <div class="mb-6 flex flex-wrap items-end justify-between gap-5">

                    <div>
                        <div class="mb-2 flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-accent shadow-[0_0_12px_rgba(53,224,139,.5)]"></span>
                            <p class="text-[11px] font-bold uppercase tracking-[.13em] text-accent">
                                Desempenho financeiro
                            </p>
                        </div>

                        <h3 class="text-xl font-extrabold tracking-tight sm:text-2xl">
                            Evolução do patrimônio
                        </h3>

                        <p class="mt-2 text-sm muted">
                            Veja como seu saldo mudou ao longo dos últimos 12 meses.
                        </p>
                    </div>

                    <div class="text-left sm:text-right">
                        <p class="text-[10px] font-bold uppercase tracking-[.13em] muted">
                            Variação no período
                        </p>

                        <p class="tabular mt-1 text-xl font-extrabold <?= $variacaoHistorico >= 0 ? 'text-green-300' : 'text-rose-300' ?>">
                            <?= $variacaoHistorico >= 0 ? '+' : '-' ?><?= moeda(abs($variacaoHistorico)) ?>
                        </p>

                        <p class="mt-1 text-[11px] muted">
                            Comparação entre o primeiro e o último mês
                        </p>
                    </div>

                </div>

                <!-- LEITURA RÁPIDA -->

                <div class="mb-5 flex flex-wrap items-center gap-x-7 gap-y-3">

                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider muted">
                            Saldo mais recente
                        </p>
                        <p class="tabular mt-1 text-base font-extrabold <?= $ultimoSaldoGrafico >= 0 ? 'text-green-300' : 'text-rose-300' ?>">
                            <?= moeda($ultimoSaldoGrafico) ?>
                        </p>
                    </div>

                    <div class="hidden h-9 w-px bg-white/10 sm:block"></div>

                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider muted">
                            Período analisado
                        </p>
                        <p class="mt-1 text-sm font-bold">
                            Últimos 12 meses
                        </p>
                    </div>

                    <div class="ml-auto flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-accent"></span>
                        <span class="text-xs font-semibold muted">Saldo acumulado</span>
                    </div>

                </div>

                <!-- ÁREA DO GRÁFICO SEM CARD -->

                <div class="chart-area">
                    <canvas
                        id="balanceChart"
                        role="img"
                        aria-label="Evolução do saldo acumulado nos últimos 12 meses"
                    ></canvas>
                </div>

                <div class="mt-4 flex items-start gap-2 text-xs leading-5 muted">
                    <i data-lucide="mouse-pointer-2" class="mt-0.5 h-4 w-4 shrink-0 text-accent"></i>
                    <p>
                        Passe o cursor sobre a linha ou toque em um ponto do gráfico para consultar o saldo, as receitas e as despesas daquele mês.
                    </p>
                </div>

            </section>

            <!-- RESUMO DE RECEITAS E DESPESAS -->

            <section class="section-divider mb-11 pt-7">

                <div class="mb-5">
                    <p class="mb-1 text-[11px] font-bold uppercase tracking-[.13em] text-accent">
                        Resumo acumulado
                    </p>

                    <h3 class="text-lg font-extrabold">
                        Entradas e saídas
                    </h3>

                    <p class="mt-1 text-sm muted">
                        Entenda a participação de cada movimentação no seu financeiro.
                    </p>
                </div>

                <div class="grid gap-8 md:grid-cols-2">

                    <!-- RECEITAS -->

                    <div>

                        <div class="mb-4 flex items-center justify-between gap-4">

                            <div class="flex items-center gap-3">
                                <div class="grid h-9 w-9 place-items-center rounded-xl bg-green-400/10 text-green-300">
                                    <i data-lucide="trending-up" class="h-[18px] w-[18px]"></i>
                                </div>

                                <div>
                                    <p class="text-sm font-bold">Receitas</p>
                                    <p class="text-xs muted">Dinheiro que entrou</p>
                                </div>
                            </div>

                            <p class="tabular text-lg font-extrabold text-green-300">
                                <?= moeda($receitas) ?>
                            </p>

                        </div>

                        <div class="h-1.5 overflow-hidden rounded-full bg-white/[0.06]">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-green-600 to-green-300"
                                style="width: <?= $percentualReceitas ?>%"
                            ></div>
                        </div>

                        <p class="mt-2 text-xs muted">
                            <?= number_format($percentualReceitas, 1, ',', '.') ?>% do total movimentado
                        </p>

                    </div>

                    <!-- DESPESAS -->

                    <div>

                        <div class="mb-4 flex items-center justify-between gap-4">

                            <div class="flex items-center gap-3">
                                <div class="grid h-9 w-9 place-items-center rounded-xl bg-rose-400/10 text-rose-300">
                                    <i data-lucide="trending-down" class="h-[18px] w-[18px]"></i>
                                </div>

                                <div>
                                    <p class="text-sm font-bold">Despesas</p>
                                    <p class="text-xs muted">Dinheiro que saiu</p>
                                </div>
                            </div>

                            <p class="tabular text-lg font-extrabold text-rose-300">
                                <?= moeda($despesas) ?>
                            </p>

                        </div>

                        <div class="h-1.5 overflow-hidden rounded-full bg-white/[0.06]">
                            <div
                                class="h-full rounded-full bg-gradient-to-r from-red-700 to-rose-400"
                                style="width: <?= $percentualDespesas ?>%"
                            ></div>
                        </div>

                        <p class="mt-2 text-xs muted">
                            <?= number_format($percentualDespesas, 1, ',', '.') ?>% do total movimentado
                        </p>

                    </div>

                </div>

            </section>

            <!-- DISTRIBUIÇÃO FINANCEIRA -->

            <section class="section-divider mb-11 pt-7">

                <div class="mb-6">
                    <p class="mb-1 text-[11px] font-bold uppercase tracking-[.13em] text-accent">
                        Visão geral
                    </p>

                    <h3 class="text-lg font-extrabold">
                        Distribuição financeira
                    </h3>

                    <p class="mt-1 text-sm muted">
                        Como suas receitas foram divididas entre gastos e saldo restante.
                    </p>
                </div>

                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">

                    <div>
                        <p class="text-xs font-semibold muted">Total recebido</p>
                        <p class="tabular mt-1 text-xl font-extrabold">
                            <?= moeda($receitas) ?>
                        </p>
                    </div>

                    <span class="text-xs font-semibold muted">
                        100% das receitas
                    </span>

                </div>

                <div class="distribution-track">
                    <div
                        class="bg-gradient-to-r from-red-700 to-rose-400"
                        style="width: <?= $percentualGastoSobreReceita ?>%"
                    ></div>

                    <div
                        class="bg-gradient-to-r from-green-600 to-green-300"
                        style="width: <?= $percentualRestanteSobreReceita ?>%"
                    ></div>
                </div>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">

                    <div class="flex items-start gap-3">
                        <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-rose-400"></span>

                        <div>
                            <p class="text-xs font-semibold muted">Dinheiro gasto</p>
                            <p class="tabular mt-1 font-bold text-rose-300">
                                <?= moeda($despesas) ?>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-green-400"></span>

                        <div>
                            <p class="text-xs font-semibold muted">Dinheiro restante</p>
                            <p class="tabular mt-1 font-bold text-green-300">
                                <?= moeda($saldo) ?>
                            </p>
                        </div>
                    </div>

                </div>

                <?php if ($despesas > $receitas): ?>

                    <div class="mt-6 flex items-start gap-3 border-t border-white/[0.06] pt-5">

                        <i data-lucide="alert-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-rose-300"></i>

                        <div>
                            <p class="text-sm font-bold text-rose-200">
                                Suas despesas ultrapassaram as receitas
                            </p>

                            <p class="mt-1 text-xs leading-5 muted">
                                Você gastou <?= moeda($despesas - $receitas) ?> a mais do que recebeu.
                            </p>
                        </div>

                    </div>

                <?php elseif ($receitas > 0): ?>

                    <div class="mt-6 flex items-start gap-3 border-t border-white/[0.06] pt-5">

                        <i data-lucide="check-circle-2" class="mt-0.5 h-5 w-5 shrink-0 text-green-300"></i>

                        <div>
                            <p class="text-sm font-bold text-green-200">
                                Suas receitas estão acima das despesas
                            </p>

                            <p class="mt-1 text-xs leading-5 muted">
                                Você mantém <?= moeda($saldo) ?> de saldo positivo.
                            </p>
                        </div>

                    </div>

                <?php else: ?>

                    <p class="mt-5 text-sm leading-6 muted">
                        Registre suas receitas para visualizar a distribuição do seu dinheiro.
                    </p>

                <?php endif; ?>

            </section>

            <!-- BALANÇO DO MÊS -->

            <section class="section-divider pt-7">

                <div class="mb-6 flex flex-wrap items-center justify-between gap-4">

                    <div>
                        <p class="mb-1 text-[11px] font-bold uppercase tracking-[.13em] text-accent">
                            Acompanhamento mensal
                        </p>

                        <h3 class="text-lg font-extrabold">
                            Balanço do mês
                        </h3>

                        <p class="mt-1 text-sm muted">
                            <?= e($mesAtual . ' de ' . date('Y')) ?>
                        </p>
                    </div>

                    <div class="inline-flex items-center gap-2 rounded-full bg-white/[0.035] px-3 py-2 text-xs font-bold <?= $saldoMes >= 0 ? 'text-green-300' : 'text-rose-300' ?>">

                        <span class="h-1.5 w-1.5 rounded-full <?= $saldoMes >= 0 ? 'bg-green-400' : 'bg-rose-400' ?>"></span>

                        <?= $saldoMes >= 0 ? 'Resultado positivo' : 'Resultado negativo' ?>

                    </div>

                </div>

                <div class="grid gap-6 sm:grid-cols-3">

                    <div class="month-column border-b border-white/[0.06] pb-5 sm:border-b-0 sm:border-r sm:pb-0">

                        <div class="mb-3 flex items-center gap-2 text-xs font-semibold muted">
                            <i data-lucide="plus-circle" class="h-4 w-4 text-green-400"></i>
                            Receitas
                        </div>

                        <p class="tabular text-xl font-extrabold tracking-tight text-green-300">
                            <?= moeda($receitasMes) ?>
                        </p>

                        <p class="mt-2 text-xs muted">
                            <?= number_format($percentualReceitasMes, 1, ',', '.') ?>% do movimento mensal
                        </p>

                    </div>

                    <div class="month-column border-b border-white/[0.06] pb-5 sm:border-b-0 sm:border-r sm:pb-0">

                        <div class="mb-3 flex items-center gap-2 text-xs font-semibold muted">
                            <i data-lucide="minus-circle" class="h-4 w-4 text-rose-400"></i>
                            Despesas
                        </div>

                        <p class="tabular text-xl font-extrabold tracking-tight text-rose-300">
                            <?= moeda($despesasMes) ?>
                        </p>

                        <p class="mt-2 text-xs muted">
                            <?= number_format($percentualDespesasMes, 1, ',', '.') ?>% do movimento mensal
                        </p>

                    </div>

                    <div class="month-column">

                        <div class="mb-3 flex items-center gap-2 text-xs font-semibold muted">
                            <i data-lucide="scale" class="h-4 w-4 text-slate-300"></i>
                            Saldo do mês
                        </div>

                        <p class="tabular text-xl font-extrabold tracking-tight <?= $saldoMes >= 0 ? 'text-green-300' : 'text-rose-300' ?>">
                            <?= moeda($saldoMes) ?>
                        </p>

                        <p class="mt-2 text-xs muted">
                            Resultado do período atual
                        </p>

                    </div>

                </div>

            </section>

            <footer class="py-9 text-center text-xs text-[#65766A]">
                MoneyFlow © <?= date('Y') ?> — Controle suas finanças com inteligência.
            </footer>

        </div>

    </main>

</div>

<script>
    lucide.createIcons();

    // DADOS DO PHP
    const labels = <?= json_encode($labelsGrafico, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const saldoData = <?= json_encode($dadosSaldo, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const receitasData = <?= json_encode($dadosReceitas, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const despesasData = <?= json_encode($dadosDespesas, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    const canvas = document.getElementById('balanceChart');
    const ctx = canvas.getContext('2d');

    const formatarMoeda = valor => {
        return Number(valor).toLocaleString('pt-BR', {
            style: 'currency',
            currency: 'BRL'
        });
    };

    const formatarCompacto = valor => {
        return Number(valor).toLocaleString('pt-BR', {
            notation: 'compact',
            maximumFractionDigits: 1
        });
    };

    // GRADIENTE DO GRÁFICO
    const gradientSaldo = ctx.createLinearGradient(0, 0, 0, 340);

    gradientSaldo.addColorStop(0, 'rgba(53, 224, 139, 0.22)');
    gradientSaldo.addColorStop(0.45, 'rgba(53, 224, 139, 0.07)');
    gradientSaldo.addColorStop(1, 'rgba(53, 224, 139, 0)');

    // LINHA VERTICAL DE REFERÊNCIA NO HOVER
    const crosshairPlugin = {
        id: 'crosshair',

        afterDraw(chart) {
            const tooltip = chart.tooltip;

            if (!tooltip || !tooltip.getActiveElements().length) {
                return;
            }

            const activePoint = tooltip.getActiveElements()[0];
            const x = activePoint.element.x;

            const { top, bottom } = chart.chartArea;
            const context = chart.ctx;

            context.save();
            context.beginPath();
            context.moveTo(x, top);
            context.lineTo(x, bottom);
            context.lineWidth = 1;
            context.strokeStyle = 'rgba(117, 243, 174, 0.28)';
            context.setLineDash([4, 5]);
            context.stroke();
            context.restore();
        }
    };

    new Chart(canvas, {
        type: 'line',

        plugins: [crosshairPlugin],

        data: {
            labels: labels,

            datasets: [
                {
                    label: 'Saldo acumulado',
                    data: saldoData,

                    borderColor: '#35E08B',
                    backgroundColor: gradientSaldo,

                    borderWidth: 2.7,
                    fill: true,
                    tension: 0.36,

                    cubicInterpolationMode: 'monotone',

                    pointRadius: (context) => {
                        return context.dataIndex === saldoData.length - 1 ? 4 : 0;
                    },

                    pointHoverRadius: 6,
                    pointBackgroundColor: '#75F3AE',
                    pointBorderColor: '#101713',
                    pointBorderWidth: 3,

                    pointHitRadius: 18,

                    order: 1
                }
            ]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            interaction: {
                mode: 'index',
                intersect: false
            },

            animation: {
                duration: 1000,
                easing: 'easeOutQuart'
            },

            layout: {
                padding: {
                    top: 12,
                    right: 8,
                    bottom: 0,
                    left: 0
                }
            },

            plugins: {
                legend: {
                    display: false
                },

                tooltip: {
                    enabled: true,

                    backgroundColor: '#1B2920',
                    titleColor: '#EDF7F0',
                    bodyColor: '#B7C9BC',

                    borderColor: 'rgba(117, 243, 174, .17)',
                    borderWidth: 1,

                    padding: 14,
                    cornerRadius: 12,

                    displayColors: false,

                    titleFont: {
                        family: 'Manrope',
                        size: 12,
                        weight: '700'
                    },

                    bodyFont: {
                        family: 'Manrope',
                        size: 11,
                        weight: '600'
                    },

                    callbacks: {
                        title: function(items) {
                            return items[0].label;
                        },

                        label: function(context) {
                            return 'Saldo: ' + formatarMoeda(context.parsed.y);
                        },

                        afterBody: function(items) {
                            const index = items[0].dataIndex;

                            return [
                                '',
                                'Receitas: ' + formatarMoeda(receitasData[index]),
                                'Despesas: ' + formatarMoeda(despesasData[index])
                            ];
                        }
                    }
                }
            },

            scales: {
                x: {
                    grid: {
                        display: false
                    },

                    border: {
                        display: false
                    },

                    ticks: {
                        color: '#718579',

                        font: {
                            family: 'Manrope',
                            size: 10,
                            weight: '600'
                        },

                        maxRotation: 0,
                        autoSkip: false,

                        callback: function(value, index) {
                            // Em telas pequenas, mostra os meses alternados
                            if (window.innerWidth < 480 && index % 2 !== 0) {
                                return '';
                            }

                            return labels[index];
                        }
                    }
                },

                y: {
                    border: {
                        display: false
                    },

                    grid: {
                        color: 'rgba(255,255,255,.055)',
                        drawTicks: false
                    },

                    ticks: {
                        color: '#718579',
                        padding: 12,
                        maxTicksLimit: 6,

                        font: {
                            family: 'Manrope',
                            size: 10
                        },

                        callback: function(value) {
                            return 'R$ ' + formatarCompacto(value);
                        }
                    }
                }
            }
        }
    });

    // MENU MOBILE
    const sidebar = document.getElementById('sidebar');
    const menuButton = document.getElementById('menuButton');
    const mobileOverlay = document.getElementById('mobileOverlay');

    function closeMenu() {
        sidebar.classList.remove('open');
        mobileOverlay.classList.remove('open');
        document.body.classList.remove('menu-open');

        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.setAttribute('aria-label', 'Abrir menu');
    }

    menuButton.addEventListener('click', () => {
        const isOpen = sidebar.classList.toggle('open');

        mobileOverlay.classList.toggle('open', isOpen);
        document.body.classList.toggle('menu-open', isOpen);

        menuButton.setAttribute('aria-expanded', String(isOpen));
        menuButton.setAttribute(
            'aria-label',
            isOpen ? 'Fechar menu' : 'Abrir menu'
        );
    });

    mobileOverlay.addEventListener('click', closeMenu);

    document.querySelectorAll('#sidebar a').forEach(link => {
        link.addEventListener('click', closeMenu);
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            closeMenu();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 768) {
            closeMenu();
        }
    });
</script>

</body>
</html>
