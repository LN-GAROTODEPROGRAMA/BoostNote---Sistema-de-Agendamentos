<?php
// master_feedbacks.php - GESTÃO CENTRALIZADA DE FEEDBACKS (NÍVEL 3)

session_start();
include 'conexao.php'; 

// 1. SEGURANÇA CRÍTICA: RESTRINGIR ACESSO AO NÍVEL 3
if (!isset($_SESSION['usuario_nivel']) || $_SESSION['usuario_nivel'] != 3) {
    header("Location: login.php");
    exit();
}

// Cabeçalhos para prevenir cache
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

$nome_master = isset($_SESSION['usuario_nome']) ? htmlspecialchars($_SESSION['usuario_nome']) : 'Master Admin';
$mensagem = '';
$mensagem_tipo = 'green';
$feedbacks = [];

// Mapeamento de status para exibição e cores (alinhado com feedbacks.php, mas adaptado para o tema escuro)
$status_map = [
    1 => ['texto' => 'Novo (Aberto)', 'cor' => 'bg-blue-600', 'icone' => 'bi-chat-dots', 'cor_texto' => 'text-blue-200'],
    2 => ['texto' => 'Em Análise', 'cor' => 'bg-yellow-600', 'icone' => 'bi-hourglass-split', 'cor_texto' => 'text-yellow-200'],
    3 => ['texto' => 'Resolvido/Fechado', 'cor' => 'bg-green-600', 'icone' => 'bi-check-circle', 'cor_texto' => 'text-green-200'],
    4 => ['texto' => 'Rejeitado', 'cor' => 'bg-red-600', 'icone' => 'bi-x-circle', 'cor_texto' => 'text-red-200'],
];

// =========================================================================
// LÓGICA DE AÇÃO (Alterar Status do Feedback)
// =========================================================================
if (isset($_GET['action']) && isset($_GET['feedback_id'])) {
    $feedback_id = intval($_GET['feedback_id']);
    $acao = $_GET['action'];

    $novo_status = 0;
    // Mapeamento de ações para o ID do status
    if ($acao === 'analise') { $novo_status = 2; }
    elseif ($acao === 'resolver') { $novo_status = 3; }
    elseif ($acao === 'rejeitar') { $novo_status = 4; }
    elseif ($acao === 'reabrir') { $novo_status = 1; } // Opção para reabrir um feedback

    if ($novo_status > 0) {
        $sql_update_status = "UPDATE feedbacks SET status = ? WHERE id = ?";
        $stmt_update = $conexao->prepare($sql_update_status);

        if ($stmt_update) {
            $stmt_update->bind_param("ii", $novo_status, $feedback_id);
            if ($stmt_update->execute()) {
                $status_nome = $status_map[$novo_status]['texto'] ?? 'Status Desconhecido';
                $mensagem = "Status do Feedback ID {$feedback_id} alterado para '{$status_nome}' com sucesso.";
                $mensagem_tipo = 'green';
            } else {
                $mensagem = "Erro ao alterar o status do feedback: " . $stmt_update->error;
                $mensagem_tipo = 'red';
            }
            $stmt_update->close();
            // Redireciona para limpar a URL e exibir a mensagem
            header("Location: master_feedbacks.php?msg=" . urlencode($mensagem) . "&type=" . $mensagem_tipo);
            exit();
        }
    }
}

// =========================================================================
// LÓGICA DE LISTAGEM: Busca TODOS os feedbacks
// =========================================================================
$sql_feedbacks = "
    SELECT 
        f.id,
        f.titulo, 
        f.descricao, 
        f.data_envio, 
        f.status, 
        u.nome AS remetente_nome,
        e.nome AS escola_nome
    FROM feedbacks f
    LEFT JOIN usuarios u ON f.usuario_id = u.id
    LEFT JOIN escolas e ON f.escola_id = e.id
    ORDER BY 
        CASE f.status 
            WHEN 1 THEN 1 
            WHEN 2 THEN 2 
            ELSE 3 
        END,
        f.data_envio DESC
";
$resultado_feedbacks = $conexao->query($sql_feedbacks);

if ($resultado_feedbacks) {
    while ($row = $resultado_feedbacks->fetch_assoc()) {
        $feedbacks[] = $row;
    }
}

// Exibe mensagem de ação se vier da URL (após redirecionamento)
if (isset($_GET['msg']) && isset($_GET['type'])) {
    $mensagem = htmlspecialchars($_GET['msg']);
    $mensagem_tipo = htmlspecialchars($_GET['type']);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Admin - Gestão de Feedbacks</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
        }

        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Fundo de Gradiente Animado - PADRÃO MASTER (Escuro) */
        .bg-animated-gradient {
            background: linear-gradient(-45deg, #0f172a, #1e293b, #0f172a, #1e293b);
            background-size: 400% 400%;
            animation: gradientBG 20s ease infinite;
        }

        /* Definição do efeito Glassmorphism */
        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px); 
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 10px 30px 0 rgba(0, 0, 0, 0.4);
        }
        .table-header { 
            background-color: #1e293b; 
        }
        .master-navbar {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px); 
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .scroll-container {
            max-height: 70vh; /* Ajustado para telas maiores */
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.5) transparent;
        }
        .scroll-container::-webkit-scrollbar { width: 8px; }
        .scroll-container::-webkit-scrollbar-thumb {
            background-color: rgba(255, 255, 255, 0.3);
            border-radius: 10px;
        }
    </style>
</head>
<body class="bg-animated-gradient min-h-screen text-white font-sans">

    <header class="master-navbar shadow-xl p-4 flex justify-between items-center sticky top-0 z-10">
        <div class="flex items-center space-x-4">
            <h1 class="text-3xl font-extrabold text-blue-400 drop-shadow-lg">Master Admin <span class="text-lg font-medium text-white/50">/ Feedbacks</span></h1>
        </div>
        <nav class="flex items-center space-x-4">
            <span class="text-white/80">Bem-vindo(a), <strong class="text-blue-300"><?php echo $nome_master; ?></strong></span>
            <a href="tela_master.php" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-full transition-colors duration-300 shadow-lg flex items-center">
                <i class="bi bi-speedometer2 mr-2"></i> Painel Geral
            </a>
            <a href="logout.php" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-full transition-colors duration-300 shadow-lg flex items-center">
                Sair <i class="bi bi-box-arrow-right ml-2"></i>
            </a>
        </nav>
    </header>

    <main class="container mx-auto p-4 md:p-8 pt-10">

        <?php if (!empty($mensagem)): ?>
            <div class="p-4 mb-8 rounded-xl shadow-2xl text-white font-semibold flex justify-between items-center glass-card border 
                <?php echo ($mensagem_tipo === 'green' ? 'bg-green-600/30 border-green-500/50' : 'bg-red-600/30 border-red-500/50'); ?>
                animate-pulse">
                <span>
                    <i class="bi <?php echo ($mensagem_tipo === 'green' ? 'bi-check-circle-fill' : 'bi-x-octagon-fill'); ?> mr-2"></i>
                    <?php echo $mensagem; ?>
                </span>
                <button onclick="this.parentElement.style.display='none'" class="text-white opacity-70 hover:opacity-100 text-xl font-bold">&times;</button>
            </div>
        <?php endif; ?>
        
        <section class="mb-12">
            <h2 class="text-4xl font-bold mb-6 text-white border-b border-blue-500 pb-3 flex justify-between items-center">
                <span><i class="bi bi-chat-left-dots-fill mr-3 text-yellow-400"></i> Gestão de TODOS os Feedbacks (<?php echo count($feedbacks); ?>)</span>
            </h2>
            
            <p class="text-white/70 mb-4 text-lg">Visão completa de todos os feedbacks, sugestões e problemas reportados por todas as escolas. Ordenado por status (Novos primeiro).</p>
            
            <div class="glass-card rounded-2xl shadow-2xl overflow-hidden">
                <div class="scroll-container">
                    <table class="min-w-full divide-y divide-gray-700/50">
                        <thead class="table-header sticky top-0">
                            <tr>
                                <th class="px-3 py-4 text-left text-xs font-semibold text-gray-300 uppercase tracking-wider">ID</th>
                                <th class="px-3 py-4 text-left text-xs font-semibold text-gray-300 uppercase tracking-wider">Escola</th>
                                <th class="px-3 py-4 text-left text-xs font-semibold text-gray-300 uppercase tracking-wider">Remetente</th>
                                <th class="px-3 py-4 text-left text-xs font-semibold text-gray-300 uppercase tracking-wider">Título</th>
                                <th class="px-3 py-4 text-left text-xs font-semibold text-gray-300 uppercase tracking-wider">Descrição (Início)</th>
                                <th class="px-3 py-4 text-left text-xs font-semibold text-gray-300 uppercase tracking-wider">Data</th>
                                <th class="px-3 py-4 text-center text-xs font-semibold text-gray-300 uppercase tracking-wider">Status</th>
                                <th class="px-3 py-4 text-center text-xs font-semibold text-gray-300 uppercase tracking-wider">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700/50">
                            <?php if (!empty($feedbacks)): ?>
                                <?php foreach ($feedbacks as $feedback): 
                                    $status_info = $status_map[$feedback['status']] ?? $status_map[1]; 
                                ?>
                                    <tr class="hover:bg-white/10 transition-colors duration-200">
                                        <td class="px-3 py-4 whitespace-nowrap text-sm font-medium text-white/80"><?php echo $feedback['id']; ?></td>
                                        <td class="px-3 py-4 whitespace-nowrap text-sm font-semibold text-blue-300" title="<?php echo htmlspecialchars($feedback['escola_nome'] ?? 'N/A'); ?>"><?php echo htmlspecialchars($feedback['escola_nome'] ?? 'N/A'); ?></td>
                                        <td class="px-3 py-4 whitespace-nowrap text-sm text-cyan-300/80"><?php echo htmlspecialchars($feedback['remetente_nome'] ?? 'Usuário Removido'); ?></td>
                                        <td class="px-3 py-4 max-w-xs text-sm font-medium truncate text-white/90" title="<?php echo htmlspecialchars($feedback['titulo']); ?>"><?php echo htmlspecialchars($feedback['titulo']); ?></td>
                                        <td class="px-3 py-4 max-w-xs text-sm text-white/70 truncate" title="<?php echo htmlspecialchars($feedback['descricao']); ?>"><?php echo htmlspecialchars(substr($feedback['descricao'], 0, 50)) . (strlen($feedback['descricao']) > 50 ? '...' : ''); ?></td>
                                        <td class="px-3 py-4 whitespace-nowrap text-sm text-white/60"><?php echo date('d/m/Y H:i', strtotime($feedback['data_envio'])); ?></td>
                                        <td class="px-3 py-4 whitespace-nowrap text-center">
                                            <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_info['cor']; ?> <?php echo $status_info['cor_texto']; ?> shadow-md">
                                                <i class="bi <?php echo $status_info['icone']; ?> mr-1"></i>
                                                <?php echo $status_info['texto']; ?>
                                            </span>
                                        </td>
                                        <td class="px-3 py-4 whitespace-nowrap text-center text-base font-medium space-x-2">
                                            
                                            <?php if ($feedback['status'] != 2): ?>
                                                <a href="?action=analise&feedback_id=<?php echo $feedback['id']; ?>" onclick="return confirm('Mudar status do ID <?php echo $feedback['id']; ?> para EM ANÁLISE?')" class="text-yellow-400 hover:text-yellow-300 transition-colors duration-200" title="Marcar como Em Análise"><i class="bi bi-search"></i></a>
                                            <?php endif; ?>

                                            <?php if ($feedback['status'] != 3): ?>
                                                <a href="?action=resolver&feedback_id=<?php echo $feedback['id']; ?>" onclick="return confirm('Mudar status do ID <?php echo $feedback['id']; ?> para RESOLVIDO/FECHADO?')" class="text-green-400 hover:text-green-300 transition-colors duration-200" title="Marcar como Resolvido/Fechado"><i class="bi bi-check-circle"></i></a>
                                            <?php endif; ?>
                                            
                                            <?php if ($feedback['status'] != 4): ?>
                                                <a href="?action=rejeitar&feedback_id=<?php echo $feedback['id']; ?>" onclick="return confirm('Mudar status do ID <?php echo $feedback['id']; ?> para REJEITADO?')" class="text-red-400 hover:text-red-300 transition-colors duration-200" title="Marcar como Rejeitado"><i class="bi bi-x-octagon"></i></a>
                                            <?php endif; ?>

                                            <?php if ($feedback['status'] > 2): // Reabrir se não for Novo ou Em Análise ?>
                                                <a href="?action=reabrir&feedback_id=<?php echo $feedback['id']; ?>" onclick="return confirm('Mudar status do ID <?php echo $feedback['id']; ?> para NOVO/ABERTO?')" class="text-blue-400 hover:text-blue-300 transition-colors duration-200" title="Reabrir Feedback"><i class="bi bi-folder-symlink"></i></a>
                                            <?php endif; ?>

                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="px-6 py-8 text-center text-green-400/80">
                                        <i class="bi bi-check-all text-5xl mb-3"></i>
                                        <p>🎉 Nenhum feedback encontrado no sistema.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </section>

    </main>

    <footer class="text-center p-6 mt-16 text-sm text-white/50 border-t border-gray-700/50 master-navbar">
        &copy; <?php echo date("Y"); ?> BoostNote Master Admin - Gestão de Feedbacks.
    </footer>

</body>
</html>
