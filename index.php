
<?php
session_start();
require_once 'database.php';

date_default_timezone_set('America/Sao_Paulo');

// Identificar Arthur temporariamente
$stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ?");
$stmt->execute(['arthur@bjj.com']);
$user = $stmt->fetch();

if (!$user) {
    die('Usuário não encontrado. Confira o cadastro.');
}

$userId = (int) $user['id'];
$userName = $user['name'];

$inicioMes = date('Y-m-01');
$fimMes = date('Y-m-t');

// Saldo total
$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(
            CASE
                WHEN type = 'income' THEN amount
                WHEN type = 'expense' THEN -amount
                ELSE 0
            END
        ), 0)
    FROM transactions
    WHERE user_id = ?
");
$stmt->execute([$userId]);
$saldo = (float) $stmt->fetchColumn();

// Receitas do mês
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM transactions
    WHERE user_id = ?
    AND type = 'income'
    AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$userId, $inicioMes, $fimMes]);
$receitasMes = (float) $stmt->fetchColumn();

// Despesas do mês
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM transactions
    WHERE user_id = ?
    AND type = 'expense'
    AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$userId, $inicioMes, $fimMes]);
$despesasMes = (float) $stmt->fetchColumn();

// Quantidade de movimentações do mês
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM transactions
    WHERE user_id = ?
    AND transaction_date BETWEEN ? AND ?
");
$stmt->execute([$userId, $inicioMes, $fimMes]);
$totalMovimentacoes = (int) $stmt->fetchColumn();

// Últimas movimentações
$stmt = $pdo->prepare("
    SELECT
        t.*,
        c.name AS category_name,
        c.color AS category_color
    FROM transactions t
    LEFT JOIN categories c ON c.id = t.category_id
    WHERE t.user_id = ?
    ORDER BY t.transaction_date DESC, t.id DESC
    LIMIT 5
");
$stmt->execute([$userId]);
$ultimasTransacoes = $stmt->fetchAll();

// Despesas por categoria no mês
$stmt = $pdo->prepare("
    SELECT
        c.name,
        c.color,
        SUM(t.amount) AS total
    FROM transactions t
    LEFT JOIN categories c ON c.id = t.category_id
    WHERE t.user_id = ?
    AND t.type = 'expense'
    AND t.transaction_date BETWEEN ? AND ?
    GROUP BY c.id, c.name, c.color
    ORDER BY total DESC
");
$stmt->execute([$userId, $inicioMes, $fimMes]);
$despesasCategorias = $stmt->fetchAll();

// Últimos seis meses
$meses = [];
$valoresReceitas = [];
$valoresDespesas = [];

for ($i = 5; $i >= 0; $i--) {
    $mesData = new DateTime("first day of this month");
    $mesData->modify("-$i months");

    $chave = $mesData->format('Y-m');
    $meses[$chave] = $mesData->format('M/Y');
    $valoresReceitas[$chave] = 0;
    $valoresDespesas[$chave] = 0;
}

$dataInicio = array_key_first($meses) . '-01';

$stmt = $pdo->prepare("
    SELECT
        DATE_FORMAT(transaction_date, '%Y-%m') AS mes,
        type,
        SUM(amount) AS total
    FROM transactions
    WHERE user_id = ?
    AND transaction_date >= ?
    AND transaction_date <= ?
    GROUP BY mes, type
    ORDER BY mes
");
$stmt->execute([$userId, $dataInicio, date('Y-m-d')]);
$dadosMensais = $stmt->fetchAll();

foreach ($dadosMensais as $dado) {
    if ($dado['type'] === 'income' && isset($valoresReceitas[$dado['mes']])) {
        $valoresReceitas[$dado['mes']] = (float) $dado['total'];
    }

    if ($dado['type'] === 'expense' && isset($valoresDespesas[$dado['mes']])) {
        $valoresDespesas[$dado['mes']] = (float) $dado['total'];
    }
}

$labelsGrafico = array_values($meses);
$dadosReceitas = array_values($valoresReceitas);
$dadosDespesas = array_values($valoresDespesas);

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function moeda($valor) {
    return 'R$ ' . number_format((float) $valor, 2, ',', '.');
}

$nomeMes = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março',
    4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
    7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro',
    10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];

$mesAtual = $nomeMes[(int) date('n')] . ' de ' . date('Y');
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>MoneyFlow | Dashboard</title>

    <!-- Tailwind CSS -->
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

    <!-- Fonte -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Ícones -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Gráficos -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        .sidebar-link {
            transition: all .2s;
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            background: rgba(34, 197, 94, .10);
            color: #22c55e;
        }

        .chart-container {
            position: relative;
            height: 280px;
        }

        .donut-container {
            position: relative;
            height: 250px;
        }

        .card-hover {
            transition: transform .2s, border-color .2s;
        }

        .card-hover:hover {
            transform: translateY(-3px);
            border-color: #3b4d65;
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

<div class="min-h-screen flex">

    <!-- SIDEBAR -->
    <aside class="hidden lg:flex w-64 shrink-0 bg-[#101a2b] border-r border-slate-800/80 flex-col fixed inset-y-0 left-0 z-30">

        <div class="h-20 flex items-center px-7 border-b border-slate-800/80">
            <div class="w-10 h-10 rounded-xl bg-green-500 flex items-center justify-center mr-3">
                <i data-lucide="wallet" class="w-5 h-5 text-green-950"></i>
            </div>

            <div>
                <h1 class="font-extrabold text-lg tracking-tight">Money<span class="text-accent">Flow</span></h1>
                <p class="text-[9px] text-muted tracking-[2px] font-bold">FINANCE CONTROL</p>
            </div>
        </div>

        <nav class="flex-1 px-4 py-7">

            <p class="text-[10px] text-slate-500 font-bold tracking-widest px-3 mb-4">
                MENU PRINCIPAL
            </p>

            <a href="index.php" class="sidebar-link active flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold mb-2">
                <i data-lucide="layout-dashboard" class="w-4 h-4"></i>
                Dashboard
            </a>

            <a href="transactions.php" class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-xl text-sm text-slate-400 font-medium mb-2">
                <i data-lucide="arrow-left-right" class="w-4 h-4"></i>
                Movimentações
            </a>

            <a href="categories.php" class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-xl text-sm text-slate-400 font-medium mb-2">
                <i data-lucide="tags" class="w-4 h-4"></i>
                Categorias
            </a>

            <a href="reports.php" class="sidebar-link flex items-center gap-3 px-4 py-3 rounded-xl text-sm text-slate-400 font-medium mb-2">
                <i data-lucide="chart-no-axes-combined" class="w-4 h-4"></i>
                Relatórios
            </a>

        </nav>

        <div class="p-4 border-t border-slate-800/80">
            <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-800/50">
                <div class="w-9 h-9 rounded-full bg-green-500/15 flex items-center justify-center text-accent font-bold text-sm">
                    <?= e(strtoupper(substr($userName, 0, 1))) ?>
                </div>

                <div class="min-w-0">
                    <p class="text-sm font-semibold truncate"><?= e($userName) ?></p>
                    <p class="text-[10px] text-muted">Minha conta</p>
                </div>
            </div>
        </div>

    </aside>

    <!-- CONTEÚDO -->
    <main class="flex-1 min-w-0 lg:ml-64">

        <!-- TOPBAR -->
        <header class="h-20 px-5 md:px-8 flex items-center justify-between border-b border-slate-800/80 bg-[#0d1627]/80">

            <div>
                <p class="text-xs text-muted">Bem-vindo de volta,</p>
                <h2 class="font-bold text-lg"><?= e($userName) ?> 👋</h2>
            </div>

            <div class="flex items-center gap-3">

                <span class="hidden sm:flex items-center gap-2 text-xs text-muted bg-slate-800/60 px-3 py-2 rounded-lg">
                    <i data-lucide="calendar-days" class="w-4 h-4"></i>
                    <?= date('d/m/Y') ?>
                </span>

                <a href="transactions.php" class="flex items-center gap-2 bg-accent hover:bg-green-500 text-green-950 text-xs font-bold px-4 py-3 rounded-xl transition">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span class="hidden sm:inline">Nova movimentação</span>
                    <span class="sm:hidden">Adicionar</span>
                </a>

            </div>

        </header>

        <div class="p-5 md:p-8 max-w-[1500px] mx-auto">

            <!-- TÍTULO -->
            <div class="mb-8">
                <span class="text-accent text-[10px] font-extrabold tracking-[2px]">
                    VISÃO GERAL
                </span>

                <h1 class="text-2xl md:text-3xl font-extrabold mt-2 tracking-tight">
                    Seu painel financeiro
                </h1>

                <p class="text-muted text-sm mt-2">
                    Aqui está o resumo da sua vida financeira.
                </p>
            </div>

            <!-- CARDS -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-8">

                <!-- SALDO -->
                <div class="card-hover bg-panel border border-slate-700/60 rounded-2xl p-5">
                    <div class="flex items-center justify-between mb-5">
                        <span class="text-xs text-muted font-medium">Saldo total</span>
                        <div class="w-10 h-10 rounded-xl bg-green-500/10 text-accent flex items-center justify-center">
                            <i data-lucide="wallet" class="w-5 h-5"></i>
                        </div>
                    </div>

                    <h2 class="text-2xl font-extrabold tracking-tight <?= $saldo >= 0 ? 'text-white' : 'text-rose-400' ?>">
                        <?= moeda($saldo) ?>
                    </h2>

                    <p class="text-[11px] text-muted mt-3">
                        Receitas menos despesas acumuladas
                    </p>
                </div>

                <!-- RECEITAS -->
                <div class="card-hover bg-panel border border-slate-700/60 rounded-2xl p-5">
                    <div class="flex items-center justify-between mb-5">
                        <span class="text-xs text-muted font-medium">Receitas do mês</span>
                        <div class="w-10 h-10 rounded-xl bg-green-500/10 text-green-400 flex items-center justify-center">
                            <i data-lucide="trending-up" class="w-5 h-5"></i>
                        </div>
                    </div>

                    <h2 class="text-2xl font-extrabold tracking-tight text-green-400">
                        <?= moeda($receitasMes) ?>
                    </h2>

                    <p class="text-[11px] text-muted mt-3">
                        Entradas em <?= e($mesAtual) ?>
                    </p>
                </div>

                <!-- DESPESAS -->
                <div class="card-hover bg-panel border border-slate-700/60 rounded-2xl p-5">
                    <div class="flex items-center justify-between mb-5">
                        <span class="text-xs text-muted font-medium">Despesas do mês</span>
                        <div class="w-10 h-10 rounded-xl bg-rose-500/10 text-rose-400 flex items-center justify-center">
                            <i data-lucide="trending-down" class="w-5 h-5"></i>
                        </div>
                    </div>

                    <h2 class="text-2xl font-extrabold tracking-tight text-rose-400">
                        <?= moeda($despesasMes) ?>
                    </h2>

                    <p class="text-[11px] text-muted mt-3">
                        Saídas em <?= e($mesAtual) ?>
                    </p>
                </div>

                <!-- MOVIMENTAÇÕES -->
                <div class="card-hover bg-panel border border-slate-700/60 rounded-2xl p-5">
                    <div class="flex items-center justify-between mb-5">
                        <span class="text-xs text-muted font-medium">Movimentações do mês</span>
                        <div class="w-10 h-10 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center">
                            <i data-lucide="arrow-left-right" class="w-5 h-5"></i>
                        </div>
                    </div>

                    <h2 class="text-2xl font-extrabold tracking-tight">
                        <?= $totalMovimentacoes ?>
                    </h2>

                    <p class="text-[11px] text-muted mt-3">
                        Lançamentos neste mês
                    </p>
                </div>

            </div>

            <!-- GRÁFICOS -->
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-8">

                <!-- RECEITAS X DESPESAS -->
                <section class="xl:col-span-2 bg-panel border border-slate-700/60 rounded-2xl p-5 md:p-6">

                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
                        <div>
                            <h2 class="font-bold text-base">Receitas x Despesas</h2>
                            <p class="text-xs text-muted mt-1">Comparativo dos últimos 6 meses</p>
                        </div>

                        <div class="flex items-center gap-4 text-[10px] text-muted">
                            <span class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-green-500"></span>
                                Receitas
                            </span>

                            <span class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-rose-400"></span>
                                Despesas
                            </span>
                        </div>
                    </div>

                    <div class="chart-container">
                        <canvas id="monthlyChart"></canvas>
                    </div>

                </section>

                <!-- DESPESAS POR CATEGORIA -->
                <section class="bg-panel border border-slate-700/60 rounded-2xl p-5 md:p-6">

                    <div class="mb-5">
                        <h2 class="font-bold text-base">Despesas por categoria</h2>
                        <p class="text-xs text-muted mt-1">Distribuição deste mês</p>
                    </div>

                    <?php if (count($despesasCategorias) > 0): ?>

                        <div class="donut-container">
                            <canvas id="categoryChart"></canvas>
                        </div>

                        <div class="space-y-3 mt-5">

                            <?php foreach ($despesasCategorias as $categoria): ?>

                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span
                                            class="w-2.5 h-2.5 rounded-full shrink-0"
                                            style="background: <?= e($categoria['color'] ?: '#64748b') ?>"
                                        ></span>

                                        <span class="text-xs text-slate-300 truncate">
                                            <?= e($categoria['name'] ?? 'Sem categoria') ?>
                                        </span>
                                    </div>

                                    <strong class="text-xs text-slate-200 whitespace-nowrap">
                                        <?= moeda($categoria['total']) ?>
                                    </strong>
                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="h-[250px] flex flex-col items-center justify-center text-center">
                            <i data-lucide="chart-pie" class="w-10 h-10 text-slate-600 mb-4"></i>
                            <p class="text-sm font-semibold text-slate-300">Sem despesas ainda</p>
                            <p class="text-xs text-muted mt-2">As categorias aparecerão aqui.</p>
                        </div>

                    <?php endif; ?>

                </section>

            </div>

            <!-- ÚLTIMAS MOVIMENTAÇÕES -->
            <section class="bg-panel border border-slate-700/60 rounded-2xl p-5 md:p-6">

                <div class="flex items-center justify-between gap-3 mb-6">
                    <div>
                        <h2 class="font-bold text-base">Últimas movimentações</h2>
                        <p class="text-xs text-muted mt-1">Seus lançamentos mais recentes</p>
                    </div>

                    <a href="transactions.php" class="text-xs text-accent font-semibold hover:text-green-300 transition whitespace-nowrap">
                        Ver todas →
                    </a>
                </div>

                <?php if (count($ultimasTransacoes) > 0): ?>

                    <div class="overflow-x-auto">

                        <table class="w-full min-w-[600px] text-left">

                            <thead>
                                <tr class="text-[10px] uppercase tracking-wider text-muted border-b border-slate-700">
                                    <th class="pb-4 font-bold">Descrição</th>
                                    <th class="pb-4 font-bold">Categoria</th>
                                    <th class="pb-4 font-bold">Data</th>
                                    <th class="pb-4 font-bold">Tipo</th>
                                    <th class="pb-4 font-bold text-right">Valor</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($ultimasTransacoes as $item): ?>

                                    <tr class="border-b border-slate-700/50 last:border-0 hover:bg-white/[.02] transition">

                                        <td class="py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-9 h-9 rounded-xl flex items-center justify-center <?= $item['type'] === 'income' ? 'bg-green-500/10 text-green-400' : 'bg-rose-500/10 text-rose-400' ?>">
                                                    <i data-lucide="<?= $item['type'] === 'income' ? 'trending-up' : 'trending-down' ?>" class="w-4 h-4"></i>
                                                </div>

                                                <span class="text-sm font-semibold">
                                                    <?= e($item['description']) ?>
                                                </span>
                                            </div>
                                        </td>

                                        <td class="py-4 text-xs text-slate-400">
                                            <?= e($item['category_name'] ?? 'Sem categoria') ?>
                                        </td>

                                        <td class="py-4 text-xs text-slate-400">
                                            <?= date('d/m/Y', strtotime($item['transaction_date'])) ?>
                                        </td>

                                        <td class="py-4">
                                            <?php if ($item['type'] === 'income'): ?>
                                                <span class="text-[10px] font-bold text-green-400 bg-green-500/10 px-2.5 py-1.5 rounded-full">
                                                    Receita
                                                </span>
                                            <?php else: ?>
                                                <span class="text-[10px] font-bold text-rose-400 bg-rose-500/10 px-2.5 py-1.5 rounded-full">
                                                    Despesa
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="py-4 text-right">
                                            <strong class="text-sm <?= $item['type'] === 'income' ? 'text-green-400' : 'text-rose-400' ?>">
                                                <?= $item['type'] === 'income' ? '+' : '-' ?>
                                                <?= moeda($item['amount']) ?>
                                            </strong>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <div class="py-12 text-center">
                        <div class="w-14 h-14 rounded-2xl bg-slate-800 flex items-center justify-center mx-auto mb-4 text-slate-500">
                            <i data-lucide="receipt" class="w-7 h-7"></i>
                        </div>

                        <h3 class="font-semibold text-sm">Nenhuma movimentação cadastrada</h3>

                        <p class="text-xs text-muted mt-2 mb-5">
                            Comece adicionando sua primeira receita ou despesa.
                        </p>

                        <a href="transactions.php" class="inline-flex items-center gap-2 bg-accent text-green-950 font-bold text-xs px-4 py-3 rounded-xl hover:bg-green-500 transition">
                            <i data-lucide="plus" class="w-4 h-4"></i>
                            Adicionar movimentação
                        </a>
                    </div>

                <?php endif; ?>

            </section>

            <footer class="text-center text-slate-600 text-[11px] mt-8">
                MoneyFlow © <?= date('Y') ?> — Controle financeiro simplificado.
            </footer>

        </div>

    </main>

</div>

<!-- GRÁFICOS -->
<script>
lucide.createIcons();

const labels = <?= json_encode($labelsGrafico, JSON_UNESCAPED_UNICODE) ?>;
const receitas = <?= json_encode($dadosReceitas) ?>;
const despesas = <?= json_encode($dadosDespesas) ?>;

const chartText = '#8492a6';
const chartGrid = 'rgba(132, 146, 166, 0.12)';

// Gráfico mensal
const monthlyCanvas = document.getElementById('monthlyChart');

new Chart(monthlyCanvas, {
    type: 'bar',

    data: {
        labels: labels,

        datasets: [
            {
                label: 'Receitas',
                data: receitas,
                backgroundColor: '#22c55e',
                borderRadius: 6,
                maxBarThickness: 22
            },
            {
                label: 'Despesas',
                data: despesas,
                backgroundColor: '#fb7185',
                borderRadius: 6,
                maxBarThickness: 22
            }
        ]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                display: false
            },

            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.dataset.label + ': ' +
                            Number(context.raw).toLocaleString('pt-BR', {
                                style: 'currency',
                                currency: 'BRL'
                            });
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
                    color: chartText,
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
                grid: {
                    color: chartGrid
                },
                ticks: {
                    color: chartText,
                    font: {
                        size: 10
                    },
                    callback: function(value) {
                        return 'R$ ' + value.toLocaleString('pt-BR');
                    }
                },
                border: {
                    display: false
                }
            }
        }
    }
});

// Gráfico de categorias
<?php if (count($despesasCategorias) > 0): ?>

const categoryLabels = <?= json_encode(array_column($despesasCategorias, 'name'), JSON_UNESCAPED_UNICODE) ?>;
const categoryValues = <?= json_encode(array_map('floatval', array_column($despesasCategorias, 'total'))) ?>;
const categoryColors = <?= json_encode(array_map(function($item) {
    return $item['color'] ?: '#64748b';
}, $despesasCategorias)) ?>;

new Chart(document.getElementById('categoryChart'), {
    type: 'doughnut',

    data: {
        labels: categoryLabels,

        datasets: [{
            data: categoryValues,
            backgroundColor: categoryColors,
            borderColor: '#151f32',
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
                display: false
            },

            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.label + ': ' +
                            Number(context.raw).toLocaleString('pt-BR', {
                                style: 'currency',
                                currency: 'BRL'
                            });
                    }
                }
            }
        }
    }
});

<?php endif; ?>
</script>

</body>
</html>
