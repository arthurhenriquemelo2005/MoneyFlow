
<?php
require_once 'database.php';

// Buscar usuário
$email = 'arthur@bjj.com';

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    die("Usuário não encontrado.");
}

$userId = $user['id'];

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

// Percentuais mensais
$totalMes = $receitasMes + $despesasMes;

$percentualReceitasMes = $totalMes > 0
    ? ($receitasMes / $totalMes) * 100
    : 0;

$percentualDespesasMes = $totalMes > 0
    ? ($despesasMes / $totalMes) * 100
    : 0;

function moeda($valor) {
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

$nomeUsuario = htmlspecialchars($user['name']);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b1120">

    <title>MoneyFlow | Balanço financeiro</title>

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
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>

    <style>
        :root {
            color-scheme: dark;
            --page: #0b1120;
            --panel: #151f32;
            --muted: #8492a6;
            --line: rgba(148,163,184,.12);
        }

        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background:
                radial-gradient(
                    ellipse at 78% -18%,
                    rgba(34,197,94,.075),
                    transparent 34rem
                ),
                var(--page);
            color: #f8fafc;
            font-family: Inter, sans-serif;
        }

        .tabular {
            font-variant-numeric: tabular-nums lining-nums;
        }

        .muted {
            color: var(--muted);
        }

        .surface {
            background: rgba(21,31,50,.88);
            border: 1px solid var(--line);
            box-shadow:
                0 14px 34px rgba(0,0,0,.12),
                inset 0 1px 0 rgba(255,255,255,.025);
        }

        /* Sidebar */

        .sidebar {
            background: rgba(15,24,41,.96);
            border-right: 1px solid var(--line);
            backdrop-filter: blur(18px);
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 13px;
            border: 1px solid transparent;
            border-radius: 12px;
            color: #91a0b5;
            transition: background .18s ease,
                        color .18s ease,
                        border-color .18s ease;
        }

        .nav-link:hover {
            background: rgba(255,255,255,.045);
            color: #f8fafc;
        }

        .nav-link.active {
            color: #86efac;
            background: rgba(34,197,94,.09);
            border-color: rgba(34,197,94,.14);
        }

        /* Card principal */

        .hero-card {
            isolation: isolate;
            position: relative;
            overflow: hidden;

            background:
                radial-gradient(
                    ellipse at 78% 22%,
                    rgba(34,197,94,.18),
                    transparent 34%
                ),
                radial-gradient(
                    ellipse at 100% 100%,
                    rgba(16,185,129,.10),
                    transparent 42%
                ),
                linear-gradient(
                    118deg,
                    #172b32 0%,
                    #142334 48%,
                    #151f32 100%
                );

            border: 1px solid rgba(134,239,172,.22);

            box-shadow:
                0 24px 65px rgba(0,0,0,.25),
                inset 0 1px 0 rgba(255,255,255,.11),
                inset 0 -1px 0 rgba(255,255,255,.025);
        }

        .hero-card::before {
            content: "";
            position: absolute;
            z-index: -1;
            width: 390px;
            height: 220px;
            right: 8%;
            top: 18%;
            background: rgba(34,197,94,.11);
            filter: blur(75px);
            border-radius: 50%;
            pointer-events: none;
        }

        .hero-spark {
            position: absolute;
            right: -8px;
            bottom: -16px;
            width: min(48%, 440px);
            height: 180px;
            opacity: .22;
            pointer-events: none;
        }

        .hero-content {
            animation: hero-enter .65s ease-out both;
        }

        .hero-value {
            text-shadow: 0 0 34px rgba(74,222,128,.12);
        }

        /* Cards */

        .metric-card {
            background: linear-gradient(
                145deg,
                rgba(21,31,50,.98),
                rgba(17,27,45,.98)
            );

            border: 1px solid var(--line);

            box-shadow: inset 0 1px 0 rgba(255,255,255,.025);

            transition:
                border-color .2s ease,
                transform .2s ease,
                box-shadow .2s ease;
        }

        .metric-card:hover {
            transform: translateY(-2px);
            border-color: rgba(148,163,184,.24);
            box-shadow: 0 14px 30px rgba(0,0,0,.16);
        }

        .icon-tile {
            display: grid;
            place-items: center;
            width: 44px;
            height: 44px;
            border-radius: 13px;
            box-shadow:
                inset 0 1px 0 rgba(255,255,255,.12),
                inset 0 -5px 12px rgba(0,0,0,.10);
        }

        /* Barras */

        .track {
            height: 7px;
            overflow: hidden;
            border-radius: 999px;
            background: #0b1424;
            box-shadow:
                inset 0 1px 3px rgba(0,0,0,.5),
                0 1px 0 rgba(255,255,255,.025);
        }

        .fill {
            height: 100%;
            border-radius: inherit;
            position: relative;
            animation: fill-in .9s cubic-bezier(.2,.75,.25,1) both;
        }

        .fill::after {
            content: "";
            position: absolute;
            right: 0;
            top: 0;
            width: 18px;
            height: 100%;
            background: rgba(255,255,255,.38);
            filter: blur(5px);
        }

        .green-fill {
            background: linear-gradient(90deg,#15803d,#4ade80);
        }

        .red-fill {
            background: linear-gradient(90deg,#b91c1c,#fb7185);
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid rgba(255,255,255,.12);
            background: rgba(3,10,20,.25);
            backdrop-filter: blur(10px);
            border-radius: 999px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .section-title {
            letter-spacing: -.025em;
        }

        button:focus-visible,
        a:focus-visible {
            outline: 2px solid #86efac;
            outline-offset: 4px;
            border-radius: 10px;
        }

        /* Menu mobile */

        .mobile-overlay {
            display: none;
        }

        @keyframes fill-in {
            from {
                width: 0;
            }
        }

        @keyframes hero-enter {
            from {
                opacity: 0;
                transform: translateY(9px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 767px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform .25s ease;
                width: 280px;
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
                background: rgba(2,6,23,.72);
                backdrop-filter: blur(3px);
            }

            body.menu-open {
                overflow: hidden;
            }

            .hero-spark {
                width: 75%;
                opacity: .13;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>

<body class="min-h-screen">

<div class="min-h-screen">

    <div id="mobileOverlay" class="mobile-overlay" aria-hidden="true"></div>

    <!-- MENU LATERAL -->

    <aside id="sidebar" class="sidebar fixed inset-y-0 left-0 z-40 flex w-64 flex-col">

        <div class="border-b border-white/[0.06] px-6 py-6">

            <div class="flex items-center gap-3">

                <div class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-green-300 to-green-600 text-[#082013] shadow-lg shadow-green-950/30">
                    <i data-lucide="wallet" class="h-5 w-5"></i>
                </div>

                <div>
                    <h1 class="text-lg font-extrabold tracking-tight">MoneyFlow</h1>
                    <p class="mt-0.5 text-xs muted">Controle financeiro</p>
                </div>

            </div>

        </div>

        <div class="flex-1 px-4 py-6">

            <p class="mb-3 px-3 text-[11px] font-bold tracking-[.12em] text-slate-500">
                MENU PRINCIPAL
            </p>

            <nav class="space-y-1" aria-label="Menu principal">

                <a href="index.php" class="nav-link">
                    <i data-lucide="layout-dashboard" class="h-[18px] w-[18px]"></i>
                    <span class="text-sm font-medium">Dashboard</span>
                </a>

                <a href="transactions.php" class="nav-link">
                    <i data-lucide="arrow-left-right" class="h-[18px] w-[18px]"></i>
                    <span class="text-sm font-medium">Transações</span>
                </a>

                <a href="categories.php" class="nav-link">
                    <i data-lucide="tags" class="h-[18px] w-[18px]"></i>
                    <span class="text-sm font-medium">Categorias</span>
                </a>

                <a href="reports.php" class="nav-link">
                    <i data-lucide="chart-no-axes-combined" class="h-[18px] w-[18px]"></i>
                    <span class="text-sm font-medium">Relatórios</span>
                </a>

                <a href="balance.php" class="nav-link active" aria-current="page">
                    <i data-lucide="scale" class="h-[18px] w-[18px]"></i>
                    <span class="text-sm font-semibold">Balanço</span>
                </a>

            </nav>

        </div>

        <!-- USUÁRIO -->

        <div class="border-t border-white/[0.06] p-5">

            <div class="flex items-center gap-3">

                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-full border border-green-400/20 bg-green-400/10 font-bold text-green-300">
                    <?= strtoupper(substr($user['name'], 0, 1)) ?>
                </div>

                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold">
                        <?= $nomeUsuario ?>
                    </p>

                    <p class="mt-0.5 text-xs muted">
                        Minha conta
                    </p>
                </div>

            </div>

        </div>

    </aside>

    <!-- CONTEÚDO PRINCIPAL -->

    <main class="min-h-screen md:ml-64">

        <div class="mx-auto max-w-[1440px] px-5 py-5 sm:px-7 sm:py-7 lg:px-10 lg:py-9">

            <!-- CABEÇALHO -->

            <header class="mb-8">

                <div class="mb-5 flex items-center justify-between gap-4">

                    <div class="flex items-center gap-2 text-xs font-medium text-slate-500">
                        <span>Financeiro</span>
                        <i data-lucide="chevron-right" class="h-3.5 w-3.5"></i>
                        <span class="text-green-300">Balanço</span>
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
                    <p class="mb-2 text-sm font-medium text-green-300">
                        Visão consolidada
                    </p>

                    <h2 class="section-title text-2xl font-bold tracking-tight sm:text-3xl">
                        Balanço financeiro
                    </h2>

                    <p class="mt-2 max-w-2xl text-sm leading-6 muted">
                        Uma visão clara de tudo o que entrou, saiu e permaneceu no seu caixa.
                    </p>
                </div>

            </header>

            <!-- SALDO PRINCIPAL -->

            <section class="hero-card mb-6 rounded-[26px] p-6 sm:p-8 lg:p-9" aria-labelledby="balance-title">

                <svg class="hero-spark" viewBox="0 0 440 180" fill="none" aria-hidden="true">

                    <path
                        d="M0 139C47 139 48 104 91 104C129 104 128 128 166 128C204 128 207 62 247 62C287 62 292 91 326 91C364 91 380 26 440 26"
                        stroke="#86EFAC"
                        stroke-width="2"
                        stroke-linecap="round"
                    />

                    <path
                        d="M0 139C47 139 48 104 91 104C129 104 128 128 166 128C204 128 207 62 247 62C287 62 292 91 326 91C364 91 380 26 440 26V180H0V139Z"
                        fill="url(#sparkFill)"
                    />

                    <defs>
                        <linearGradient id="sparkFill" x1="220" y1="26" x2="220" y2="180" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#4ADE80" stop-opacity=".22"/>
                            <stop offset="1" stop-color="#4ADE80" stop-opacity="0"/>
                        </linearGradient>
                    </defs>

                </svg>

                <div class="hero-content relative z-10">

                    <div class="flex flex-wrap items-start justify-between gap-5">

                        <div class="max-w-2xl">

                            <div class="mb-7 flex flex-wrap items-center gap-3">

                                <div class="flex items-center gap-2 text-sm font-semibold text-green-200">
                                    <i data-lucide="wallet" class="h-[18px] w-[18px]"></i>
                                    <span id="balance-title">Saldo acumulado</span>
                                </div>

                                <span class="status-pill <?= $saldo >= 0 ? 'text-green-200' : 'text-rose-200' ?>">

                                    <span class="h-1.5 w-1.5 rounded-full <?= $saldo >= 0 ? 'bg-green-400' : 'bg-rose-400' ?>"></span>

                                    <?= $saldo >= 0 ? 'Saldo positivo' : 'Saldo negativo' ?>

                                </span>

                            </div>

                            <p class="mb-2 text-sm text-slate-300/80">
                                Seu resultado financeiro total
                            </p>

                            <h3 class="hero-value tabular break-words text-4xl font-extrabold tracking-[-.045em] text-white sm:text-5xl lg:text-[3.65rem] <?= $saldo >= 0 ? 'text-green-100' : 'text-rose-200' ?>">
                                <?= moeda($saldo) ?>
                            </h3>

                            <p class="mt-4 max-w-lg text-sm leading-6 text-slate-300/75">
                                O valor considera todas as receitas acumuladas menos todas as despesas registradas.
                            </p>

                        </div>

                        <div class="hidden h-14 w-14 shrink-0 place-items-center rounded-2xl border border-white/10 bg-white/[0.06] text-green-200 shadow-inner sm:grid">
                            <i data-lucide="<?= $saldo >= 0 ? 'trending-up' : 'trending-down' ?>" class="h-7 w-7"></i>
                        </div>

                    </div>

                    <div class="mt-8 grid gap-5 border-t border-white/10 pt-6 sm:grid-cols-2 sm:gap-8">

                        <div>
                            <div class="mb-2 flex items-center gap-2 text-xs font-medium text-slate-300/70">
                                <span class="h-2 w-2 rounded-full bg-green-400"></span>
                                Receitas acumuladas
                            </div>

                            <p class="tabular text-xl font-bold tracking-tight text-green-300 sm:text-2xl">
                                <?= moeda($receitas) ?>
                            </p>
                        </div>

                        <div>
                            <div class="mb-2 flex items-center gap-2 text-xs font-medium text-slate-300/70">
                                <span class="h-2 w-2 rounded-full bg-rose-400"></span>
                                Despesas acumuladas
                            </div>

                            <p class="tabular text-xl font-bold tracking-tight text-rose-300 sm:text-2xl">
                                <?= moeda($despesas) ?>
                            </p>
                        </div>

                    </div>

                </div>

            </section>

            <!-- CARDS DE RECEITAS E DESPESAS -->

            <section class="mb-8 grid grid-cols-1 gap-4 lg:grid-cols-2" aria-label="Totais acumulados">

                <!-- RECEITAS -->

                <article class="metric-card rounded-2xl p-5 sm:p-6">

                    <div class="flex items-start justify-between gap-4">

                        <div>
                            <p class="text-sm font-medium text-slate-400">
                                Receitas acumuladas
                            </p>

                            <h3 class="tabular mt-3 text-2xl font-bold tracking-tight text-green-300 sm:text-[1.8rem]">
                                <?= moeda($receitas) ?>
                            </h3>

                            <p class="mt-2 text-xs text-slate-500">
                                Total de dinheiro que entrou
                            </p>
                        </div>

                        <div class="icon-tile bg-gradient-to-br from-green-400/25 to-emerald-700/20 text-green-300">
                            <i data-lucide="arrow-down-left" class="h-5 w-5"></i>
                        </div>

                    </div>

                    <div class="mt-6">

                        <div class="mb-2 flex items-center justify-between gap-3">
                            <span class="text-xs font-medium text-slate-400">
                                Participação no movimento
                            </span>

                            <span class="tabular text-xs font-semibold text-green-300">
                                <?= number_format($percentualReceitas, 1, ',', '.') ?>%
                            </span>
                        </div>

                        <div
                            class="track"
                            role="progressbar"
                            aria-label="Percentual de receitas no volume movimentado"
                            aria-valuenow="<?= number_format($percentualReceitas, 1, '.', '') ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"
                        >
                            <div class="fill green-fill" style="width: <?= $percentualReceitas ?>%"></div>
                        </div>

                    </div>

                </article>

                <!-- DESPESAS -->

                <article class="metric-card rounded-2xl p-5 sm:p-6">

                    <div class="flex items-start justify-between gap-4">

                        <div>
                            <p class="text-sm font-medium text-slate-400">
                                Despesas acumuladas
                            </p>

                            <h3 class="tabular mt-3 text-2xl font-bold tracking-tight text-rose-300 sm:text-[1.8rem]">
                                <?= moeda($despesas) ?>
                            </h3>

                            <p class="mt-2 text-xs text-slate-500">
                                Total de dinheiro que saiu
                            </p>
                        </div>

                        <div class="icon-tile bg-gradient-to-br from-rose-400/25 to-red-800/20 text-rose-300">
                            <i data-lucide="arrow-up-right" class="h-5 w-5"></i>
                        </div>

                    </div>

                    <div class="mt-6">

                        <div class="mb-2 flex items-center justify-between gap-3">
                            <span class="text-xs font-medium text-slate-400">
                                Participação no movimento
                            </span>

                            <span class="tabular text-xs font-semibold text-rose-300">
                                <?= number_format($percentualDespesas, 1, ',', '.') ?>%
                            </span>
                        </div>

                        <div
                            class="track"
                            role="progressbar"
                            aria-label="Percentual de despesas no volume movimentado"
                            aria-valuenow="<?= number_format($percentualDespesas, 1, '.', '') ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"
                        >
                            <div class="fill red-fill" style="width: <?= $percentualDespesas ?>%"></div>
                        </div>

                    </div>

                </article>

            </section>

            <!-- DISTRIBUIÇÃO FINANCEIRA -->

            <section class="surface mb-8 rounded-2xl p-5 sm:p-7">

                <div class="mb-7 flex flex-wrap items-start justify-between gap-4">

                    <div>
                        <h3 class="section-title text-lg font-bold">
                            Distribuição financeira
                        </h3>

                        <p class="mt-1.5 text-sm leading-6 muted">
                            Como o total recebido foi dividido entre despesas e saldo restante.
                        </p>
                    </div>

                    <span class="rounded-lg border border-white/[0.07] bg-white/[0.025] px-3 py-1.5 text-xs font-medium text-slate-400">
                        Acumulado
                    </span>

                </div>

                <?php
                    $percentualGastoSobreReceita = $receitas > 0
                        ? min(($despesas / $receitas) * 100, 100)
                        : 0;

                    $percentualRestanteSobreReceita = $receitas > 0
                        ? max(($saldo / $receitas) * 100, 0)
                        : 0;
                ?>

                <div class="mb-3 flex items-end justify-between gap-4">

                    <div>
                        <p class="text-xs font-medium text-slate-500">
                            Total recebido
                        </p>

                        <p class="tabular mt-1 text-xl font-bold tracking-tight">
                            <?= moeda($receitas) ?>
                        </p>
                    </div>

                    <span class="text-xs font-semibold text-slate-500">
                        100%
                    </span>

                </div>

                <div
                    class="flex h-3 w-full overflow-hidden rounded-full bg-[#0b1424] shadow-inner"
                    role="img"
                    aria-label="Distribuição das receitas entre dinheiro gasto e dinheiro restante"
                >

                    <div
                        class="h-full bg-gradient-to-r from-red-700 to-rose-400"
                        style="width: <?= $percentualGastoSobreReceita ?>%"
                    ></div>

                    <div
                        class="h-full bg-gradient-to-r from-green-600 to-green-300"
                        style="width: <?= $percentualRestanteSobreReceita ?>%"
                    ></div>

                </div>

                <div class="mt-6 grid gap-5 sm:grid-cols-2">

                    <div class="flex items-start gap-3">

                        <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-rose-400 shadow-[0_0_12px_rgba(251,113,133,.35)]"></span>

                        <div>
                            <p class="text-xs font-medium text-slate-400">
                                Dinheiro gasto
                            </p>

                            <p class="tabular mt-1 font-semibold text-rose-300">
                                <?= moeda($despesas) ?>
                            </p>
                        </div>

                    </div>

                    <div class="flex items-start gap-3">

                        <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full bg-green-400 shadow-[0_0_12px_rgba(74,222,128,.3)]"></span>

                        <div>
                            <p class="text-xs font-medium text-slate-400">
                                Dinheiro restante
                            </p>

                            <p class="tabular mt-1 font-semibold text-green-300">
                                <?= moeda($saldo) ?>
                            </p>
                        </div>

                    </div>

                </div>

                <?php if ($despesas > $receitas): ?>

                    <div class="mt-7 flex items-start gap-3 rounded-xl border border-rose-400/15 bg-rose-400/[0.06] p-4">

                        <div class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-rose-400/10 text-rose-300">
                            <i data-lucide="alert-triangle" class="h-[18px] w-[18px]"></i>
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-rose-200">
                                As despesas ultrapassaram as receitas
                            </p>

                            <p class="mt-1 text-xs leading-5 text-slate-400">
                                Você gastou <?= moeda($despesas - $receitas) ?> a mais do que recebeu.
                            </p>
                        </div>

                    </div>

                <?php elseif ($receitas > 0): ?>

                    <div class="mt-7 flex items-start gap-3 rounded-xl border border-green-400/15 bg-green-400/[0.055] p-4">

                        <div class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-green-400/10 text-green-300">
                            <i data-lucide="check-circle-2" class="h-[18px] w-[18px]"></i>
                        </div>

                        <div>
                            <p class="text-sm font-semibold text-green-200">
                                Suas receitas estão acima das despesas
                            </p>

                            <p class="mt-1 text-xs leading-5 text-slate-400">
                                Você mantém <?= moeda($saldo) ?> de saldo positivo.
                            </p>
                        </div>

                    </div>

                <?php else: ?>

                    <p class="mt-6 text-sm leading-6 text-slate-400">
                        Registre suas receitas para visualizar a distribuição do seu dinheiro.
                    </p>

                <?php endif; ?>

            </section>

            <!-- BALANÇO MENSAL -->

            <section class="surface rounded-2xl p-5 sm:p-7">

                <div class="mb-7 flex flex-wrap items-center justify-between gap-4">

                    <div>
                        <h3 class="section-title text-lg font-bold">
                            Balanço do mês
                        </h3>

                        <p class="mt-1.5 text-sm muted">
                            <?= date('F Y') ?>
                        </p>
                    </div>

                    <div class="inline-flex items-center gap-2 rounded-full border px-3 py-2 text-xs font-semibold <?= $saldoMes >= 0 ? 'border-green-400/15 bg-green-400/[0.07] text-green-300' : 'border-rose-400/15 bg-rose-400/[0.07] text-rose-300' ?>">

                        <span class="h-1.5 w-1.5 rounded-full <?= $saldoMes >= 0 ? 'bg-green-400' : 'bg-rose-400' ?>"></span>

                        <?= $saldoMes >= 0 ? 'Resultado positivo' : 'Resultado negativo' ?>

                    </div>

                </div>

                <div class="grid gap-6 sm:grid-cols-3">

                    <div class="border-b border-white/[0.06] pb-5 sm:border-b-0 sm:border-r sm:pb-0">

                        <div class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-400">
                            <i data-lucide="plus-circle" class="h-4 w-4 text-green-400"></i>
                            Receitas
                        </div>

                        <p class="tabular text-xl font-bold tracking-tight text-green-300">
                            <?= moeda($receitasMes) ?>
                        </p>

                    </div>

                    <div class="border-b border-white/[0.06] pb-5 sm:border-b-0 sm:border-r sm:pb-0 sm:pl-6">

                        <div class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-400">
                            <i data-lucide="minus-circle" class="h-4 w-4 text-rose-400"></i>
                            Despesas
                        </div>

                        <p class="tabular text-xl font-bold tracking-tight text-rose-300">
                            <?= moeda($despesasMes) ?>
                        </p>

                    </div>

                    <div class="sm:pl-6">

                        <div class="mb-3 flex items-center gap-2 text-xs font-medium text-slate-400">
                            <i data-lucide="scale" class="h-4 w-4 text-slate-300"></i>
                            Saldo do mês
                        </div>

                        <p class="tabular text-xl font-bold tracking-tight <?= $saldoMes >= 0 ? 'text-green-300' : 'text-rose-300' ?>">
                            <?= moeda($saldoMes) ?>
                        </p>

                    </div>

                </div>

            </section>

            <footer class="py-8 text-center text-xs text-slate-600">
                MoneyFlow © <?= date('Y') ?> — Controle suas finanças com inteligência.
            </footer>

        </div>

    </main>

</div>

<script>
    lucide.createIcons();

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

    document.addEventListener('keydown', (event) => {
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
