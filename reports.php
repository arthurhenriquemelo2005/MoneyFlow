
<?php
require_once 'database.php';
require_once 'auth.php';

date_default_timezone_set('America/Sao_Paulo');

$user = exigirLogin($pdo);
$userId = (int) $user['id'];

/* =========================================
   FUNÇÕES AUXILIARES
========================================= */

function e($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function moeda($valor) {
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

/* =========================================
   FILTROS DE MÊS E ANO
========================================= */

$mesRecebido = filter_input(INPUT_GET, 'mes', FILTER_VALIDATE_INT);
$anoRecebido = filter_input(INPUT_GET, 'ano', FILTER_VALIDATE_INT);

$mes = ($mesRecebido !== false && $mesRecebido !== null && $mesRecebido >= 1 && $mesRecebido <= 12)
    ? $mesRecebido
    : (int) date('m');

$ano = ($anoRecebido !== false && $anoRecebido !== null && $anoRecebido >= 2000 && $anoRecebido <= 2100)
    ? $anoRecebido
    : (int) date('Y');

$inicioMes = sprintf('%04d-%02d-01', $ano, $mes);
$fimMes = date('Y-m-t', strtotime($inicioMes));

$meses = [
    1 => 'Janeiro',
    2 => 'Fevereiro',
    3 => 'Março',
    4 => 'Abril',
    5 => 'Maio',
    6 => 'Junho',
    7 => 'Julho',
    8 => 'Agosto',
    9 => 'Setembro',
    10 => 'Outubro',
    11 => 'Novembro',
    12 => 'Dezembro'
];

/* =========================================
   RESUMO DO PERÍODO
========================================= */

$stmt = $pdo->prepare("
    SELECT
        COALESCE(
            SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END),
            0
        ) AS receitas,

        COALESCE(
            SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END),
            0
        ) AS despesas,

        COUNT(*) AS quantidade

    FROM transactions

    WHERE user_id = ?
    AND transaction_date BETWEEN ? AND ?
");

$stmt->execute([$userId, $inicioMes, $fimMes]);

$resumo = $stmt->fetch();

$receitas = (float) $resumo['receitas'];
$despesas = (float) $resumo['despesas'];

$saldoPeriodo = $receitas - $despesas;
$quantidade = (int) $resumo['quantidade'];

/* =========================================
   HISTÓRICO MENSAL DO ANO
========================================= */

$historico = [];

for ($i = 1; $i <= 12; $i++) {

    $inicio = sprintf('%04d-%02d-01', $ano, $i);
    $fim = date('Y-m-t', strtotime($inicio));

    $stmt = $pdo->prepare("
        SELECT
            COALESCE(
                SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END),
                0
            ) AS receitas,

            COALESCE(
                SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END),
                0
            ) AS despesas

        FROM transactions

        WHERE user_id = ?
        AND transaction_date BETWEEN ? AND ?
    ");

    $stmt->execute([$userId, $inicio, $fim]);

    $dados = $stmt->fetch();

    $historico[] = [
        'mes' => $meses[$i],
        'receitas' => (float) $dados['receitas'],
        'despesas' => (float) $dados['despesas']
    ];
}

/* =========================================
   DESPESAS POR CATEGORIA
========================================= */

$stmt = $pdo->prepare("
    SELECT
        COALESCE(c.name, 'Sem categoria') AS categoria,
        SUM(t.amount) AS total

    FROM transactions t

    LEFT JOIN categories c
        ON c.id = t.category_id

    WHERE t.user_id = ?
    AND t.type = 'expense'
    AND t.transaction_date BETWEEN ? AND ?

    GROUP BY c.id, c.name
    ORDER BY total DESC
");

$stmt->execute([$userId, $inicioMes, $fimMes]);

$despesasCategorias = $stmt->fetchAll();

/* =========================================
   RECEITAS POR CATEGORIA
========================================= */

$stmt = $pdo->prepare("
    SELECT
        COALESCE(c.name, 'Sem categoria') AS categoria,
        SUM(t.amount) AS total

    FROM transactions t

    LEFT JOIN categories c
        ON c.id = t.category_id

    WHERE t.user_id = ?
    AND t.type = 'income'
    AND t.transaction_date BETWEEN ? AND ?

    GROUP BY c.id, c.name
    ORDER BY total DESC
");

$stmt->execute([$userId, $inicioMes, $fimMes]);

$receitasCategorias = $stmt->fetchAll();

/* =========================================
   MAIOR DESPESA
========================================= */

$stmt = $pdo->prepare("
    SELECT
        description,
        amount,
        transaction_date

    FROM transactions

    WHERE user_id = ?
    AND type = 'expense'
    AND transaction_date BETWEEN ? AND ?

    ORDER BY amount DESC
    LIMIT 1
");

$stmt->execute([$userId, $inicioMes, $fimMes]);

$maiorDespesa = $stmt->fetch();

/* =========================================
   DADOS DOS GRÁFICOS
========================================= */

$labelsHistorico = array_column($historico, 'mes');

$valoresReceitas = array_column($historico, 'receitas');
$valoresDespesas = array_column($historico, 'despesas');

$labelsDespesas = array_column($despesasCategorias, 'categoria');

$valoresDespesasCategorias = array_map(
    'floatval',
    array_column($despesasCategorias, 'total')
);

$labelsReceitas = array_column($receitasCategorias, 'categoria');

$valoresReceitasCategorias = array_map(
    'floatval',
    array_column($receitasCategorias, 'total')
);

$primeiroNome = explode(' ', trim($user['name']))[0];

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Relatórios | MoneyFlow</title>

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

    <link
        href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
            background: #121C16;
            transition: transform .3s ease;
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

        .filter-field {
            width: 100%;
            background: transparent;
            border: none;
            border-bottom: 1px solid #34443A;
            border-radius: 0;
            padding: 11px 2px;
            color: #EDF7F0;
            outline: none;
            transition: border-color .2s;
        }

        .filter-field:focus {
            border-color: #35E08B;
        }

        .filter-field option {
            background: #19251E;
            color: #EDF7F0;
        }

        .chart-container {
            position: relative;
            width: 100%;
        }

        .chart-container.annual {
            height: 330px;
        }

        .chart-container.category {
            height: 250px;
        }

        .report-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255,255,255,.055);
        }

        .report-row:last-child {
            border-bottom: none;
        }

        @media (max-width: 1023px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.open {
                transform: translateX(0);
            }
        }

        @media (max-width: 640px) {
            .chart-container.annual {
                height: 270px;
            }

            .chart-container.category {
                height: 230px;
            }
        }

    </style>

</head>

<body class="min-h-screen">

<!-- OVERLAY MOBILE -->

<div
    id="overlay"
    class="overlay fixed inset-0 bg-black/70 z-40 lg:hidden"
    onclick="toggleSidebar()">
</div>

<!-- SIDEBAR -->

<aside
    id="sidebar"
    class="sidebar fixed inset-y-0 left-0 z-50 w-64 border-r border-white/[0.06] flex flex-col">

    <!-- LOGO -->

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

    <!-- NAVEGAÇÃO -->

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

        <a href="categories.php" class="nav-link">

            <i data-lucide="tags" class="w-[18px] h-[18px]"></i>

            Categorias

        </a>

                <a href="budget.php" class="nav-link">
                    <i data-lucide="target" class="w-[18px] h-[18px]"></i>
                    Planejamento
                </a>

        <a href="reports.php" class="nav-link active">

            <i data-lucide="chart-pie" class="w-[18px] h-[18px]"></i>

            Relatórios

        </a>

        <a href="balance.php" class="nav-link">

            <i data-lucide="scale" class="w-[18px] h-[18px]"></i>

            Balanço

        </a>

    </nav>

    <!-- USUÁRIO -->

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
                    Relatórios financeiros
                </h2>

                <p class="text-xs text-[#819488] mt-1">
                    Acompanhe e analise suas movimentações.
                </p>

            </div>

        </div>

        <div class="hidden sm:flex items-center gap-2 text-xs text-[#91A69A]">

            <i data-lucide="calendar-days" class="w-4 h-4"></i>

            <?= date('d/m/Y') ?>

        </div>

    </header>

    <div class="max-w-7xl mx-auto px-5 md:px-9 py-8">

        <!-- APRESENTAÇÃO DO PERÍODO -->

        <section class="mb-8">

            <p class="text-xs text-[#819488]">
                Análise financeira de
            </p>

            <h3 class="text-2xl font-bold mt-1">
                <?= e($meses[$mes]) ?> de <?= $ano ?>
            </h3>

        </section>

        <!-- FILTROS -->

        <section class="mb-12">

            <form method="GET" class="flex flex-wrap items-end gap-x-8 gap-y-5">

                <div class="w-full sm:w-44">

                    <label class="block text-xs font-semibold text-[#91A69A] mb-1">
                        Mês
                    </label>

                    <select name="mes" class="filter-field">

                        <?php foreach ($meses as $numero => $nomeMes): ?>

                            <option
                                value="<?= $numero ?>"
                                <?= $mes === $numero ? 'selected' : '' ?>>

                                <?= e($nomeMes) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="w-full sm:w-28">

                    <label class="block text-xs font-semibold text-[#91A69A] mb-1">
                        Ano
                    </label>

                    <input
                        type="number"
                        name="ano"
                        value="<?= $ano ?>"
                        min="2000"
                        max="2100"
                        class="filter-field">

                </div>

                <button
                    type="submit"
                    class="flex items-center justify-center gap-2 bg-[#35E08B] hover:bg-[#75F3AE] text-[#101713] font-bold text-sm px-6 py-3 rounded-lg transition">

                    <i data-lucide="filter" class="w-4 h-4"></i>

                    Aplicar filtro

                </button>

                <a
                    href="reports.php"
                    class="text-xs text-[#91A69A] hover:text-white py-3 transition">

                    Limpar filtros

                </a>

            </form>

        </section>

        <!-- INDICADORES -->

        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-8 mb-14">

            <!-- RECEITAS -->

            <div>

                <div class="flex items-center gap-2 text-[#91A69A] text-xs font-semibold mb-3">

                    <i data-lucide="trending-up" class="w-4 h-4 text-[#35E08B]"></i>

                    Receitas

                </div>

                <h3 class="text-2xl font-bold text-[#35E08B] break-words">
                    <?= moeda($receitas) ?>
                </h3>

                <p class="text-[11px] text-[#718477] mt-2">
                    Total de entradas no período
                </p>

            </div>

            <!-- DESPESAS -->

            <div>

                <div class="flex items-center gap-2 text-[#91A69A] text-xs font-semibold mb-3">

                    <i data-lucide="trending-down" class="w-4 h-4 text-[#F07878]"></i>

                    Despesas

                </div>

                <h3 class="text-2xl font-bold text-[#F07878] break-words">
                    <?= moeda($despesas) ?>
                </h3>

                <p class="text-[11px] text-[#718477] mt-2">
                    Total de saídas no período
                </p>

            </div>

            <!-- RESULTADO -->

            <div>

                <div class="flex items-center gap-2 text-[#91A69A] text-xs font-semibold mb-3">

                    <i data-lucide="wallet" class="w-4 h-4 text-[#75B9F3]"></i>

                    Resultado

                </div>

                <h3 class="text-2xl font-bold <?= $saldoPeriodo >= 0 ? 'text-[#35E08B]' : 'text-[#F07878]' ?> break-words">
                    <?= moeda($saldoPeriodo) ?>
                </h3>

                <p class="text-[11px] text-[#718477] mt-2">
                    Receitas menos despesas
                </p>

            </div>

            <!-- TRANSAÇÕES -->

            <div>

                <div class="flex items-center gap-2 text-[#91A69A] text-xs font-semibold mb-3">

                    <i data-lucide="receipt" class="w-4 h-4 text-[#B69AF5]"></i>

                    Transações

                </div>

                <h3 class="text-2xl font-bold">
                    <?= $quantidade ?>
                </h3>

                <p class="text-[11px] text-[#718477] mt-2">
                    Movimentações registradas
                </p>

            </div>

        </section>

        <div class="border-t border-white/[0.07] mb-10"></div>

        <!-- COMPARATIVO ANUAL -->

        <section class="mb-14">

            <div class="mb-7">

                <div class="flex items-center gap-2">

                    <i data-lucide="chart-no-axes-combined" class="w-5 h-5 text-[#35E08B]"></i>

                    <h3 class="text-lg font-bold">
                        Comparativo mensal
                    </h3>

                </div>

                <p class="text-xs text-[#819488] mt-2">
                    Compare suas receitas e despesas ao longo de <?= $ano ?>.
                </p>

            </div>

            <div class="chart-container annual">

                <canvas id="graficoAnual"></canvas>

            </div>

        </section>

        <div class="border-t border-white/[0.07] mb-10"></div>

        <!-- ANÁLISE POR CATEGORIA -->

        <section class="mb-14">

            <div class="mb-8">

                <h3 class="text-lg font-bold">
                    Análise por categoria
                </h3>

                <p class="text-xs text-[#819488] mt-2">
                    Veja como suas movimentações estão distribuídas.
                </p>

            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-12">

                <!-- DESPESAS -->

                <div>

                    <div class="flex items-center gap-2 mb-2">

                        <i data-lucide="chart-pie" class="w-5 h-5 text-[#F07878]"></i>

                        <h4 class="font-bold">
                            Despesas por categoria
                        </h4>

                    </div>

                    <p class="text-xs text-[#819488] mb-6">
                        Distribuição das saídas no período.
                    </p>

                    <?php if (!empty($despesasCategorias)): ?>

                        <div class="chart-container category mb-6">

                            <canvas id="graficoDespesas"></canvas>

                        </div>

                        <div>

                            <?php foreach ($despesasCategorias as $categoria): ?>

                                <div class="report-row">

                                    <span class="text-xs text-[#91A69A]">
                                        <?= e($categoria['categoria']) ?>
                                    </span>

                                    <span class="text-sm font-semibold">
                                        <?= moeda($categoria['total']) ?>
                                    </span>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="py-14 text-center">

                            <i data-lucide="chart-pie" class="w-9 h-9 text-[#607267] mx-auto mb-3"></i>

                            <p class="text-sm text-[#819488]">
                                Nenhuma despesa registrada neste período.
                            </p>

                        </div>

                    <?php endif; ?>

                </div>

                <!-- RECEITAS -->

                <div>

                    <div class="flex items-center gap-2 mb-2">

                        <i data-lucide="chart-pie" class="w-5 h-5 text-[#35E08B]"></i>

                        <h4 class="font-bold">
                            Receitas por categoria
                        </h4>

                    </div>

                    <p class="text-xs text-[#819488] mb-6">
                        Distribuição das entradas no período.
                    </p>

                    <?php if (!empty($receitasCategorias)): ?>

                        <div class="chart-container category mb-6">

                            <canvas id="graficoReceitas"></canvas>

                        </div>

                        <div>

                            <?php foreach ($receitasCategorias as $categoria): ?>

                                <div class="report-row">

                                    <span class="text-xs text-[#91A69A]">
                                        <?= e($categoria['categoria']) ?>
                                    </span>

                                    <span class="text-sm font-semibold">
                                        <?= moeda($categoria['total']) ?>
                                    </span>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="py-14 text-center">

                            <i data-lucide="chart-pie" class="w-9 h-9 text-[#607267] mx-auto mb-3"></i>

                            <p class="text-sm text-[#819488]">
                                Nenhuma receita registrada neste período.
                            </p>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </section>

        <div class="border-t border-white/[0.07] mb-10"></div>

        <!-- MAIOR DESPESA -->

        <section class="mb-10">

            <div class="mb-6">

                <h3 class="text-lg font-bold">
                    Destaque do período
                </h3>

                <p class="text-xs text-[#819488] mt-2">
                    Identificação da movimentação de maior valor.
                </p>

            </div>

            <?php if ($maiorDespesa): ?>

                <div class="flex flex-wrap items-center justify-between gap-5 py-5 border-y border-white/[0.07]">

                    <div class="flex items-center gap-4 min-w-0">

                        <div class="w-11 h-11 rounded-lg bg-[#F07878]/10 flex items-center justify-center shrink-0">

                            <i data-lucide="arrow-up-right" class="w-5 h-5 text-[#F07878]"></i>

                        </div>

                        <div class="min-w-0">

                            <p class="text-xs text-[#819488]">
                                Maior despesa
                            </p>

                            <h4 class="font-semibold text-sm mt-1 break-words">
                                <?= e($maiorDespesa['description']) ?>
                            </h4>

                            <p class="text-[11px] text-[#718477] mt-1">
                                <?= date('d/m/Y', strtotime($maiorDespesa['transaction_date'])) ?>
                            </p>

                        </div>

                    </div>

                    <p class="text-xl font-bold text-[#F07878]">
                        <?= moeda($maiorDespesa['amount']) ?>
                    </p>

                </div>

            <?php else: ?>

                <p class="text-sm text-[#819488] py-5 border-y border-white/[0.07]">
                    Nenhuma despesa registrada neste período.
                </p>

            <?php endif; ?>

        </section>

        <!-- RODAPÉ -->

        <footer class="text-center text-[11px] text-[#607267] py-8">

            MoneyFlow © <?= date('Y') ?> — Controle financeiro inteligente.

        </footer>

    </div>

</main>

<script>

/* =========================================
   MENU MOBILE
========================================= */

lucide.createIcons();

function toggleSidebar() {

    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');

    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');

}

/* =========================================
   CONFIGURAÇÃO DOS GRÁFICOS
========================================= */

Chart.defaults.color = '#91A69A';

Chart.defaults.font.family = 'Manrope';

const coresCategorias = [
    '#35E08B',
    '#75B9F3',
    '#F3C969',
    '#F07878',
    '#A78BFA',
    '#43C6C9',
    '#E879B9',
    '#94A3A8',
    '#84CC16',
    '#F97316'
];

const formatarMoeda = (valor) => {

    return Number(valor).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    });

};

/* =========================================
   COMPARATIVO ANUAL
========================================= */

const meses = <?= json_encode(
    $labelsHistorico,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

const valoresReceitas = <?= json_encode(
    $valoresReceitas,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

const valoresDespesas = <?= json_encode(
    $valoresDespesas,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

new Chart(document.getElementById('graficoAnual'), {

    type: 'bar',

    data: {

        labels: meses,

        datasets: [

            {
                label: 'Receitas',
                data: valoresReceitas,
                backgroundColor: '#35E08B',
                borderRadius: 5,
                maxBarThickness: 28
            },

            {
                label: 'Despesas',
                data: valoresDespesas,
                backgroundColor: '#F07878',
                borderRadius: 5,
                maxBarThickness: 28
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

                position: 'top',

                align: 'end',

                labels: {
                    usePointStyle: true,
                    pointStyle: 'circle',
                    boxWidth: 7,
                    padding: 20,
                    color: '#91A69A'
                }

            },

            tooltip: {

                backgroundColor: '#19251E',
                borderColor: 'rgba(255,255,255,0.08)',
                borderWidth: 1,
                padding: 12,

                callbacks: {

                    label: function(context) {
                        return context.dataset.label + ': ' + formatarMoeda(context.raw);
                    }

                }

            }

        },

        scales: {

            x: {

                grid: {
                    display: false
                },

                ticks: {
                    color: '#819488',
                    font: {
                        size: 10
                    }
                },

                border: {
                    display: false
                }

            },

            y: {

                beginAtZero: true,

                ticks: {

                    color: '#819488',

                    font: {
                        size: 10
                    },

                    callback: function(value) {
                        return formatarMoeda(value);
                    }

                },

                grid: {
                    color: 'rgba(255,255,255,0.045)'
                },

                border: {
                    display: false
                }

            }

        }

    }

});

/* =========================================
   DESPESAS POR CATEGORIA
========================================= */

const labelsDespesas = <?= json_encode(
    $labelsDespesas,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

const dadosDespesas = <?= json_encode(
    $valoresDespesasCategorias,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

if (labelsDespesas.length > 0) {

    new Chart(document.getElementById('graficoDespesas'), {

        type: 'doughnut',

        data: {

            labels: labelsDespesas,

            datasets: [{

                data: dadosDespesas,

                backgroundColor: coresCategorias,

                borderColor: '#101713',

                borderWidth: 4,

                hoverOffset: 6

            }]

        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            cutout: '72%',

            plugins: {

                legend: {

                    position: 'bottom',

                    labels: {

                        color: '#91A69A',

                        usePointStyle: true,

                        pointStyle: 'circle',

                        boxWidth: 7,

                        padding: 18,

                        font: {
                            size: 10
                        }

                    }

                },

                tooltip: {

                    backgroundColor: '#19251E',

                    padding: 12,

                    callbacks: {

                        label: function(context) {

                            return context.label + ': ' + formatarMoeda(context.raw);

                        }

                    }

                }

            }

        }

    });

}

/* =========================================
   RECEITAS POR CATEGORIA
========================================= */

const labelsReceitas = <?= json_encode(
    $labelsReceitas,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

const dadosReceitas = <?= json_encode(
    $valoresReceitasCategorias,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

if (labelsReceitas.length > 0) {

    new Chart(document.getElementById('graficoReceitas'), {

        type: 'doughnut',

        data: {

            labels: labelsReceitas,

            datasets: [{

                data: dadosReceitas,

                backgroundColor: coresCategorias,

                borderColor: '#101713',

                borderWidth: 4,

                hoverOffset: 6

            }]

        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

            cutout: '72%',

            plugins: {

                legend: {

                    position: 'bottom',

                    labels: {

                        color: '#91A69A',

                        usePointStyle: true,

                        pointStyle: 'circle',

                        boxWidth: 7,

                        padding: 18,

                        font: {
                            size: 10
                        }

                    }

                },

                tooltip: {

                    backgroundColor: '#19251E',

                    padding: 12,

                    callbacks: {

                        label: function(context) {

                            return context.label + ': ' + formatarMoeda(context.raw);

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
