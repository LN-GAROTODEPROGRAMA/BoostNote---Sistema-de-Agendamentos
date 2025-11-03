<?php
session_start();
include 'conexao.php';

// 1. Segurança: Acesso restrito ao ADM (Nível 1)
if (!isset($_SESSION['usuario_nivel']) || $_SESSION['usuario_nivel'] != 1 || !isset($_SESSION['escola_id'])) {
    header("Location: login.php");
    exit();
}

$escola_id = intval($_SESSION['escola_id']);
$mensagem = '';
$mensagem_tipo = '';

// === LÓGICA DE AÇÃO: RESETAR SENHA DO USUÁRIO ===
if (isset($_GET['resetar']) && isset($_GET['solicitacao_id'])) {
    $solicitacao_id = intval($_GET['solicitacao_id']);

    // 1. Busca o user_id e a escola_id (para garantir que o ADM não afete outras escolas)
    $stmt_fetch = $conexao->prepare("
        SELECT 
            r.user_id 
        FROM reset_solicitacoes r
        JOIN usuarios u ON r.user_id = u.id
        WHERE r.id = ? AND u.escola_id = ? AND r.status = 'Pendente'
    ");
    
    if ($stmt_fetch) {
        $stmt_fetch->bind_param("ii", $solicitacao_id, $escola_id);
        $stmt_fetch->execute();
        $result_fetch = $stmt_fetch->get_result();
        
        if ($result_fetch->num_rows > 0) {
            $row_fetch = $result_fetch->fetch_assoc();
            $user_id_reset = $row_fetch['user_id'];
            
            // 2. Define a nova senha temporária e faz o hash
            $nova_senha_temp = "123456"; 
            $senha_hashed = password_hash($nova_senha_temp, PASSWORD_DEFAULT);
            
            // 3. Atualiza a senha do usuário E DEFINE forcar_troca_senha = 1
            $stmt_update_user = $conexao->prepare("
                UPDATE usuarios 
                SET senha = ?, forcar_troca_senha = 1 
                WHERE id = ?
            ");
            
            if ($stmt_update_user) {
                $stmt_update_user->bind_param("si", $senha_hashed, $user_id_reset);
                $stmt_update_user->execute();
                $stmt_update_user->close();
                
                // 4. Marca a solicitação como Resolvida
                $stmt_update_sol = $conexao->prepare("
                    UPDATE reset_solicitacoes 
                    SET status = 'Resolvido' 
                    WHERE id = ?
                ");
                $stmt_update_sol->bind_param("i", $solicitacao_id);
                $stmt_update_sol->execute();
                $stmt_update_sol->close();
                
                $mensagem = "SUCESSO: A senha do usuário foi resetada para '{$nova_senha_temp}'. Ele será OBRIGADO a trocá-la no próximo login. NOTIFIQUE O USUÁRIO!";
                $mensagem_tipo = 'sucesso';
            } else {
                $mensagem = "ERRO: Falha ao atualizar a senha do usuário. " . $conexao->error;
                $mensagem_tipo = 'erro';
            }

        } else {
            $mensagem = "ERRO: Solicitação não encontrada ou não pertence à sua escola.";
            $mensagem_tipo = 'erro';
        }
        $stmt_fetch->close();
    }
    
    // CORREÇÃO: Redireciona para o nome de arquivo correto: ver_reset.php
    header("Location: ver_reset.php?tipo=" . urlencode($mensagem_tipo) . "&msg=" . urlencode($mensagem));
    exit();
}


// === CONSULTA DAS SOLICITAÇÕES PENDENTES ===
$sql_solicitacoes = "
    SELECT 
        r.id AS solicitacao_id, 
        r.nome_contato, 
        r.email_contato, 
        r.data_solicitacao,
        u.nome AS nome_usuario_sistema,
        u.id AS user_id_sistema
    FROM reset_solicitacoes r
    JOIN usuarios u ON r.user_id = u.id
    WHERE r.status = 'Pendente' AND u.escola_id = ?
    ORDER BY r.data_solicitacao ASC
";

$stmt_solicitacoes = $conexao->prepare($sql_solicitacoes);
if ($stmt_solicitacoes) {
    $stmt_solicitacoes->bind_param("i", $escola_id);
    $stmt_solicitacoes->execute();
    $resultado_solicitacoes = $stmt_solicitacoes->get_result();
} else {
    // É melhor não dar 'die' em produção, mas para debug é útil.
    // Usando uma mensagem segura para o usuário final:
    $mensagem = "ERRO: Não foi possível carregar as solicitações. Tente novamente mais tarde.";
    $mensagem_tipo = 'erro';
    $resultado_solicitacoes = false; 
}

// Verifica mensagem de retorno
if (isset($_GET['msg'])) {
    $mensagem = htmlspecialchars($_GET['msg']);
    $mensagem_tipo = htmlspecialchars($_GET['tipo']);
}
?>

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Solicitações - BoostNote ADM</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        
        body { font-family: 'Inter', sans-serif; }
        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px); 
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 10px 40px 0 rgba(0, 0, 0, 0.4);
        }
    </style>
</head>
<body class="bg-[linear-gradient(-45deg,#6a11cb,#2575fc,#6a11cb,#2575fc)] bg-[length:400%_400%] animate-[gradientBG_15s_ease_infinite] text-white min-h-screen flex flex-col items-center p-4 md:p-8">

    <nav class="w-full flex justify-between items-center py-4 px-6 fixed top-0 left-0 z-50 glass-card bg-white/5 rounded-none md:rounded-b-3xl">
        <div class="text-2xl md:text-3xl font-extrabold tracking-widest drop-shadow-lg text-cyan-300">BoostNote ADM</div>
        <a href="tela_adm.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-4 flex items-center gap-2 text-sm md:text-base font-semibold shadow-md hover:shadow-lg hover:scale-[1.02]">
            <i class="bi bi-box-arrow-left"></i> Voltar ao Painel
        </a>
    </nav>

    <div class="glass-card rounded-[2rem] p-8 md:p-14 max-w-7xl w-full text-center shadow-2xl mt-24 md:mt-32">

        <h1 class="text-4xl md:text-5xl font-extrabold mb-2 drop-shadow-lg text-cyan-300">
            <i class="bi bi-person-exclamation"></i> Solicitações de Acesso
        </h1>
        <p class="mb-8 text-white/80 text-xl font-light">
            Lista de usuários que solicitaram a redefinição de senha ou acesso na sua escola.
        </p>
        
        <?php if ($mensagem): 
            $is_error = $mensagem_tipo === 'erro';
            $bg_class = $is_error ? 'bg-red-900/40 border-red-500/50' : 'bg-green-900/40 border-green-500/50';
            $icon_class = $is_error ? 'bi-x-circle-fill text-red-400' : 'bi-check-circle-fill text-green-400';
        ?>
            <div class="glass-card p-4 rounded-xl shadow-xl flex items-center justify-center gap-3 <?php echo $bg_class; ?> text-sm font-medium border mb-6 mx-auto max-w-4xl">
                <i class="bi <?php echo $icon_class; ?> text-xl"></i>
                <p><?php echo $mensagem; ?></p>
            </div>
        <?php endif; ?>

        <div class="table-responsive w-full overflow-x-auto">
            <table class="w-full text-left rounded-xl overflow-hidden bg-white/10 backdrop-blur-sm shadow-xl border-collapse">
                <thead class="bg-white/20">
                    <tr>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Solicitação ID</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Nome de Contato</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">E-mail de Cadastro</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Usuário do Sistema</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Data/Hora</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90 text-center">Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultado_solicitacoes && $resultado_solicitacoes->num_rows > 0): ?>
                        <?php while ($solicitacao = $resultado_solicitacoes->fetch_assoc()): ?>
                            <tr class='hover:bg-white/5 transition-colors duration-200'>
                                <td class='p-4 border-t border-white/10'><?php echo $solicitacao['solicitacao_id']; ?></td>
                                <td class='p-4 border-t border-white/10'><?php echo htmlspecialchars($solicitacao['nome_contato']); ?></td>
                                <td class='p-4 border-t border-white/10'><?php echo htmlspecialchars($solicitacao['email_contato']); ?></td>
                                <td class='p-4 border-t border-white/10'>
                                    ID <?php echo $solicitacao['user_id_sistema']; ?>: <?php echo htmlspecialchars($solicitacao['nome_usuario_sistema']); ?>
                                </td>
                                <td class='p-4 border-t border-white/10 text-sm'>
                                    <?php echo date("d/m/Y H:i", strtotime($solicitacao['data_solicitacao'])); ?>
                                </td>
                                <td class='p-4 border-t border-white/10 text-center'>
                                    <a href='ver_reset.php?resetar=true&solicitacao_id=<?php echo $solicitacao['solicitacao_id']; ?>' 
                                       class='bg-red-500 hover:bg-red-600 text-white py-2 px-4 rounded-full font-bold transition-colors duration-300 text-sm shadow-md hover:shadow-lg' 
                                       onclick="return confirm('ATENÇÃO: Deseja resetar a senha para \'123456\' e OBRIGAR a troca no próximo login?');">
                                        Resetar e Forçar Troca
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan='6' class='p-4 border-t border-white/10 text-center text-white/80'>Nenhuma solicitação de reset de senha pendente.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
