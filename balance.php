
<?php
session_start();
require_once 'database.php';

// Buscar usuário
$email = 'arthur@bjj.com';

$stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    die("Usuário não encontrado.");
}

$userId = $user['id'];

// Balanço geral de todas as movimentações
$sql = "
    SELECT
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS receitas,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS despesas,
        COUNT(*) AS quantidade
    FROM transactions
    WHERE user_id = ?
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$resumo = $stmt->fetch();

$receitas = (float) $resumo['receitas'];
$despesas = (float) $resumo['despesas'];
$saldo = $receitas - $despesas;
$quantidade = (int) $resumo['quantidade'];

$percentualDespesas = $receitas > 0
    ? ($despesas / $receitas) * 100
    : 0;

$percentualEconomizado = $receitas > 0
    ? ($saldo / $receitas) * 100
    : 0;

// Despesas por categoria
$sql = "
    SELECT
        COALESCE(c.name, 'Sem categoria') AS categoria,
        SUM(t.amount) AS total
    FROM transactions t
    LEFT JOIN categories c ON c.id = t.category_id
    WHERE t.user_id = ?
    AND t.type = 'expense'
    GROUP BY c.id, c.name
    ORDER BY total DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$categorias = $stmt->fetchAll();

// Receitas por categoria
$sql = "
    SELECT
        COALESCE(c.name, 'Sem categoria') AS categoria,
        SUM(t.amount) AS total
    FROM transactions t
    LEFT JOIN categories c ON c.id = t.category_id
    WHERE t.user_id = ?
    AND t.type = 'income'
    GROUP BY c.id, c.name
    ORDER BY total DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$categoriasReceitas = $stmt->fetchAll();

// Histórico mensal de todas as movimentações
$sql = "
    SELECT
        DATE_FORMAT(transaction_date, '%Y-%m') AS periodo,
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS receitas,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS despesas
    FROM transactions
    WHERE user_id = ?
    GROUP BY DATE_FORMAT(transaction_date, '%Y-%m')
    ORDER BY periodo ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$historico = $stmt->fetchAll();

// Últimas movimentações
$sql = "
    SELECT
        t.description,
        t.amount,
        t.type,
        t.transaction_date,
        COALESCE(c.name, 'Sem categoria') AS categoria
    FROM transactions t
    LEFT JOIN categories c ON c.id = t.category_id
    WHERE t.user_id = ?
    ORDER BY t.transaction_date DESC, t.id DESC
    LIMIT 10
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$ultimas = $stmt->fetchAll();

// Formatação de moeda
function moeda($valor) {
    return 'R$ ' . number_format((float)$valor, 2, ',', '.');
}

// Dados dos gráficos
$labelsHistorico = [];
$receitasHistorico = [];
$despesasHistorico = [];

foreach ($historico as $item) {
    $data = DateTime::createFromFormat('!Y-m', $item['periodo']);

    $labelsHistorico[] = $data
        ? $data->format('m/Y')
        : $item['periodo'];

    $receitasHistorico[] = (float)$item['receitas'];
    $despesasHistorico[] = (float)$item['despesas'];
}

$labelsDespesas = array_column($categorias, 'categoria');
$valoresDespesas = array_map(
    'floatval',
    array_column($categorias, 'total')
);

$labelsReceitas = array_column($categoriasReceitas, 'categoria');
$valoresReceitas = array_map(
    'floatval',
    array_column($categoriasReceitas, 'total')
);

$cores = [
    '#22c55e', '#3b82f6', '#f97316',
    '#a855f7', '#eab308', '#ec4899',
    '#06b6d4', '#64748b'
];
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Balanço Geral - MoneyFlow</title>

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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-dark text-white font-sans min-h-screen">

<div class="flex min-h-screen">

    <!-- Sidebar -->
    <aside class="hidden lg:flex w-64 bg-panel border-r border-slate-800 p-6 flex-col">

        <div class="flex items-center gap-3 mb-12">
            <div class="bg-accent p-2 rounded-xl">
                <i data-lucide="wallet" class="text-dark w-6 h-6"></i>
            </div>

            <h1 class="text-2xl font-bold">
                Money<span class="text-accent">Flow</span>
            </h1>
        </div>

        <nav class="space-y-2">

            <a href="index.php"
               class="flex items-center gap-3 p-3 rounded-xl text-muted hover:bg-slate-800 hover:text-white transition">
                <i data-lucide="layout-dashboard"></i>
                Dashboard
            </a>

            <a href="transactions.php"
               class="flex items-center gap-3 p-3 rounded-xl text-muted hover:bg-slate-800 hover:text-white transition">
                <i data-lucide="arrow-left-right"></i>
                Transações
            </a>

            <a href="categories.php"
               class="flex items-center gap-3 p-3 rounded-xl text-muted hover:bg-slate-800 hover:text-white transition">
                <i data-lucide="tags"></i>
                Categorias
            </a>

            <a href="reports.php"
               class="flex items-center gap-3 p-3 rounded-xl text-muted hover:bg-slate-800 hover:text-white transition">
                <i data-lucide="chart-no-axes-combined"></i>
                Relatórios
            </a>

            <a href="balance.php"
               class="flex items-center gap-3 p-3 rounded-xl bg-green-500/10 text-accent font-semibold">
                <i data-lucide="scale"></i>
                Balanço geral
            </a>

        </nav>

        <div class="mt-auto border-t border-slate-800 pt-5">
            <p class="text-xs text-muted">Minha conta MoneyFlow</p>
            <p class="font-semibold mt-1">
                <?= htmlspecialchars($user['name']) ?>
            </p>
        </div>

    </aside>

    <!-- Conteúdo -->
    <main class="flex-1 min-w-0 p-5 md:p-8 lg:p-10">

        <!-- Cabeçalho -->
        <header class="mb-8">
            <p class="text-muted text-sm mb-1">Visão financeira completa</p>

            <h2 class="text-3xl font-bold">
                Balanço geral
            </h2>

            <p class="text-muted mt-2 text-sm">
                Acompanhe todas as receitas e despesas desde o início.
            </p>
        </header>

        <!-- Saldo principal -->
        <section class="bg-gradient-to-br from-green-500/20 to-panel border border-green-500/20 rounded-2xl p-6 md:p-8 mb-6">

            <div class="flex items-center gap-2 text-muted text-sm mb-3">
                <i data-lucide="wallet" class="w-5 h-5 text-accent"></i>
                Resultado financeiro acumulado
            </div>

            <h3 class="text-3xl md:text-4xl font-extrabold <?= $saldo >= 0 ? 'text-green-400' : 'text-red-400' ?>">
                <?= moeda($saldo) ?>
            </h3>

            <p class="text-muted text-sm mt-3">
                <?= $saldo >= 0
                    ? 'Seu resultado acumulado está positivo.'
                    : 'Suas despesas acumuladas superam suas receitas.' ?>
            </p>

        </section>

        <!-- Indicadores -->
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-8">

            <div class="bg-panel border border-slate-800 rounded-2xl p-5">
                <div class="flex justify-between mb-4">
                    <span class="text-muted text-sm">Receitas totais</span>
                    <i data-lucide="trending-up" class="text-green-400"></i>
                </div>

                <p class="text-2xl font-bold text-green-400">
                    <?= moeda($receitas) ?>
                </p>

                <p class="text-xs text-muted mt-2">Todo o dinheiro que entrou</p>
            </div>

            <div class="bg-panel border border-slate-800 rounded-2xl p-5">
                <div class="flex justify-between mb-4">
                    <span class="text-muted text-sm">Despesas totais</span>
                    <i data-lucide="trending-down" class="text-red-400"></i>
                </div>

                <p class="text-2xl font-bold text-red-400">
                    <?= moeda($despesas) ?>
                </p>

                <p class="text-xs text-muted mt-2">Todo o dinheiro que saiu</p>
            </div>

            <div class="bg-panel border border-slate-800 rounded-2xl p-5">
                <div class="flex justify-between mb-4">
                    <span class="text-muted text-sm">Despesas sobre receitas</span>
                    <i data-lucide="percent" class="text-orange-400"></i>
                </div>

                <p class="text-2xl font-bold">
                    <?= number_format($percentualDespesas, 1, ',', '.') ?>%
                </p>

                <p class="text-xs text-muted mt-2">Percentual da receita gasto</p>
            </div>

            <div class="bg-panel border border-slate-800 rounded-2xl p-5">
                <div class="flex justify-between mb-4">
                    <span class="text-muted text-sm">Movimentações</span>
                    <i data-lucide="receipt" class="text-blue-400"></i>
                </div>

                <p class="text-2xl font-bold">
                    <?= $quantidade ?>
                </p>

                <p class="text-xs text-muted mt-2">Total de registros financeiros</p>
            </div>

        </section>

        <!-- Taxa de saldo -->
        <section class="bg-panel border border-slate-800 rounded-2xl p-5 mb-8">

            <div class="flex justify-between items-center mb-3">
                <div>
                    <h3 class="font-bold">Percentual restante das receitas</h3>
                    <p class="text-xs text-muted mt-1">
                        Quanto sobrou em relação ao total recebido.
                    </p>
                </div>

                <span class="font-bold <?= $percentualEconomizado >= 0 ? 'text-green-400' : 'text-red-400' ?>">
                    <?= number_format($percentualEconomizado, 1, ',', '.') ?>%
                </span>
            </div>

            <div class="h-3 bg-slate-800 rounded-full overflow-hidden">
                <div
                    class="h-full rounded-full <?= $saldo >= 0 ? 'bg-accent' : 'bg-red-500' ?>"
                    style="width: <?= min(100, max(0, $percentualEconomizado)) ?>%">
                </div>
            </div>

            <p class="text-xs text-muted mt-3">
                <?= $receitas > 0
                    ? 'Indicador calculado sobre todas as receitas cadastradas.'
                    : 'Cadastre receitas para calcular esse indicador.' ?>
            </p>

        </section>

        <!-- Gráficos -->
        <section class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">

            <!-- Histórico -->
            <div class="bg-panel border border-slate-800 rounded-2xl p-5 md:p-6">

                <h3 class="font-bold text-lg">Evolução financeira</h3>

                <p class="text-muted text-sm mt-1 mb-6">
                    Comparação das movimentações ao longo do tempo.
                </p>

                <div class="relative h-80">
                    <canvas id="graficoHistorico"></canvas>
                </div>

            </div>

            <!-- Distribuição -->
            <div class="bg-panel border border-slate-800 rounded-2xl p-5 md:p-6">

                <h3 class="font-bold text-lg">Distribuição das despesas</h3>

                <p class="text-muted text-sm mt-1 mb-6">
                    Veja quais categorias concentram seus gastos.
                </p>

                <?php if (count($categorias) > 0): ?>

                    <div class="relative h-80">
                        <canvas id="graficoDespesas"></canvas>
                    </div>

                <?php else: ?>

                    <div class="h-80 flex flex-col items-center justify-center text-center">
                        <i data-lucide="chart-pie" class="w-12 h-12 text-slate-600 mb-3"></i>
                        <p class="text-muted">Nenhuma despesa cadastrada.</p>
                    </div>

                <?php endif; ?>

            </div>

        </section>

        <!-- Categorias -->
        <section class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">

            <div class="bg-panel border border-slate-800 rounded-2xl p-5">

                <h3 class="font-bold text-lg mb-5">Maiores despesas</h3>

                <?php if (count($categorias) > 0): ?>

                    <div class="space-y-5">

                        <?php foreach (array_slice($categorias, 0, 5) as $categoria): ?>

                            <?php
                            $valor = (float)$categoria['total'];
                            $porcentagem = $despesas > 0
                                ? ($valor / $despesas) * 100
                                : 0;
                            ?>

                            <div>
                                <div class="flex justify-between gap-3 text-sm mb-2">
                                    <span class="font-medium">
                                        <?= htmlspecialchars($categoria['categoria']) ?>
                                    </span>

                                    <span class="text-red-400 font-semibold">
                                        <?= moeda($valor) ?>
                                    </span>
                                </div>

                                <div class="h-2 bg-slate-800 rounded-full overflow-hidden">
                                    <div class="h-full bg-red-400 rounded-full"
                                         style="width: <?= min(100, $porcentagem) ?>%">
                                    </div>
                                </div>

                                <p class="text-xs text-muted mt-1">
                                    <?= number_format($porcentagem, 1, ',', '.') ?>% das despesas
                                </p>
                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <p class="text-muted text-sm">Sem despesas cadastradas.</p>

                <?php endif; ?>

            </div>

            <div class="bg-panel border border-slate-800 rounded-2xl p-5">

                <h3 class="font-bold text-lg mb-5">Principais receitas</h3>

                <?php if (count($categoriasReceitas) > 0): ?>

                    <div class="space-y-5">

                        <?php foreach (array_slice($categoriasReceitas, 0, 5) as $categoria): ?>

                            <?php
                            $valor = (float)$categoria['total'];
                            $porcentagem = $receitas > 0
                                ? ($valor / $receitas) * 100
                                : 0;
                            ?>

                            <div>
                                <div class="flex justify-between gap-3 text-sm mb-2">
                                    <span class="font-medium">
                                        <?= htmlspecialchars($categoria['categoria']) ?>
                                    </span>

                                    <span class="text-green-400 font-semibold">
                                        <?= moeda($valor) ?>
                                    </span>
                                </div>

                                <div class="h-2 bg-slate-800 rounded-full overflow-hidden">
                                    <div class="h-full bg-accent rounded-full"
                                         style="width: <?= min(100, $porcentagem) ?>%">
                                    </div>
                                </div>

                                <p class="text-xs text-muted mt-1">
                                    <?= number_format($porcentagem, 1, ',', '.') ?>% das receitas
                                </p>
                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <p class="text-muted text-sm">Sem receitas cadastradas.</p>

                <?php endif; ?>

            </div>

        </section>

        <!-- Últimas movimentações -->
        <section class="bg-panel border border-slate-800 rounded-2xl p-5 md:p-6">

            <div class="flex justify-between items-center mb-5">
                <div>
                    <h3 class="font-bold text-lg">Últimas movimentações</h3>
                    <p class="text-muted text-sm mt-1">
                        Seus registros financeiros mais recentes.
                    </p>
                </div>

                <a href="transactions.php"
                   class="text-accent text-sm font-semibold hover:text-green-300">
                    Ver todas
                </a>
            </div>

            <?php if (count($ultimas) > 0): ?>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">

                        <thead class="text-muted border-b border-slate-700">
                            <tr>
                                <th class="py-3">Descrição</th>
                                <th class="py-3">Categoria</th>
                                <th class="py-3">Data</th>
                                <th class="py-3 text-right">Valor</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($ultimas as $item): ?>

                                <tr class="border-b border-slate-800 last:border-0">

                                    <td class="py-4 font-medium">
                                        <?= htmlspecialchars($item['description']) ?>
                                    </td>

                                    <td class="py-4 text-muted">
                                        <?= htmlspecialchars($item['categoria']) ?>
                                    </td>

                                    <td class="py-4 text-muted whitespace-nowrap">
                                        <?= date('d/m/Y', strtotime($item['transaction_date'])) ?>
                                    </td>

                                    <td class="py-4 text-right font-semibold whitespace-nowrap <?= $item['type'] === 'income' ? 'text-green-400' : 'text-red-400' ?>">
                                        <?= $item['type'] === 'income' ? '+' : '-' ?>
                                        <?= moeda($item['amount']) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>
                </div>

            <?php else: ?>

                <p class="text-muted text-sm text-center py-6">
                    Nenhuma movimentação cadastrada.
                </p>

            <?php endif; ?>

        </section>

        <footer class="text-center text-muted text-xs mt-8">
            MoneyFlow • Balanço financeiro acumulado
        </footer>

    </main>

</div>

<script>
    lucide.createIcons();

    Chart.defaults.color = '#8492a6';
    Chart.defaults.font.family = 'Inter';

    const labelsHistorico = <?= json_encode($labelsHistorico) ?>;
    const receitasHistorico = <?= json_encode($receitasHistorico) ?>;
    const despesasHistorico = <?= json_encode($despesasHistorico) ?>;

    const labelsDespesas = <?= json_encode($labelsDespesas, JSON_UNESCAPED_UNICODE) ?>;
    const valoresDespesas = <?= json_encode($valoresDespesas) ?>;

    const cores = <?= json_encode($cores) ?>;

    // Evolução financeira
    new Chart(document.getElementById('graficoHistorico'), {
        type: 'line',

        data: {
            labels: labelsHistorico,

            datasets: [
                {
                    label: 'Receitas',
                    data: receitasHistorico,
                    borderColor: '#22c55e',
                    backgroundColor: 'rgba(34,197,94,0.10)',
                    fill: true,
                    tension: 0.35
                },
                {
                    label: 'Despesas',
                    data: despesasHistorico,
                    borderColor: '#ef4444',
                    backgroundColor: 'rgba(239,68,68,0.08)',
                    fill: true,
                    tension: 0.35
                }
            ]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        padding: 20
                    }
                }
            },

            scales: {
                x: {
                    grid: { display: false }
                },

                y: {
                    beginAtZero: true,
                    grid: { color: '#263247' }
                }
            }
        }
    });

    // Despesas por categoria
    const elementoDespesas = document.getElementById('graficoDespesas');

    if (elementoDespesas && valoresDespesas.length > 0) {

        new Chart(elementoDespesas, {
            type: 'doughnut',

            data: {
                labels: labelsDespesas,

                datasets: [{
                    data: valoresDespesas,
                    backgroundColor: cores,
                    borderColor: '#151f32',
                    borderWidth: 3,
                    hoverOffset: 8
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',

                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            padding: 18
                        }
                    }
                }
            }
        });

    }
</script>

</body>
</html>
