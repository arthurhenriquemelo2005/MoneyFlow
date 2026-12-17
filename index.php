
<?php
session_start();
require_once 'database.php';

// Verificar autenticação
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Buscar usuário autenticado
$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Mês atual
$mesAtual = date('m');
$anoAtual = date('Y');

$inicioMes = "$anoAtual-$mesAtual-01";
$fimMes = date('Y-m-t');

// Saldo total acumulado
$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS receitas,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS despesas
    FROM transactions
    WHERE user_id = ?
");
$stmt->execute([$userId]);
$totais = $stmt->fetch();

$saldoTotal = $totais['receitas'] - $totais['despesas'];

// Receitas do mês
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM transactions
    WHERE user_id = ?
    AND type = 'income'
    AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$userId, $inicioMes, $fimMes]);
$receitasMes = $stmt->fetchColumn();

// Despesas do mês
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM transactions
    WHERE user_id = ?
    AND type = 'expense'
    AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$userId, $inicioMes, $fimMes]);
$despesasMes = $stmt->fetchColumn();

// Quantidade de transações
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM transactions
    WHERE user_id = ?
    AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$userId, $inicioMes, $fimMes]);
$totalTransacoes = $stmt->fetchColumn();

// Últimas transações
$stmt = $pdo->prepare("
    SELECT
        t.*,
        c.name AS category_name,
        c.icon AS category_icon
    FROM transactions t
    LEFT JOIN categories c ON c.id = t.category_id
    WHERE t.user_id = ?
    ORDER BY t.transaction_date DESC, t.id DESC
    LIMIT 5
");
$stmt->execute([$userId]);
$ultimasTransacoes = $stmt->fetchAll();

// Despesas por categoria
$stmt = $pdo->prepare("
    SELECT
        COALESCE(c.name, 'Sem categoria') AS categoria,
        SUM(t.amount) AS total
    FROM transactions t
    LEFT JOIN categories c ON c.id = t.category_id
    WHERE t.user_id = ?
    AND t.type = 'expense'
    AND t.transaction_date BETWEEN ? AND ?
    GROUP BY c.id, c.name
    ORDER BY total DESC
");
$stmt->execute([$userId, $inicioMes, $fimMes]);
$despesasCategorias = $stmt->fetchAll();

// Histórico dos últimos 6 meses
$historico = [];

for ($i = 5; $i >= 0; $i--) {
    $data = new DateTime("first day of this month");
    $data->modify("-$i months");

    $inicio = $data->format('Y-m-01');
    $fim = $data->format('Y-m-t');

    $stmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS receitas,
            COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS despesas
        FROM transactions
        WHERE user_id = ?
        AND transaction_date BETWEEN ? AND ?
    ");

    $stmt->execute([$userId, $inicio, $fim]);
    $dados = $stmt->fetch();

    $historico[] = [
        'mes' => $data->format('M'),
        'receitas' => (float) $dados['receitas'],
        'despesas' => (float) $dados['despesas']
    ];
}

// Formatação monetária
function moeda($valor) {
    return 'R$ ' . number_format((float)$valor, 2, ',', '.');
}

// Dados do usuário
$nome = htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8');
$primeiroNome = explode(' ', trim($user['name']))[0];
$primeiroNome = htmlspecialchars($primeiroNome, ENT_QUOTES, 'UTF-8');

// Nome do mês
$mesNome = date('F Y');

$meses = [
    'January' => 'Janeiro',
    'February' => 'Fevereiro',
    'March' => 'Março',
    'April' => 'Abril',
    'May' => 'Maio',
    'June' => 'Junho',
    'July' => 'Julho',
    'August' => 'Agosto',
    'September' => 'Setembro',
    'October' => 'Outubro',
    'November' => 'Novembro',
    'December' => 'Dezembro'
];

$mesNome = str_replace(array_keys($meses), array_values($meses), $mesNome);

// Dados dos gráficos
$labelsHistorico = array_column($historico, 'mes');
$receitasHistorico = array_column($historico, 'receitas');
$despesasHistorico = array_column($historico, 'despesas');

$labelsCategorias = array_column($despesasCategorias, 'categoria');
$valoresCategorias = array_map(
    'floatval',
    array_column($despesasCategorias, 'total')
);
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>MoneyFlow | Dashboard</title>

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

    <!-- Fontes -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bibliotecas -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

        .sidebar-active i {
            color: #35E08B;
        }

        /* BOTÃO PRINCIPAL */

        .primary-button {
            background: #35E08B;
            color: #101713;
            transition: all .2s ease;
        }

        .primary-button:hover {
            background: #75F3AE;
            transform: translateY(-2px);
        }

        /* INDICADORES */

        .metric {
            min-width: 0;
        }

        .metric-label {
            color: #91A69A;
            font-size: 13px;
            font-weight: 600;
        }

        .metric-value {
            font-size: clamp(22px, 2.5vw, 30px);
            font-weight: 800;
            letter-spacing: -1.2px;
            margin-top: 12px;
            overflow-wrap: anywhere;
        }

        /* SEÇÕES */

        .section-divider {
            border-top: 1px solid rgba(255,255,255,.07);
        }

        .section-title {
            font-size: 17px;
            font-weight: 800;
            letter-spacing: -.4px;
        }

        .section-description {
            color: #91A69A;
            font-size: 13px;
            margin-top: 5px;
        }

        /* GRÁFICOS */

        .chart-card {
            min-width: 0;
        }

        .chart-container {
            position: relative;
            width: 100%;
            height: 290px;
        }

        .chart-container-small {
            position: relative;
            width: 100%;
            height: 230px;
        }

        /* TRANSAÇÕES */

        .table-row {
            transition: background .2s ease;
        }

        .table-row:hover {
            background: rgba(53,224,139,.035);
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

        /* ANIMAÇÕES */

        .fade-in {
            animation: fadeIn .55s ease both;
        }

        .fade-delay-1 {
            animation-delay: .08s;
        }

        .fade-delay-2 {
            animation-delay: .16s;
        }

        .fade-delay-3 {
            animation-delay: .24s;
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

        @media (max-width: 640px) {
            .chart-container {
                height: 250px;
            }

            .chart-container-small {
                height: 220px;
            }

            .metric-value {
                font-size: 25px;
            }
        }
    </style>
</head>

<body class="font-sans min-h-screen">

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

                <a href="index.php" class="sidebar-link sidebar-active flex items-center gap-3 text-sm font-bold">
                    <i data-lucide="layout-dashboard" class="w-[18px] h-[18px]"></i>
                    Dashboard
                </a>

                <a href="transactions.php" class="sidebar-link flex items-center gap-3 text-sm font-medium">
                    <i data-lucide="arrow-left-right" class="w-[18px] h-[18px]"></i>
                    Transações
                </a>

                <a href="categories.php" class="sidebar-link flex items-center gap-3 text-sm font-medium">
                    <i data-lucide="tags" class="w-[18px] h-[18px]"></i>
                    Categorias
                </a>

                <a href="reports.php" class="sidebar-link flex items-center gap-3 text-sm font-medium">
                    <i data-lucide="chart-pie" class="w-[18px] h-[18px]"></i>
                    Relatórios
                </a>

                <a href="balance.php" class="sidebar-link flex items-center gap-3 text-sm font-medium">
                    <i data-lucide="wallet" class="w-[18px] h-[18px]"></i>
                    Balanço
                </a>

                <a href="logout.php" class="flex items-center gap-3 text-sm font-medium text-rose-300 hover:text-rose-200 transition mt-10">
                    <i data-lucide="log-out" class="w-[18px] h-[18px]"></i>
                    Sair da conta
                </a>

            </nav>

        </div>

        <!-- USUÁRIO -->
        <div class="px-6 py-6 border-t border-white/[0.06]">

            <div class="flex items-center gap-3">

                <div class="w-9 h-9 rounded-full bg-accent/10 flex items-center justify-center text-accent font-bold">
                    <?= strtoupper(substr($user['name'], 0, 1)) ?>
                </div>

                <div class="min-w-0">
                    <p class="font-bold text-sm truncate">
                        <?= $nome ?>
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

            <a href="logout.php" class="text-rose-300 p-2 hover:text-rose-200 transition">
                <i data-lucide="log-out" class="w-5 h-5"></i>
            </a>

        </div>

        <!-- MENU MOBILE -->
        <nav class="md:hidden flex gap-1 overflow-x-auto mobile-nav mb-8 border-b border-white/[0.07]">

            <a href="index.php" class="mobile-nav-link active">
                <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                Dashboard
            </a>

            <a href="transactions.php" class="mobile-nav-link">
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
        <header class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-5 mb-12 fade-in">

            <div>

                <p class="text-accent text-[11px] font-bold uppercase tracking-[.18em] mb-2">
                    Visão geral
                </p>

                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                    Olá, <?= $primeiroNome ?>!
                </h2>

                <p class="text-muted text-sm mt-2">
                    Aqui está o resumo das suas finanças.
                </p>

            </div>

            <a href="transactions.php" class="primary-button inline-flex items-center justify-center gap-2 font-bold text-sm px-5 py-3 rounded-xl w-fit">
                <i data-lucide="plus" class="w-5 h-5"></i>
                Nova transação
            </a>

        </header>

        <!-- RESUMO FINANCEIRO -->
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-7 sm:gap-5 mb-12 fade-in fade-delay-1">

            <!-- SALDO -->
            <div class="metric">

                <div class="flex items-center gap-2 text-muted">

                    <i data-lucide="wallet" class="w-4 h-4 text-accent"></i>

                    <span class="metric-label">
                        Saldo acumulado
                    </span>

                </div>

                <h3 class="metric-value <?= $saldoTotal >= 0 ? 'text-white' : 'text-danger' ?>">
                    <?= moeda($saldoTotal) ?>
                </h3>

                <p class="text-xs text-muted mt-2">
                    Resultado de todas as transações
                </p>

            </div>

            <!-- RECEITAS -->
            <div class="metric sm:border-l sm:border-white/[0.07] sm:pl-6">

                <div class="flex items-center gap-2 text-muted">

                    <i data-lucide="trending-up" class="w-4 h-4 text-accent"></i>

                    <span class="metric-label">
                        Receitas do mês
                    </span>

                </div>

                <h3 class="metric-value text-accent">
                    <?= moeda($receitasMes) ?>
                </h3>

                <p class="text-xs text-muted mt-2">
                    <?= $mesNome ?>
                </p>

            </div>

            <!-- DESPESAS -->
            <div class="metric sm:border-l sm:border-white/[0.07] sm:pl-6">

                <div class="flex items-center gap-2 text-muted">

                    <i data-lucide="trending-down" class="w-4 h-4 text-danger"></i>

                    <span class="metric-label">
                        Despesas do mês
                    </span>

                </div>

                <h3 class="metric-value text-danger">
                    <?= moeda($despesasMes) ?>
                </h3>

                <p class="text-xs text-muted mt-2">
                    <?= $mesNome ?>
                </p>

            </div>

        </section>

        <!-- MOVIMENTAÇÃO DO MÊS -->
        <section class="section-divider py-8 mb-2 fade-in fade-delay-2">

            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">

                <div>
                    <h3 class="section-title">
                        Movimentação do mês
                    </h3>

                    <p class="section-description">
                        Resumo das suas movimentações em <?= $mesNome ?>.
                    </p>
                </div>

                <div class="flex items-center gap-2 text-xs text-muted">

                    <span class="w-2 h-2 rounded-full bg-accent"></span>

                    <span class="text-white font-bold">
                        <?= $totalTransacoes ?>
                    </span>

                    transações registradas

                </div>

            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mt-7">

                <div>
                    <p class="text-xs text-muted mb-2">Total de receitas</p>

                    <p class="text-xl font-extrabold text-accent">
                        <?= moeda($receitasMes) ?>
                    </p>
                </div>

                <div>
                    <p class="text-xs text-muted mb-2">Total de despesas</p>

                    <p class="text-xl font-extrabold text-danger">
                        <?= moeda($despesasMes) ?>
                    </p>
                </div>

                <div>
                    <p class="text-xs text-muted mb-2">Resultado do mês</p>

                    <p class="text-xl font-extrabold <?= ($receitasMes - $despesasMes) >= 0 ? 'text-accent' : 'text-danger' ?>">
                        <?= moeda($receitasMes - $despesasMes) ?>
                    </p>
                </div>

            </div>

        </section>

        <!-- GRÁFICOS -->
        <section class="section-divider pt-8 pb-8 mb-2">

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-10">

                <!-- EVOLUÇÃO FINANCEIRA -->
                <div class="xl:col-span-2 chart-card">

                    <div class="flex flex-wrap justify-between items-start gap-3 mb-7">

                        <div>
                            <h3 class="section-title">
                                Evolução financeira
                            </h3>

                            <p class="section-description">
                                Receitas e despesas dos últimos 6 meses
                            </p>
                        </div>

                        <div class="flex items-center gap-4 text-xs">

                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-accent"></span>
                                <span class="text-muted">Receitas</span>
                            </div>

                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-danger"></span>
                                <span class="text-muted">Despesas</span>
                            </div>

                        </div>

                    </div>

                    <div class="chart-container">
                        <canvas id="graficoHistorico"></canvas>
                    </div>

                </div>

                <!-- DESPESAS POR CATEGORIA -->
                <div class="chart-card xl:border-l xl:border-white/[0.07] xl:pl-8">

                    <div class="mb-7">

                        <h3 class="section-title">
                            Despesas por categoria
                        </h3>

                        <p class="section-description">
                            Distribuição no mês atual
                        </p>

                    </div>

                    <?php if (count($despesasCategorias) > 0): ?>

                        <div class="chart-container-small">
                            <canvas id="graficoCategorias"></canvas>
                        </div>

                        <!-- LEGENDA DAS CATEGORIAS -->
                        <div class="mt-7 space-y-4">

                            <?php foreach ($despesasCategorias as $indice => $categoria): ?>

                                <div class="flex justify-between items-center gap-3 text-sm">

                                    <div class="flex items-center gap-2 min-w-0">

                                        <span
                                            class="w-2 h-2 rounded-full flex-shrink-0"
                                            style="background-color: <?= [
                                                '#35E08B',
                                                '#75B9A0',
                                                '#A5D6B8',
                                                '#E5B85C',
                                                '#79A9D1',
                                                '#B08BD8',
                                                '#E58B9B',
                                                '#718A7B'
                                            ][$indice % 8] ?>;">
                                        </span>

                                        <span class="text-muted truncate">
                                            <?= htmlspecialchars($categoria['categoria'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>

                                    </div>

                                    <span class="font-bold whitespace-nowrap text-sm">
                                        <?= moeda($categoria['total']) ?>
                                    </span>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="h-56 flex flex-col items-center justify-center text-center">

                            <i data-lucide="pie-chart" class="w-8 h-8 text-muted mb-4"></i>

                            <p class="text-muted text-sm">
                                Nenhuma despesa registrada neste mês.
                            </p>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </section>

        <!-- ÚLTIMAS TRANSAÇÕES -->
        <section class="section-divider pt-8">

            <div class="flex flex-wrap justify-between items-center gap-3 mb-7">

                <div>
                    <h3 class="section-title">
                        Últimas transações
                    </h3>

                    <p class="section-description">
                        Suas movimentações mais recentes.
                    </p>
                </div>

                <a href="transactions.php" class="text-accent text-sm font-bold hover:text-accentLight transition">
                    Ver todas
                    <i data-lucide="arrow-up-right" class="w-4 h-4 inline"></i>
                </a>

            </div>

            <?php if (count($ultimasTransacoes) > 0): ?>

                <div class="overflow-x-auto">

                    <table class="w-full text-sm text-left min-w-[600px]">

                        <thead>
                            <tr class="text-muted border-b border-white/[0.07]">
                                <th class="pb-4 font-semibold">Descrição</th>
                                <th class="pb-4 font-semibold">Categoria</th>
                                <th class="pb-4 font-semibold">Data</th>
                                <th class="pb-4 font-semibold text-right">Valor</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($ultimasTransacoes as $transacao): ?>

                                <tr class="table-row border-b border-white/[0.055] last:border-0">

                                    <td class="py-5 font-semibold">
                                        <?= htmlspecialchars($transacao['description'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td class="py-5 text-muted">
                                        <?= htmlspecialchars($transacao['category_name'] ?? 'Sem categoria', ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td class="py-5 text-muted whitespace-nowrap">
                                        <?= date('d/m/Y', strtotime($transacao['transaction_date'])) ?>
                                    </td>

                                    <td class="py-5 text-right font-bold whitespace-nowrap <?= $transacao['type'] === 'income' ? 'text-accent' : 'text-danger' ?>">

                                        <?= $transacao['type'] === 'income' ? '+' : '-' ?>
                                        <?= moeda($transacao['amount']) ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="py-12 text-center">

                    <i data-lucide="receipt" class="w-9 h-9 text-muted mx-auto mb-4"></i>

                    <p class="text-muted text-sm">
                        Nenhuma transação registrada ainda.
                    </p>

                    <a href="transactions.php" class="inline-flex items-center gap-2 mt-4 text-accent font-bold text-sm hover:text-accentLight">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        Adicionar primeira transação
                    </a>

                </div>

            <?php endif; ?>

        </section>

        <!-- RODAPÉ -->
        <footer class="section-divider text-center text-muted text-xs mt-10 pt-7 pb-3">
            MoneyFlow © <?= date('Y') ?> — Controle suas finanças com inteligência.
        </footer>

    </main>

</div>

<!-- SCRIPTS DOS GRÁFICOS -->
<script>

    lucide.createIcons();

    // Identidade visual dos gráficos
    Chart.defaults.color = '#91A69A';
    Chart.defaults.font.family = 'Manrope';
    Chart.defaults.font.size = 11;

    // Formatação monetária
    const formatarMoeda = valor => {
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency: 'BRL',
            maximumFractionDigits: 2
        }).format(valor);
    };

    // Dados vindos do PHP
    const historicoLabels = <?= json_encode($labelsHistorico) ?>;
    const receitasHistorico = <?= json_encode($receitasHistorico) ?>;
    const despesasHistorico = <?= json_encode($despesasHistorico) ?>;

    const categoriasLabels = <?= json_encode($labelsCategorias) ?>;
    const categoriasValores = <?= json_encode($valoresCategorias) ?>;

    // CORES DO SISTEMA
    const cores = {
        fundo: '#101713',
        painel: '#101713',
        verde: '#35E08B',
        verdeClaro: '#75F3AE',
        texto: '#EDF7F0',
        muted: '#91A69A',
        vermelho: '#F07878'
    };

    // TOOLTIP PADRÃO
    const tooltipPadrao = {
        backgroundColor: '#19251E',
        titleColor: cores.texto,
        bodyColor: cores.muted,
        borderColor: 'rgba(53, 224, 139, 0.15)',
        borderWidth: 1,
        padding: 12,
        cornerRadius: 8,
        displayColors: true
    };

    // GRÁFICO DE EVOLUÇÃO FINANCEIRA
    const elementoHistorico = document.getElementById('graficoHistorico');

    if (elementoHistorico) {

        new Chart(elementoHistorico, {

            type: 'bar',

            data: {
                labels: historicoLabels,

                datasets: [

                    {
                        label: 'Receitas',
                        data: receitasHistorico,

                        backgroundColor: cores.verde,
                        hoverBackgroundColor: cores.verdeClaro,

                        borderRadius: 4,
                        borderSkipped: false,

                        maxBarThickness: 24,
                        categoryPercentage: 0.65,
                        barPercentage: 0.85
                    },

                    {
                        label: 'Despesas',
                        data: despesasHistorico,

                        backgroundColor: cores.vermelho,
                        hoverBackgroundColor: '#FF9999',

                        borderRadius: 4,
                        borderSkipped: false,

                        maxBarThickness: 24,
                        categoryPercentage: 0.65,
                        barPercentage: 0.85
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

                plugins: {

                    legend: {
                        display: false
                    },

                    tooltip: {
                        ...tooltipPadrao,

                        callbacks: {
                            label: context => {
                                return context.dataset.label + ': ' +
                                    formatarMoeda(context.raw);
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
                            color: cores.muted,
                            maxRotation: 0,
                            autoSkip: false
                        }
                    },

                    y: {
                        beginAtZero: true,

                        border: {
                            display: false
                        },

                        grid: {
                            color: 'rgba(255,255,255,0.045)'
                        },

                        ticks: {
                            color: cores.muted,
                            maxTicksLimit: 5,

                            callback: value => {

                                if (value >= 1000) {
                                    return 'R$ ' +
                                        (value / 1000).toLocaleString('pt-BR') +
                                        ' mil';
                                }

                                return 'R$ ' + value;
                            }
                        }
                    }
                }
            }
        });
    }

    // GRÁFICO DE DESPESAS POR CATEGORIA
    const elementoCategorias = document.getElementById('graficoCategorias');

    if (elementoCategorias && categoriasLabels.length > 0) {

        const coresCategorias = [
            '#35E08B',
            '#75B9A0',
            '#A5D6B8',
            '#E5B85C',
            '#79A9D1',
            '#B08BD8',
            '#E58B9B',
            '#718A7B'
        ];

        new Chart(elementoCategorias, {

            type: 'doughnut',

            data: {
                labels: categoriasLabels,

                datasets: [{
                    data: categoriasValores,

                    backgroundColor: categoriasLabels.map(
                        (_, index) =>
                            coresCategorias[index % coresCategorias.length]
                    ),

                    borderColor: cores.painel,
                    borderWidth: 3,

                    hoverOffset: 6,
                    spacing: 2
                }]
            },

            options: {

                responsive: true,
                maintainAspectRatio: false,

                cutout: '76%',

                plugins: {

                    legend: {
                        display: false
                    },

                    tooltip: {
                        ...tooltipPadrao,

                        callbacks: {

                            label: context => {

                                const total = context.dataset.data.reduce(
                                    (soma, valor) => soma + Number(valor),
                                    0
                                );

                                const percentual = total > 0
                                    ? (context.raw / total * 100).toFixed(1)
                                    : 0;

                                return [
                                    context.label,
                                    formatarMoeda(context.raw),
                                    percentual + '% do total'
                                ];
                            }
                        }
                    }
                }
            }
        });
    }

</script>

</body>
</html>
