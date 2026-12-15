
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

// Quantidade de transações do mês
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

// Despesas por categoria no mês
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

function moeda($valor) {
    return 'R$ ' . number_format((float)$valor, 2, ',', '.');
}

$nome = htmlspecialchars($user['name']);
$primeiroNome = explode(' ', trim($user['name']))[0];
$primeiroNome = htmlspecialchars($primeiroNome);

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

$labelsHistorico = array_column($historico, 'mes');
$receitasHistorico = array_column($historico, 'receitas');
$despesasHistorico = array_column($historico, 'despesas');

$labelsCategorias = array_column($despesasCategorias, 'categoria');
$valoresCategorias = array_map('floatval', array_column($despesasCategorias, 'total'));
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MoneyFlow | Dashboard</title>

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
                   class="flex items-center gap-3 px-4 py-3 rounded-xl bg-accent/10 text-accent font-semibold">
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
                   class="flex items-center gap-3 px-4 py-3 rounded-xl text-muted hover:bg-white/5 hover:text-white transition">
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
                    <p class="font-semibold text-sm truncate"><?= $nome ?></p>
                    <p class="text-xs text-muted">Minha conta</p>
                </div>
            </div>
        </div>

    </aside>

    <!-- CONTEÚDO PRINCIPAL -->
    <main class="flex-1 ml-64 p-8">

        <!-- CABEÇALHO -->
        <header class="flex flex-wrap justify-between items-center gap-4 mb-8">
            <div>
                <h2 class="text-2xl font-bold">
                    Olá, <?= $primeiroNome ?>!
                </h2>
                <p class="text-muted mt-1">
                    Aqui está o resumo das suas finanças.
                </p>
            </div>

            <a href="transactions.php"
               class="inline-flex items-center gap-2 bg-accent hover:bg-green-400 text-dark font-semibold px-5 py-3 rounded-xl transition">
                <i data-lucide="plus" class="w-5 h-5"></i>
                Nova transação
            </a>
        </header>

        <!-- RESUMO FINANCEIRO -->
        <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 mb-8">

            <!-- SALDO -->
            <div class="bg-panel border border-white/5 rounded-2xl p-6">
                <div class="flex justify-between items-center mb-5">
                    <span class="text-muted text-sm">Saldo acumulado</span>
                    <div class="w-10 h-10 rounded-xl bg-blue-500/10 flex items-center justify-center">
                        <i data-lucide="wallet" class="w-5 h-5 text-blue-400"></i>
                    </div>
                </div>

                <h3 class="text-3xl font-bold <?= $saldoTotal >= 0 ? 'text-white' : 'text-red-400' ?>">
                    <?= moeda($saldoTotal) ?>
                </h3>

                <p class="text-xs text-muted mt-2">Resultado de todas as transações</p>
            </div>

            <!-- RECEITAS -->
            <div class="bg-panel border border-white/5 rounded-2xl p-6">
                <div class="flex justify-between items-center mb-5">
                    <span class="text-muted text-sm">Receitas do mês</span>
                    <div class="w-10 h-10 rounded-xl bg-green-500/10 flex items-center justify-center">
                        <i data-lucide="trending-up" class="w-5 h-5 text-green-400"></i>
                    </div>
                </div>

                <h3 class="text-3xl font-bold text-green-400">
                    <?= moeda($receitasMes) ?>
                </h3>

                <p class="text-xs text-muted mt-2"><?= $mesNome ?></p>
            </div>

            <!-- DESPESAS -->
            <div class="bg-panel border border-white/5 rounded-2xl p-6">
                <div class="flex justify-between items-center mb-5">
                    <span class="text-muted text-sm">Despesas do mês</span>
                    <div class="w-10 h-10 rounded-xl bg-red-500/10 flex items-center justify-center">
                        <i data-lucide="trending-down" class="w-5 h-5 text-red-400"></i>
                    </div>
                </div>

                <h3 class="text-3xl font-bold text-red-400">
                    <?= moeda($despesasMes) ?>
                </h3>

                <p class="text-xs text-muted mt-2"><?= $mesNome ?></p>
            </div>

        </section>

        <!-- INFORMAÇÕES DO MÊS -->
        <section class="bg-panel border border-white/5 rounded-2xl p-6 mb-8">
            <div class="flex flex-wrap justify-between items-center gap-3">
                <div>
                    <h3 class="font-bold text-lg">Movimentação do mês</h3>
                    <p class="text-sm text-muted mt-1">
                        Resumo das suas movimentações em <?= $mesNome ?>.
                    </p>
                </div>

                <div class="text-sm text-muted">
                    <span class="text-white font-semibold"><?= $totalTransacoes ?></span>
                    transações registradas
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-6">

                <div>
                    <p class="text-sm text-muted mb-1">Total de receitas</p>
                    <p class="text-xl font-bold text-green-400"><?= moeda($receitasMes) ?></p>
                </div>

                <div>
                    <p class="text-sm text-muted mb-1">Total de despesas</p>
                    <p class="text-xl font-bold text-red-400"><?= moeda($despesasMes) ?></p>
                </div>

                <div>
                    <p class="text-sm text-muted mb-1">Resultado do mês</p>
                    <p class="text-xl font-bold <?= ($receitasMes - $despesasMes) >= 0 ? 'text-green-400' : 'text-red-400' ?>">
                        <?= moeda($receitasMes - $despesasMes) ?>
                    </p>
                </div>

            </div>
        </section>

        <!-- GRÁFICOS -->
        <section class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-8">

            <div class="xl:col-span-2 bg-panel border border-white/5 rounded-2xl p-6">
                <div class="mb-6">
                    <h3 class="font-bold text-lg">Evolução financeira</h3>
                    <p class="text-sm text-muted mt-1">Receitas e despesas dos últimos 6 meses</p>
                </div>

                <div class="h-72">
                    <canvas id="graficoHistorico"></canvas>
                </div>
            </div>

            <div class="bg-panel border border-white/5 rounded-2xl p-6">
                <div class="mb-6">
                    <h3 class="font-bold text-lg">Despesas por categoria</h3>
                    <p class="text-sm text-muted mt-1">Distribuição no mês atual</p>
                </div>

                <?php if (count($despesasCategorias) > 0): ?>
                    <div class="h-56">
                        <canvas id="graficoCategorias"></canvas>
                    </div>

                    <div class="mt-5 space-y-3">
                        <?php foreach ($despesasCategorias as $categoria): ?>
                            <div class="flex justify-between items-center gap-3 text-sm">
                                <span class="text-muted truncate">
                                    <?= htmlspecialchars($categoria['categoria']) ?>
                                </span>
                                <span class="font-semibold whitespace-nowrap">
                                    <?= moeda($categoria['total']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="h-56 flex flex-col items-center justify-center text-center">
                        <i data-lucide="pie-chart" class="w-10 h-10 text-muted mb-3"></i>
                        <p class="text-muted text-sm">Nenhuma despesa registrada neste mês.</p>
                    </div>
                <?php endif; ?>
            </div>

        </section>

        <!-- ÚLTIMAS TRANSAÇÕES -->
        <section class="bg-panel border border-white/5 rounded-2xl p-6">

            <div class="flex flex-wrap justify-between items-center gap-3 mb-6">
                <div>
                    <h3 class="font-bold text-lg">Últimas transações</h3>
                    <p class="text-sm text-muted mt-1">Suas movimentações mais recentes.</p>
                </div>

                <a href="transactions.php"
                   class="text-accent text-sm font-semibold hover:text-green-400 transition">
                    Ver todas
                </a>
            </div>

            <?php if (count($ultimasTransacoes) > 0): ?>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="text-muted border-b border-white/5">
                                <th class="pb-4 font-medium">Descrição</th>
                                <th class="pb-4 font-medium">Categoria</th>
                                <th class="pb-4 font-medium">Data</th>
                                <th class="pb-4 font-medium text-right">Valor</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($ultimasTransacoes as $transacao): ?>
                                <tr class="border-b border-white/5 last:border-0">
                                    <td class="py-4 font-medium">
                                        <?= htmlspecialchars($transacao['description']) ?>
                                    </td>

                                    <td class="py-4 text-muted">
                                        <?= htmlspecialchars($transacao['category_name'] ?? 'Sem categoria') ?>
                                    </td>

                                    <td class="py-4 text-muted whitespace-nowrap">
                                        <?= date('d/m/Y', strtotime($transacao['transaction_date'])) ?>
                                    </td>

                                    <td class="py-4 text-right font-semibold whitespace-nowrap <?= $transacao['type'] === 'income' ? 'text-green-400' : 'text-red-400' ?>">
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
                    <i data-lucide="receipt" class="w-10 h-10 text-muted mx-auto mb-3"></i>
                    <p class="text-muted">Nenhuma transação registrada ainda.</p>

                    <a href="transactions.php"
                       class="inline-flex items-center gap-2 mt-4 text-accent font-semibold hover:text-green-400">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        Adicionar primeira transação
                    </a>
                </div>

            <?php endif; ?>

        </section>

        <footer class="text-center text-muted text-xs py-8">
            MoneyFlow © <?= date('Y') ?> — Controle suas finanças com inteligência.
        </footer>

    </main>

</div>

<script>
    lucide.createIcons();

    // Gráfico de evolução financeira
    const historicoLabels = <?= json_encode($labelsHistorico) ?>;
    const receitasHistorico = <?= json_encode($receitasHistorico) ?>;
    const despesasHistorico = <?= json_encode($despesasHistorico) ?>;

    new Chart(document.getElementById('graficoHistorico'), {
        type: 'bar',
        data: {
            labels: historicoLabels,
            datasets: [
                {
                    label: 'Receitas',
                    data: receitasHistorico,
                    backgroundColor: '#22c55e',
                    borderRadius: 6
                },
                {
                    label: 'Despesas',
                    data: despesasHistorico,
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
                    ticks: { color: '#8492a6' },
                    grid: { display: false }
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
    const categoriasLabels = <?= json_encode($labelsCategorias) ?>;
    const categoriasValores = <?= json_encode($valoresCategorias) ?>;

    const elementoCategorias = document.getElementById('graficoCategorias');

    if (elementoCategorias && categoriasLabels.length > 0) {
        new Chart(elementoCategorias, {
            type: 'doughnut',
            data: {
                labels: categoriasLabels,
                datasets: [{
                    data: categoriasValores,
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
                        display: false
                    }
                },
                cutout: '70%'
            }
        });
    }
</script>

</body>
</html>
