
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

// Filtros
$mes = isset($_GET['mes']) ? (int) $_GET['mes'] : (int) date('m');
$ano = isset($_GET['ano']) ? (int) $_GET['ano'] : (int) date('Y');

if ($mes < 1 || $mes > 12) {
    $mes = (int) date('m');
}

if ($ano < 2000 || $ano > 2100) {
    $ano = (int) date('Y');
}

$inicio = sprintf('%04d-%02d-01', $ano, $mes);
$fim = date('Y-m-t', strtotime($inicio));

// Resumo financeiro
$sql = "
    SELECT
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS receitas,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS despesas,
        COUNT(*) AS quantidade
    FROM transactions
    WHERE user_id = ?
    AND transaction_date BETWEEN ? AND ?
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId, $inicio, $fim]);
$resumo = $stmt->fetch();

$receitas = (float) $resumo['receitas'];
$despesas = (float) $resumo['despesas'];
$saldo = $receitas - $despesas;
$quantidade = (int) $resumo['quantidade'];

// Despesas por categoria
$sql = "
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
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId, $inicio, $fim]);
$despesasCategoria = $stmt->fetchAll();

// Histórico mensal do ano selecionado
$sql = "
    SELECT
        MONTH(transaction_date) AS mes,
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS receitas,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS despesas
    FROM transactions
    WHERE user_id = ?
    AND YEAR(transaction_date) = ?
    GROUP BY MONTH(transaction_date)
    ORDER BY mes
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId, $ano]);
$historicoBanco = $stmt->fetchAll();

$historico = [];

for ($i = 1; $i <= 12; $i++) {
    $historico[$i] = [
        'receitas' => 0,
        'despesas' => 0
    ];
}

foreach ($historicoBanco as $item) {
    $historico[(int) $item['mes']] = [
        'receitas' => (float) $item['receitas'],
        'despesas' => (float) $item['despesas']
    ];
}

// Dados dos gráficos
$nomesMeses = [
    1 => 'Jan', 2 => 'Fev', 3 => 'Mar',
    4 => 'Abr', 5 => 'Mai', 6 => 'Jun',
    7 => 'Jul', 8 => 'Ago', 9 => 'Set',
    10 => 'Out', 11 => 'Nov', 12 => 'Dez'
];

$labelsMeses = [];
$dadosReceitas = [];
$dadosDespesas = [];

foreach ($historico as $numero => $dados) {
    $labelsMeses[] = $nomesMeses[$numero];
    $dadosReceitas[] = $dados['receitas'];
    $dadosDespesas[] = $dados['despesas'];
}

$labelsCategorias = array_column($despesasCategoria, 'categoria');
$valoresCategorias = array_map(
    'floatval',
    array_column($despesasCategoria, 'total')
);

$cores = [
    '#22c55e', '#3b82f6', '#f97316',
    '#a855f7', '#eab308', '#ec4899',
    '#06b6d4', '#64748b'
];

$mesAtual = $nomesMeses[$mes];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Relatórios - MoneyFlow</title>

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
            <h1 class="text-2xl font-bold">Money<span class="text-accent">Flow</span></h1>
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
               class="flex items-center gap-3 p-3 rounded-xl bg-green-500/10 text-accent font-semibold">
                <i data-lucide="chart-no-axes-combined"></i>
                Relatórios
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
    <main class="flex-1 p-5 md:p-8 lg:p-10 overflow-hidden">

        <!-- Cabeçalho -->
        <header class="flex flex-col md:flex-row md:items-center justify-between gap-5 mb-8">

            <div>
                <p class="text-muted text-sm mb-1">Análise financeira</p>
                <h2 class="text-3xl font-bold">Relatórios</h2>
                <p class="text-muted text-sm mt-2">
                    Acompanhe sua evolução financeira.
                </p>
            </div>

            <!-- Filtro -->
            <form method="GET" class="flex flex-wrap gap-3">

                <select name="mes"
                        class="bg-panel border border-slate-700 rounded-xl px-4 py-3 outline-none focus:border-accent">

                    <?php foreach ($nomesMeses as $numero => $nome): ?>
                        <option value="<?= $numero ?>" <?= $mes === $numero ? 'selected' : '' ?>>
                            <?= $nome ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <select name="ano"
                        class="bg-panel border border-slate-700 rounded-xl px-4 py-3 outline-none focus:border-accent">

                    <?php for ($y = (int) date('Y') - 5; $y <= (int) date('Y') + 1; $y++): ?>
                        <option value="<?= $y ?>" <?= $ano === $y ? 'selected' : '' ?>>
                            <?= $y ?>
                        </option>
                    <?php endfor; ?>

                </select>

                <button type="submit"
                        class="bg-accent text-dark font-bold px-5 py-3 rounded-xl hover:bg-green-400 transition">
                    Filtrar
                </button>

            </form>

        </header>

        <div class="mb-6">
            <h3 class="text-lg font-semibold">
                <?= $mesAtual ?> de <?= $ano ?>
            </h3>
            <p class="text-sm text-muted">
                Resumo das movimentações do período selecionado.
            </p>
        </div>

        <!-- Cards -->
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-8">

            <div class="bg-panel border border-slate-800 rounded-2xl p-5">
                <div class="flex justify-between items-center mb-4">
                    <p class="text-muted text-sm">Receitas</p>
                    <i data-lucide="trending-up" class="text-green-400"></i>
                </div>

                <h3 class="text-2xl font-bold text-green-400">
                    R$ <?= number_format($receitas, 2, ',', '.') ?>
                </h3>
            </div>

            <div class="bg-panel border border-slate-800 rounded-2xl p-5">
                <div class="flex justify-between items-center mb-4">
                    <p class="text-muted text-sm">Despesas</p>
                    <i data-lucide="trending-down" class="text-red-400"></i>
                </div>

                <h3 class="text-2xl font-bold text-red-400">
                    R$ <?= number_format($despesas, 2, ',', '.') ?>
                </h3>
            </div>

            <div class="bg-panel border border-slate-800 rounded-2xl p-5">
                <div class="flex justify-between items-center mb-4">
                    <p class="text-muted text-sm">Saldo do período</p>
                    <i data-lucide="wallet" class="text-blue-400"></i>
                </div>

                <h3 class="text-2xl font-bold <?= $saldo >= 0 ? 'text-green-400' : 'text-red-400' ?>">
                    R$ <?= number_format($saldo, 2, ',', '.') ?>
                </h3>
            </div>

            <div class="bg-panel border border-slate-800 rounded-2xl p-5">
                <div class="flex justify-between items-center mb-4">
                    <p class="text-muted text-sm">Transações</p>
                    <i data-lucide="receipt" class="text-purple-400"></i>
                </div>

                <h3 class="text-2xl font-bold">
                    <?= $quantidade ?>
                </h3>
            </div>

        </section>

        <!-- Gráficos -->
        <section class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">

            <!-- Receitas x despesas -->
            <div class="bg-panel border border-slate-800 rounded-2xl p-5 md:p-6">

                <div class="mb-6">
                    <h3 class="font-bold text-lg">Receitas x Despesas</h3>
                    <p class="text-muted text-sm">
                        Comparativo mensal de <?= $ano ?>.
                    </p>
                </div>

                <div class="relative h-72">
                    <canvas id="graficoComparativo"></canvas>
                </div>

            </div>

            <!-- Despesas por categoria -->
            <div class="bg-panel border border-slate-800 rounded-2xl p-5 md:p-6">

                <div class="mb-6">
                    <h3 class="font-bold text-lg">Despesas por categoria</h3>
                    <p class="text-muted text-sm">
                        Distribuição dos gastos em <?= $mesAtual ?>.
                    </p>
                </div>

                <?php if (count($despesasCategoria) > 0): ?>
                    <div class="relative h-72">
                        <canvas id="graficoCategorias"></canvas>
                    </div>
                <?php else: ?>
                    <div class="h-72 flex flex-col items-center justify-center text-center">
                        <i data-lucide="chart-pie" class="w-12 h-12 text-slate-600 mb-3"></i>
                        <p class="text-muted">Nenhuma despesa encontrada.</p>
                        <p class="text-slate-500 text-sm mt-1">
                            Cadastre despesas para visualizar o gráfico.
                        </p>
                    </div>
                <?php endif; ?>

            </div>

        </section>

        <!-- Histórico anual -->
        <section class="bg-panel border border-slate-800 rounded-2xl p-5 md:p-6 mb-8">

            <div class="mb-6">
                <h3 class="font-bold text-lg">Evolução financeira</h3>
                <p class="text-muted text-sm">
                    Histórico de receitas e despesas ao longo de <?= $ano ?>.
                </p>
            </div>

            <div class="relative h-80">
                <canvas id="graficoHistorico"></canvas>
            </div>

        </section>

        <!-- Tabela de categorias -->
        <section class="bg-panel border border-slate-800 rounded-2xl p-5 md:p-6">

            <div class="mb-5">
                <h3 class="font-bold text-lg">Detalhamento das despesas</h3>
                <p class="text-muted text-sm">
                    Gastos organizados por categoria.
                </p>
            </div>

            <?php if (count($despesasCategoria) > 0): ?>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">

                        <thead class="text-muted border-b border-slate-700">
                            <tr>
                                <th class="py-3">Categoria</th>
                                <th class="py-3 text-right">Total</th>
                                <th class="py-3 text-right">Participação</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($despesasCategoria as $categoria): ?>

                                <?php
                                $total = (float) $categoria['total'];
                                $porcentagem = $despesas > 0
                                    ? ($total / $despesas) * 100
                                    : 0;
                                ?>

                                <tr class="border-b border-slate-800 last:border-0">
                                    <td class="py-4 font-medium">
                                        <?= htmlspecialchars($categoria['categoria']) ?>
                                    </td>

                                    <td class="py-4 text-right text-red-400 font-semibold">
                                        R$ <?= number_format($total, 2, ',', '.') ?>
                                    </td>

                                    <td class="py-4 text-right text-muted">
                                        <?= number_format($porcentagem, 1, ',', '.') ?>%
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>
                </div>

            <?php else: ?>

                <p class="text-muted text-sm py-5 text-center">
                    Nenhuma despesa cadastrada neste período.
                </p>

            <?php endif; ?>

        </section>

        <footer class="text-center text-muted text-xs mt-8">
            MoneyFlow • Relatórios financeiros
        </footer>

    </main>

</div>

<script>
    lucide.createIcons();

    Chart.defaults.color = '#8492a6';
    Chart.defaults.font.family = 'Inter';

    const meses = <?= json_encode($labelsMeses) ?>;
    const receitasMensais = <?= json_encode($dadosReceitas) ?>;
    const despesasMensais = <?= json_encode($dadosDespesas) ?>;

    const labelsCategorias = <?= json_encode($labelsCategorias, JSON_UNESCAPED_UNICODE) ?>;
    const valoresCategorias = <?= json_encode($valoresCategorias) ?>;
    const cores = <?= json_encode($cores) ?>;

    // Receitas x despesas
    new Chart(document.getElementById('graficoComparativo'), {
        type: 'bar',
        data: {
            labels: meses,
            datasets: [
                {
                    label: 'Receitas',
                    data: receitasMensais,
                    backgroundColor: '#22c55e',
                    borderRadius: 6
                },
                {
                    label: 'Despesas',
                    data: despesasMensais,
                    backgroundColor: '#ef4444',
                    borderRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { usePointStyle: true, padding: 20 }
                }
            },
            scales: {
                x: { grid: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#263247' }
                }
            }
        }
    });

    // Despesas por categoria
    const elementoCategorias = document.getElementById('graficoCategorias');

    if (elementoCategorias && valoresCategorias.length > 0) {
        new Chart(elementoCategorias, {
            type: 'doughnut',
            data: {
                labels: labelsCategorias,
                datasets: [{
                    data: valoresCategorias,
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

    // Histórico anual
    new Chart(document.getElementById('graficoHistorico'), {
        type: 'line',
        data: {
            labels: meses,
            datasets: [
                {
                    label: 'Receitas',
                    data: receitasMensais,
                    borderColor: '#22c55e',
                    backgroundColor: 'rgba(34,197,94,0.12)',
                    fill: true,
                    tension: 0.35
                },
                {
                    label: 'Despesas',
                    data: despesasMensais,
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
                    labels: { usePointStyle: true, padding: 20 }
                }
            },
            scales: {
                x: { grid: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#263247' }
                }
            }
        }
    });
</script>

</body>
</html>
