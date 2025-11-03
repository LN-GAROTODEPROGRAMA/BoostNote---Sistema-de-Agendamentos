<?php
session_start();
include 'conexao.php'; 

// Segurança: Acesso restrito ao ADM (Nível 1) e com escola_id definida
if (!isset($_SESSION['usuario_nivel']) || $_SESSION['usuario_nivel'] != 1 || !isset($_SESSION['escola_id'])) {
    header("Location: login.php");
    exit();
}

$escola_id = intval($_SESSION['escola_id']);
$adm_id = intval($_SESSION['usuario_id']); // ID do ADM logado
$mensagem = '';

// === BUSCA O NOME DA ESCOLA (Correção do Warning) ===
$nome_escola = 'Escola Não Definida';
$stmt_escola = $conexao->prepare("SELECT nome FROM escolas WHERE id = ?");

if ($stmt_escola) {
    $stmt_escola->bind_param("i", $escola_id);
    $stmt_escola->execute();
    $result_escola = $stmt_escola->get_result();
    if ($result_escola->num_rows > 0) {
        $row_escola = $result_escola->fetch_assoc();
        $nome_escola = htmlspecialchars($row_escola['nome']);
    }
    $stmt_escola->close();
}
// ===================================================

// === LÓGICA DE EXCLUSÃO DE USUÁRIO ===
if (isset($_GET['excluir'])) {
    $usuario_id_excluir = intval($_GET['excluir']);
    
    // Previne a exclusão do próprio ADM
    if ($usuario_id_excluir == $adm_id) {
        $mensagem = "ERRO: Você não pode excluir sua própria conta enquanto estiver logado.";
    } else {
        // Exclusão segura: filtra por ID e pela escola do ADM
        $stmt_delete = $conexao->prepare("
            DELETE FROM usuarios 
            WHERE id = ? AND escola_id = ?
        ");
        
        if ($stmt_delete) {
            $stmt_delete->bind_param("ii", $usuario_id_excluir, $escola_id);
            $stmt_delete->execute();
            if ($stmt_delete->affected_rows > 0) {
                $mensagem = "Usuário excluído com sucesso!";
            } else {
                $mensagem = "ERRO: Usuário não encontrado ou não pertence à sua escola.";
            }
            $stmt_delete->close();
        } else {
            // Log de erro de preparação
            error_log("Erro de preparação DELETE: " . $conexao->error);
            $mensagem = "Erro interno ao tentar excluir o usuário.";
        }
    }
    
    // Redireciona para evitar reenvio do formulário
    header("Location: gerenciar_usuarios.php?msg=" . urlencode($mensagem));
    exit();
}


// === LÓGICA DE LISTAGEM DE USUÁRIOS ===
$sql_usuarios = "
    SELECT 
        u.id, u.nome, u.email, u.nivel
    FROM usuarios u
    WHERE u.escola_id = ?
    ORDER BY u.nome ASC
";

$stmt_usuarios = $conexao->prepare($sql_usuarios);
if ($stmt_usuarios) {
    $stmt_usuarios->bind_param("i", $escola_id);
    $stmt_usuarios->execute();
    $resultado_usuarios = $stmt_usuarios->get_result();
} else {
    die("Erro na query de usuários: " . $conexao->error);
}

// Verifica mensagem de retorno
if (isset($_GET['msg'])) {
    $mensagem = htmlspecialchars($_GET['msg']);
}
?>

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Usuários - BoostNote</title>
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
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(25px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Definição do efeito Glassmorphism */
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
        <div class="text-2xl md:text-3xl font-extrabold tracking-widest drop-shadow-lg text-cyan-300">BoostNote</div>
        
        <a href="tela_adm.php" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-4 flex items-center gap-2 text-sm md:text-base font-semibold shadow-md hover:shadow-lg hover:scale-[1.02]">
            <i class="bi bi-box-arrow-left"></i> Voltar ao Painel ADM
        </a>
    </nav>

    <div class="glass-card rounded-[2rem] p-8 md:p-14 max-w-6xl w-full text-center shadow-2xl mt-24 md:mt-32 animate-[fadeInUp_0.8s_ease-out_forwards]">

        <h1 class="text-4xl md:text-5xl font-extrabold mb-2 drop-shadow-lg text-cyan-300">
            <i class="bi bi-people-fill"></i> Gerenciar Usuários
        </h1>
        <p class="mb-8 text-white/80 text-xl font-light">
            Lista de todos os usuários (professores e ADMs) cadastrados na <strong class="text-cyan-300 font-bold"><?php echo $nome_escola; ?></strong>.
        </p>
        
        <?php if ($mensagem): 
            $is_error = strpos($mensagem, 'ERRO') !== false;
            $bg_class = $is_error ? 'bg-red-900/40 border-red-500/50' : 'bg-green-900/40 border-green-500/50';
            $icon_class = $is_error ? 'bi-x-circle-fill text-red-400' : 'bi-check-circle-fill text-green-400';
        ?>
            <div class="glass-card p-4 rounded-xl shadow-xl flex items-center justify-center gap-3 <?php echo $bg_class; ?> text-sm font-medium border mb-6 mx-auto max-w-xl">
                <i class="bi <?php echo $icon_class; ?> text-xl"></i>
                <p><?php echo $mensagem; ?></p>
            </div>
        <?php endif; ?>

        <div class="flex justify-start gap-4 mb-6">
            <a href="registrar.php" class="bg-indigo-500 hover:bg-indigo-600 text-white py-2 px-4 rounded-full font-bold transition-colors duration-300 shadow-lg">
                <i class="bi bi-person-plus-fill mr-2"></i> Cadastrar Novo Usuário
            </a>

            <a href="ver_reset.php" class="bg-red-500 hover:bg-red-600 text-white py-2 px-4 rounded-full font-bold transition-colors duration-300 shadow-lg">
                <i class="bi bi-person-exclamation mr-2"></i> Ver Solicitações de Reset
            </a>
        </div>

        <div class="table-responsive w-full overflow-x-auto">
            <table class="w-full text-left rounded-xl overflow-hidden bg-white/10 backdrop-blur-sm shadow-xl border-collapse">
                <thead class="bg-white/20">
                    <tr>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">ID</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Nome</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">E-mail</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90">Nível</th>
                        <th class="p-4 text-sm md:text-base font-semibold text-white/90 text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultado_usuarios && $resultado_usuarios->num_rows > 0): ?>
                        <?php while ($usuario = $resultado_usuarios->fetch_assoc()): ?>
                            <?php 
                                $nivel_texto = $usuario['nivel'] == 1 ? '<span class="text-green-400 font-semibold">ADM (Nível 1)</span>' : 'Professor (Nível 0)';
                                $is_current_user = $usuario['id'] == $adm_id;
                            ?>
                            <tr class='hover:bg-white/5 transition-colors duration-200'>
                                <td class='p-4 border-t border-white/10'><?php echo $usuario['id']; ?></td>
                                <td class='p-4 border-t border-white/10'><?php echo $usuario['nome']; ?></td>
                                <td class='p-4 border-t border-white/10'><?php echo $usuario['email']; ?></td>
                                <td class='p-4 border-t border-white/10'><?php echo $nivel_texto; ?></td>
                                <td class='p-4 border-t border-white/10 text-center'>
                                    <?php if ($is_current_user): ?>
                                        <span class='text-yellow-400 font-semibold text-sm'>Sua Conta (Não Editável)</span>
                                    <?php else: ?>
                                        <a href='editar_usuario.php?id=<?php echo $usuario['id']; ?>' class='bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded-full font-bold transition-colors duration-300 text-sm mr-2 shadow-md hover:shadow-lg'>Editar</a>
                                        <a href='gerenciar_usuarios.php?excluir=<?php echo $usuario['id']; ?>' class='bg-red-500 hover:bg-red-600 text-white py-1 px-3 rounded-full font-bold transition-colors duration-300 text-sm shadow-md hover:shadow-lg' onclick='return confirm("ATENÇÃO: Excluir o usuário ID <?php echo $usuario['id']; ?> (<?php echo $usuario['nome']; ?>)?\nIsso não pode ser desfeito!");'>Excluir</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan='5' class='p-4 border-t border-white/10 text-center text-white/80'>Nenhum usuário cadastrado na sua escola.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>