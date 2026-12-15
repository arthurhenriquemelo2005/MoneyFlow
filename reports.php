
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

// Filtros de mês e ano
$mes = filter_input(INPUT_GET, 'mes', FILTER_VALIDATE_INT);
$ano = filter_input(INPUT_GET, 'ano', FILTER_VALIDATE_INT);

$mes = ($mes >= 1 && $mes <= 12) ? $mes : (int) date('m');
$ano = ($ano >= 2000 && $ano <= 2100) ? $ano : (int) date('Y');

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

function moeda($valor) {
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

// Resumo do período
$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS receitas,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS despesas,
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

// Comparativo mensal do ano selecionado
$historico = [];

for ($i = 1; $i <= 12; $i++) {
    $inicio = sprintf('%04d-%02d-01', $ano, $i);
    $fim = date('Y-m-t', strtotime($inicio));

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
        'mes' => $meses[$i],
        'receitas' => (float) $dados['receitas'],
        'despesas' => (float) $dados['despesas']
    ];
}

// Despesas por categoria no período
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

// Receitas por categoria no período
$stmt = $pdo->prepare("
    SELECT
        COALESCE(c.name, 'Sem categoria') AS categoria,
        SUM(t.amount) AS total
    FROM transactions t
    LEFT JOIN categories c ON c.id = t.category_id
    WHERE t.user_id = ?
    AND t.type = 'income'
    AND t.transaction_date BETWEEN ? AND ?
    GROUP BY c.id, c.name
    ORDER BY total DESC
");

$stmt->execute([$userId, $inicioMes, $fimMes]);
$receitasCategorias = $stmt->fetchAll();

// Maior despesa do período
$stmt = $pdo->prepare("
    SELECT description, amount, transaction_date
    FROM transactions
    WHERE user_id = ?
    AND type = 'expense'
    AND transaction_date BETWEEN ? AND ?
    ORDER BY amount DESC
    LIMIT 1
");

$stmt->execute([$userId, $inicioMes, $fimMes]);
$maiorDespesa = $stmt->fetch();

// Dados dos gráficos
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

$primeiroNome = htmlspecialchars(
    explode(' ', trim($user['name']))[0]
);

$nomeUsuario = htmlspecialchars($user['name']);
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>MoneyFlow | Relatórios</title>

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

    <!-- MENU LATERAL -->
    <aside class="w-64 bg-panel border-r border-white/5 flex flex-col fixed inset-y-0 left-0 z-40">

        <div class="p-6 border-b border-white/5">
            <div class="flex items-center gap-3">

                <div class="w-10 h-10 rounded-xl bg-accent flex items-center justify-center">
                    <i data-lucide="wallet" class="w-6 h-6 text-dark"></i>
                </div>

                <div>
                    <h1 class="text-xl font-bold">MoneyFlow</h1>
                    <p class="text-xs text-muted">Controle financeiro</p>
                </div>

            </div>
        </div>

        <div class="p-5 flex-1">

            <p class="text-xs uppercase tracking-wider text-muted font-semibold mb-4">
                Menu principal
            </p>

            <nav class="space-y-2">

                <a href="index.php"
                   class="flex items-center gap-3 px-4 py-3 rounded-xl text-muted hover:bg-white/5 hover:text-white transition">

                    <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                    <span>Dashboard</span>

                </a>

                <a href="transactions.php"
                   class="flex items-center gap-3 px-4 py-3 rounded-xl text-muted hover:bg-white/5 hover:text-white transition">

                    <i data-lucide="arrow-left-right" class="w-5 h-5"></i>
                    <span>Transações</span>

                </a>

                <a href="categories.php"
                   class="flex items-center gap-3 px-4 py-3 rounded-xl text-muted hover:bg-white/5 hover:text-white transition">

                    <i data-lucide="tags" class="w-5 h-5"></i>
                    <span>Categorias</span>

                </a>

                <a href="reports.php"
                   class="flex items-center gap-3 px-4 py-3 rounded-xl bg-accent/10 text-accent font-semibold">

                    <i data-lucide="chart-no-axes-combined" class="w-5 h-5"></i>
                    <span>Relatórios</span>

                </a>

                <a href="balance.php"
                   class="flex items-center gap-3 px-4 py-3 rounded-xl text-muted hover:bg-white/5 hover:text-white transition">

                    <i data-lucide="scale" class="w-5 h-5"></i>
                    <span>Balanço</span>

                </a>

            </nav>

        </div>

        <!-- USUÁRIO -->
        <div class="p-5 border-t border-white/5">

            <div class="flex items-center gap-3">

                <div class="w-10 h-10 rounded-full bg-accent/20 flex items-center justify-center text-accent font-bold">
                    <?= strtoupper(substr($user['name'], 0, 1)) ?>
                </div>

                <div class="min-w-0">
                    <p class="font-semibold text-sm truncate">
                        <?= $nomeUsuario ?>
                    </p>

                    <p class="text-xs text-muted">
                        Minha conta
                    </p>
                </div>

            </div>

        </div>

    </aside>

    <!-- CONTEÚDO -->
    <main class="flex-1 ml-64 p-8">

        <!-- CABEÇALHO -->
        <header class="mb-8">

            <h2 class="text-2xl font-bold">
                Relatórios financeiros
            </h2>

            <p class="text-muted mt-1">
                Acompanhe e analise suas movimentações financeiras.
            </p>

        </header>

        <!-- FILTRO -->
        <section class="bg-panel border border-white/5 rounded-2xl p-6 mb-8">

            <form method="GET" class="flex flex-wrap items-end gap-4">

                <div>
                    <label class="block text-sm text-muted mb-2">
                        Mês
                    </label>

                    <select name="mes"
                            class="bg-dark border border-white/10 rounded-xl px-4 py-3 outline-none focus:border-accent">

                        <?php foreach ($meses as $numero => $nomeMes): ?>

                            <option value="<?= $numero ?>"
                                <?= $mes == $numero ? 'selected' : '' ?>>
                                <?= $nomeMes ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div>
                    <label class="block text-sm text-muted mb-2">
                        Ano
                    </label>

                    <input
                        type="number"
                        name="ano"
                        value="<?= $ano ?>"
                        min="2000"
                        max="2100"
                        class="bg-dark border border-white/10 rounded-xl px-4 py-3 outline-none focus:border-accent w-28"
                    >
                </div>

                <button
                    type="submit"
                    class="bg-accent hover:bg-green-400 text-dark font-semibold px-6 py-3 rounded-xl transition flex items-center gap-2">

                    <i data-lucide="filter" class="w-4 h-4"></i>
                    Filtrar

                </button>

                <a href="reports.php"
                   class="text-muted hover:text-white px-3 py-3 transition">
                    Limpar filtros
                </a>

            </form>

        </section>

        <!-- RESUMO -->
        <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">

            <!-- RECEITAS -->
            <div class="bg-panel border border-white/5 rounded-2xl p-6">

                <div class="flex justify-between items-center mb-5">

                    <span class="text-sm text-muted">
                        Receitas
                    </span>

                    <div class="w-10 h-10 rounded-xl bg-green-500/10 flex items-center justify-center">
                        <i data-lucide="trending-up" class="w-5 h-5 text-green-400"></i>
                    </div>

                </div>

                <h3 class="text-2xl font-bold text-green-400">
                    <?= moeda($receitas) ?>
                </h3>

                <p class="text-xs text-muted mt-2">
                    Total de entradas no período
                </p>

            </div>

            <!-- DESPESAS -->
            <div class="bg-panel border border-white/5 rounded-2xl p-6">

                <div class="flex justify-between items-center mb-5">

                    <span class="text-sm text-muted">
                        Despesas
                    </span>

                    <div class="w-10 h-10 rounded-xl bg-red-500/10 flex items-center justify-center">
                        <i data-lucide="trending-down" class="w-5 h-5 text-red-400"></i>
                    </div>

                </div>

                <h3 class="text-2xl font-bold text-red-400">
                    <?= moeda($despesas) ?>
                </h3>

                <p class="text-xs text-muted mt-2">
                    Total de saídas no período
                </p>

            </div>

            <!-- RESULTADO -->
            <div class="bg-panel border border-white/5 rounded-2xl p-6">

                <div class="flex justify-between items-center mb-5">

                    <span class="text-sm text-muted">
                        Resultado
                    </span>

                    <div class="w-10 h-10 rounded-xl bg-blue-500/10 flex items-center justify-center">
                        <i data-lucide="wallet" class="w-5 h-5 text-blue-400"></i>
                    </div>

                </div>

                <h3 class="text-2xl font-bold <?= $saldoPeriodo >= 0 ? 'text-green-400' : 'text-red-400' ?>">
                    <?= moeda($saldoPeriodo) ?>
                </h3>

                <p class="text-xs text-muted mt-2">
                    Receitas menos despesas
                </p>

            </div>

            <!-- TRANSAÇÕES -->
            <div class="bg-panel border border-white/5 rounded-2xl p-6">

                <div class="flex justify-between items-center mb-5">

                    <span class="text-sm text-muted">
                        Transações
                    </span>

                    <div class="w-10 h-10 rounded-xl bg-purple-500/10 flex items-center justify-center">
                        <i data-lucide="receipt" class="w-5 h-5 text-purple-400"></i>
                    </div>

                </div>

                <h3 class="text-2xl font-bold">
                    <?= $quantidade ?>
                </h3>

                <p class="text-xs text-muted mt-2">
                    Movimentações registradas
                </p>

            </div>

        </section>

        <!-- GRÁFICO ANUAL -->
        <section class="bg-panel border border-white/5 rounded-2xl p-6 mb-8">

            <div class="mb-6">

                <h3 class="font-bold text-lg">
                    Comparativo mensal
                </h3>

                <p class="text-sm text-muted mt-1">
                    Receitas e despesas durante <?= $ano ?>.
                </p>

            </div>

            <div class="h-80">
                <canvas id="graficoAnual"></canvas>
            </div>

        </section>

        <!-- CATEGORIAS -->
        <section class="grid grid-cols-1 xl:grid-cols-2 gap-5 mb-8">

            <!-- DESPESAS POR CATEGORIA -->
            <div class="bg-panel border border-white/5 rounded-2xl p-6">

                <h3 class="font-bold text-lg">
                    Despesas por categoria
                </h3>

                <p class="text-sm text-muted mt-1 mb-6">
                    Distribuição das despesas no período.
                </p>

                <?php if (count($despesasCategorias) > 0): ?>

                    <div class="h-64 mb-6">
                        <canvas id="graficoDespesas"></canvas>
                    </div>

                    <div class="space-y-4">

                        <?php foreach ($despesasCategorias as $categoria): ?>

                            <div class="flex justify-between items-center gap-3">

                                <span class="text-sm text-muted">
                                    <?= htmlspecialchars($categoria['categoria']) ?>
                                </span>

                                <span class="font-semibold text-sm">
                                    <?= moeda($categoria['total']) ?>
                                </span>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="h-64 flex flex-col items-center justify-center text-center">
                        <i data-lucide="pie-chart" class="w-10 h-10 text-muted mb-3"></i>
                        <p class="text-muted text-sm">
                            Nenhuma despesa registrada neste período.
                        </p>
                    </div>

                <?php endif; ?>

            </div>

            <!-- RECEITAS POR CATEGORIA -->
            <div class="bg-panel border border-white/5 rounded-2xl p-6">

                <h3 class="font-bold text-lg">
                    Receitas por categoria
                </h3>

                <p class="text-sm text-muted mt-1 mb-6">
                    Distribuição das entradas no período.
                </p>

                <?php if (count($receitasCategorias) > 0): ?>

                    <div class="h-64 mb-6">
                        <canvas id="graficoReceitas"></canvas>
                    </div>

                    <div class="space-y-4">

                        <?php foreach ($receitasCategorias as $categoria): ?>

                            <div class="flex justify-between items-center gap-3">

                                <span class="text-sm text-muted">
                                    <?= htmlspecialchars($categoria['categoria']) ?>
                                </span>

                                <span class="font-semibold text-sm">
                                    <?= moeda($categoria['total']) ?>
                                </span>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="h-64 flex flex-col items-center justify-center text-center">
                        <i data-lucide="chart-pie" class="w-10 h-10 text-muted mb-3"></i>
                        <p class="text-muted text-sm">
                            Nenhuma receita registrada neste período.
                        </p>
                    </div>

                <?php endif; ?>

            </div>

        </section>

        <!-- MAIOR DESPESA -->
        <?php if ($maiorDespesa): ?>

            <section class="bg-panel border border-white/5 rounded-2xl p-6 mb-8">

                <div class="flex items-center gap-4">

                    <div class="w-12 h-12 rounded-xl bg-red-500/10 flex items-center justify-center">
                        <i data-lucide="alert-circle" class="w-6 h-6 text-red-400"></i>
                    </div>

                    <div class="flex-1">

                        <p class="text-sm text-muted">
                            Maior despesa do período
                        </p>

                        <h3 class="font-semibold mt-1">
                            <?= htmlspecialchars($maiorDespesa['description']) ?>
                        </h3>

                        <p class="text-xs text-muted mt-1">
                            <?= date('d/m/Y', strtotime($maiorDespesa['transaction_date'])) ?>
                        </p>

                    </div>

                    <p class="text-xl font-bold text-red-400">
                        <?= moeda($maiorDespesa['amount']) ?>
                    </p>

                </div>

            </section>

        <?php endif; ?>

        <footer class="text-center text-muted text-xs py-8">
            MoneyFlow © <?= date('Y') ?> — Controle suas finanças com inteligência.
        </footer>

    </main>

</div>

<script>
lucide.createIcons();

// Dados do gráfico anual
const meses = <?= json_encode($labelsHistorico) ?>;
const receitas = <?= json_encode($valoresReceitas) ?>;
const despesas = <?= json_encode($valoresDespesas) ?>;

new Chart(document.getElementById('graficoAnual'), {
    type: 'bar',

    data: {
        labels: meses,

        datasets: [
            {
                label: 'Receitas',
                data: receitas,
                backgroundColor: '#22c55e',
                borderRadius: 6
            },
            {
                label: 'Despesas',
                data: despesas,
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
                labels: {
                    color: '#8492a6'
                }
            }
        },

        scales: {
            x: {
                ticks: {
                    color: '#8492a6'
                },
                grid: {
                    display: false
                }
            },

            y: {
                beginAtZero: true,
                ticks: {
                    color: '#8492a6',
                    callback: value => 'R$ ' + value
                },
                grid: {
                    color: 'rgba(255,255,255,0.05)'
                }
            }
        }
    }
});

// Gráfico de despesas por categoria
const labelsDespesas = <?= json_encode($labelsDespesas) ?>;
const dadosDespesas = <?= json_encode($valoresDespesasCategorias) ?>;

if (labelsDespesas.length > 0) {

    new Chart(document.getElementById('graficoDespesas'), {
        type: 'doughnut',

        data: {
            labels: labelsDespesas,

            datasets: [{
                data: dadosDespesas,

                backgroundColor: [
                    '#22c55e',
                    '#3b82f6',
                    '#f59e0b',
                    '#ef4444',
                    '#8b5cf6',
                    '#06b6d4',
                    '#ec4899',
                    '#64748b'
                ],

                borderColor: '#151f32',
                borderWidth: 3
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#8492a6',
                        padding: 15
                    }
                }
            },

            cutout: '65%'
        }
    });

}

// Gráfico de receitas por categoria
const labelsReceitas = <?= json_encode($labelsReceitas) ?>;
const dadosReceitas = <?= json_encode($valoresReceitasCategorias) ?>;

if (labelsReceitas.length > 0) {

    new Chart(document.getElementById('graficoReceitas'), {
        type: 'doughnut',

        data: {
            labels: labelsReceitas,

            datasets: [{
                data: dadosReceitas,

                backgroundColor: [
                    '#22c55e',
                    '#3b82f6',
                    '#f59e0b',
                    '#8b5cf6',
                    '#06b6d4',
                    '#ec4899',
                    '#64748b'
                ],

                borderColor: '#151f32',
                borderWidth: 3
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#8492a6',
                        padding: 15
                    }
                }
            },

            cutout: '65%'
        }
    });

}
</script>

</body>
</html>
