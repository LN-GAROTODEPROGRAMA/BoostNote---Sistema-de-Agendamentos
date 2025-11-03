<?php
// tela_master.php - MASTER ADMIN (NÍVEL 3)
// CORREÇÃO: Alinhamento das consultas de problemas/feedbacks para usar a tabela 'feedbacks'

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

// =========================================================================
// FUNÇÕES DE BUSCA DE DADOS ESTRATÉGICOS (KPIs)
// =========================================================================

// Busca o Total de Escolas Ativas
function getTotalEscolas($conexao) {
    $sql = "SELECT COUNT(id) AS total FROM escolas WHERE status = 'ativa'";
    $resultado = $conexao->query($sql);
    return $resultado->fetch_assoc()['total'] ?? 0;
}

// Busca o Total de Usuários (Todos os Níveis, exceto Nível 3)
function getTotalUsuarios($conexao) {
    // Conta todos os usuários, exceto o Nível 3 para métrica de uso
    $sql = "SELECT COUNT(id) AS total FROM usuarios WHERE nivel != 3";
    $resultado = $conexao->query($sql);
    return $resultado->fetch_assoc()['total'] ?? 0;
}

// CORREÇÃO APLICADA AQUI: Busca o Total de Feedbacks Abertos (status = 1 ou 2 na tabela feedbacks)
function getTotalProblemasAbertos($conexao) {
    // Usa a tabela 'feedbacks' e considera como "aberto" os status 1 (Novo) e 2 (Em Análise)
    $sql = "SELECT COUNT(id) AS total FROM feedbacks WHERE status IN (1, 2)";
    $resultado = $conexao->query($sql);
    return $resultado->fetch_assoc()['total'] ?? 0;
}

$total_escolas = getTotalEscolas($conexao);
$total_usuarios = getTotalUsuarios($conexao);
$total_problemas = getTotalProblemasAbertos($conexao);

// =========================================================================
// LÓGICA DE AÇÃO (Alterar Status da Escola - Ativar/Inativar)
// =========================================================================
if (isset($_GET['action']) && isset($_GET['id'])) {
    $escola_id_acao = intval($_GET['id']);
    $acao = $_GET['action'];

    $novo_status = '';
    if ($acao === 'ativar') {
        $novo_status = 'ativa';
    } elseif ($acao === 'inativar') {
        $novo_status = 'inativa';
    }

    if (!empty($novo_status)) {
        // Usa Prepared Statement para segurança
        $sql_update_status = "UPDATE escolas SET status = ? WHERE id = ?";
        $stmt_update = $conexao->prepare($sql_update_status);

        if ($stmt_update) {
            $stmt_update->bind_param("si", $novo_status, $escola_id_acao);
            if ($stmt_update->execute()) {
                $mensagem = "Status da Escola ID {$escola_id_acao} alterado para '{$novo_status}' com sucesso.";
                $mensagem_tipo = 'green';
            } else {
                $mensagem = "Erro ao alterar o status da escola: " . $stmt_update->error;
                $mensagem_tipo = 'red';
            }
            $stmt_update->close();
            // Redireciona para limpar a URL e evitar reenvio do formulário/ação
            header("Location: tela_master.php?msg=" . urlencode($mensagem) . "&type=" . $mensagem_tipo);
            exit();
        }
    }
}

// Busca a lista de escolas para a tabela
$sql_escolas = "SELECT id, nome, data_cadastro, status FROM escolas ORDER BY data_cadastro DESC";
$resultado_escolas = $conexao->query($sql_escolas);

// Exibe mensagem de ação se vier da URL (após redirecionamento)
if (isset($_GET['msg']) && isset($_GET['type'])) {
    $mensagem = htmlspecialchars($_GET['msg']);
    $mensagem_tipo = htmlspecialchars($_GET['type']);
}

// CORREÇÃO APLICADA AQUI: Busca a lista MÍNIMA de problemas/feedbacks
// Agora busca na tabela 'feedbacks' e filtra pelos status 1 ou 2
$sql_problemas_mini = "
    SELECT 
        f.id,
        f.escola_id, 
        f.descricao, 
        f.data_envio AS data_registro /* data_envio é a coluna correta na tabela feedbacks */
    FROM feedbacks f
    WHERE f.status IN (1, 2) /* 1: Novo/Aberto, 2: Em Análise */
    ORDER BY f.data_envio DESC 
    LIMIT 5";

$resultado_problemas_mini = $conexao->query($sql_problemas_mini);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Admin - Visão Geral do Sistema</title>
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

        /* Fundo de Gradiente Animado (Do exemplo) */
        .bg-animated-gradient {
            background: linear-gradient(-45deg, #0f172a, #1e293b, #0f172a, #1e293b); /* Cores mais sóbrias/escuras para Master */
            background-size: 400% 400%;
            animation: gradientBG 20s ease infinite;
        }

        /* Definição do efeito Glassmorphism */
        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px); 
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 10px 30px 0 rgba(0, 0, 0, 0.4);
            transition: all 0.3s ease-in-out;
        }

        .card-effect:hover { 
            transform: translateY(-5px); 
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
        }

        .table-header { 
            background-color: #1e293b; /* Cor de fundo da tabela mais escura */
        }
        
        /* Estilo da Navbar mais clean */
        .master-navbar {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px); 
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .kpi-title {
            color: #93c5fd; /* light-blue-300 */
        }
    </style>
</head>
<body class="bg-animated-gradient min-h-screen text-white font-sans">

    <header class="master-navbar shadow-xl p-4 flex justify-between items-center sticky top-0 z-10">
        <h1 class="text-3xl font-extrabold text-blue-400 drop-shadow-lg">BoostNote <span class="text-lg font-medium text-white/50">MASTER</span></h1>
        <nav class="flex items-center space-x-4">
            <span class="text-white/80">Bem-vindo(a), <strong class="text-blue-300"><?php echo $nome_master; ?></strong></span>
            <a href="logout.php" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2 px-4 rounded-full transition-colors duration-300 shadow-lg">Sair <i class="bi bi-box-arrow-right"></i></a>
        </nav>
    </header>

    <main class="container mx-auto p-4 md:p-8 pt-10">

        <?php if (!empty($mensagem)): ?>
            <div class="p-4 mb-6 rounded-xl shadow-2xl text-white font-semibold flex justify-between items-center glass-card border 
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
            <h2 class="text-4xl font-bold mb-8 text-white border-b border-blue-500 pb-3">
                <i class="bi bi-graph-up-arrow mr-3 text-blue-400"></i> Visão Estratégica Global
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                
                <div class="glass-card p-6 rounded-3xl border-l-8 border-blue-500 card-effect">
                    <p class="text-sm font-semibold kpi-title uppercase tracking-wider">Escolas Ativas</p>
                    <p class="text-5xl font-extrabold mt-2 text-blue-300"><?php echo $total_escolas; ?></p>
                    <p class="text-sm text-white/70 mt-3">Total de tenants ativos na plataforma.</p>
                </div>

                <div class="glass-card p-6 rounded-3xl border-l-8 border-teal-500 card-effect">
                    <p class="text-sm font-semibold kpi-title uppercase tracking-wider text-teal-400">Usuários Ativos (Escolas)</p>
                    <p class="text-5xl font-extrabold mt-2 text-teal-300"><?php echo $total_usuarios; ?></p>
                    <p class="text-sm text-white/70 mt-3">Professores e Administradores (Nível 0 & 1).</p>
                </div>

                <div class="glass-card p-6 rounded-3xl border-l-8 border-yellow-500 card-effect">
                    <p class="text-sm font-semibold kpi-title uppercase tracking-wider text-yellow-400">Feedbacks Pendentes</p>
                    <p class="text-5xl font-extrabold mt-2 text-yellow-300"><?php echo $total_problemas; ?></p>
                    <p class="text-sm text-white/70 mt-3">Relatos de melhoria ou problemas no sistema (Novo/Em Análise).</p>
                </div>
            </div>
        </section>

        <section class="mb-12">
            <h2 class="text-4xl font-bold mb-6 text-white border-b border-blue-500 pb-3 flex justify-between items-center">
                <span><i class="bi bi-building-gear mr-3 text-blue-400"></i> Gerenciar Escolas (Tenants)</span>
                <a href="cadastrar_escola.php" class="bg-blue-600 hover:bg-blue-700 text-white py-3 px-6 rounded-full font-semibold transition-colors duration-300 text-base shadow-xl hover:shadow-blue-500/50">
                    <i class="bi bi-plus-circle-fill mr-2"></i> Cadastrar Nova Escola
                </a>
            </h2>
            
            <div class="glass-card rounded-2xl shadow-2xl overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-700/50">
                    <thead class="table-header">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-300 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-300 uppercase tracking-wider">Nome da Escola</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-300 uppercase tracking-wider">Membro Desde</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-300 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-4 text-center text-xs font-semibold text-gray-300 uppercase tracking-wider">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700/50">
                        <?php if ($resultado_escolas && $resultado_escolas->num_rows > 0): ?>
                            <?php while ($escola = $resultado_escolas->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-white/80"><?php echo $escola['id']; ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-blue-300"><?php echo htmlspecialchars($escola['nome']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-white/70"><?php echo date('d/m/Y', strtotime($escola['data_cadastro'])); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php 
                                            $status_class = $escola['status'] === 'ativa' ? 'bg-green-600' : 'bg-red-600';
                                            $status_text = $escola['status'] === 'ativa' ? 'Ativa' : ($escola['status'] === 'inativa' ? 'Inativa' : 'Suspensa');
                                        ?>
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $status_class; ?> text-white shadow-md">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center text-base font-medium space-x-3">
                                        <a href="editar_escola.php?id=<?php echo $escola['id']; ?>" class="text-cyan-400 hover:text-cyan-300 transition-colors duration-200" title="Editar Detalhes"><i class="bi bi-pencil-square"></i></a>
                                        
                                        <?php if ($escola['status'] === 'ativa'): ?>
                                            <a href="?action=inativar&id=<?php echo $escola['id']; ?>" onclick="return confirm('Tem certeza que deseja INATIVAR a escola <?php echo $escola['nome']; ?>?')" class="text-red-400 hover:text-red-300 transition-colors duration-200" title="Inativar/Suspender"><i class="bi bi-x-octagon-fill"></i></a>
                                        <?php else: ?>
                                            <a href="?action=ativar&id=<?php echo $escola['id']; ?>" onclick="return confirm('Tem certeza que deseja ATIVAR a escola <?php echo $escola['nome']; ?>?')" class="text-green-400 hover:text-green-300 transition-colors duration-200" title="Ativar Escola"><i class="bi bi-check-circle-fill"></i></a>
                                        <?php endif; ?>

                                        <a href="master_impersonate.php?escola_id=<?php echo $escola['id']; ?>" target="_blank" class="text-purple-400 hover:text-purple-300 transition-colors duration-200" title="Logar Como ADM da Escola (Suporte)"><i class="bi bi-box-arrow-in-right"></i></a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-white/70">Nenhuma escola cadastrada ainda. Use o botão "Cadastrar Nova Escola".</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        
        <section>
            <h2 class="text-4xl font-bold mb-6 text-white border-b border-blue-500 pb-3 flex justify-between items-center">
                <span><i class="bi bi-chat-left-dots-fill mr-3 text-yellow-400"></i> Últimos Feedbacks / Relatos do Sistema</span>
                <a href="master_feedbacks_detalhe.php" class="bg-yellow-600 hover:bg-yellow-700 text-white py-3 px-6 rounded-full font-semibold transition-colors duration-300 text-base shadow-xl hover:shadow-yellow-500/50">
                    <i class="bi bi-search mr-2"></i> Ver TODOS os Relatos
                </a>
            </h2>
            
            <p class="text-white/70 mb-4 text-lg">Lista rápida dos últimos 5 relatos de feedback, sugestões ou problemas no sistema, em qualquer escola, com status 'Novo' ou 'Em Análise'.</p>
            
            <div class="glass-card rounded-2xl shadow-2xl overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-700/50">
                    <thead class="table-header">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-300 uppercase tracking-wider">Escola ID</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-300 uppercase tracking-wider">Descrição do Feedback/Relato</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-300 uppercase tracking-wider">Data Reporte</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700/50">
                        <?php if ($resultado_problemas_mini && $resultado_problemas_mini->num_rows > 0): 
                            while ($problema = $resultado_problemas_mini->fetch_assoc()):
                        ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-400"><?php echo $problema['escola_id']; ?></td>
                                <td class="px-6 py-4 max-w-sm text-sm text-white/80 truncate" title="<?php echo htmlspecialchars($problema['descricao']); ?>"><?php echo htmlspecialchars(substr($problema['descricao'], 0, 80)) . (strlen($problema['descricao']) > 80 ? '...' : ''); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-white/70"><?php echo date('d/m/Y H:i', strtotime($problema['data_registro'])); ?></td>
                            </tr>
                        <?php endwhile; 
                        else: ?>
                            <tr>
                                <td colspan="3" class="px-6 py-8 text-center text-green-400/80">🎉 Nenhum problema/feedback em aberto globalmente no sistema!</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </section>

    </main>

    <footer class="text-center p-6 mt-16 text-sm text-white/50 border-t border-gray-700/50 master-navbar">
        &copy; <?php echo date("Y"); ?> BoostNote Master Admin - Sistema de Gerenciamento SaaS.
    </footer>

</body>
</html>
