<?php
session_start();
// Assumimos que 'conexao.php' contém a lógica para conexão segura
include 'conexao.php'; 

// CRÍTICO: Acesso, Nível e Escola ID
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_nivel']) || !isset($_SESSION['escola_id'])) {
    header("Location: login.php");
    exit();
}

$escola_id = intval($_SESSION['escola_id']);
$isAdmin = ($_SESSION['usuario_nivel'] == 1); 
$usuario_id = intval($_SESSION['usuario_id']);
$mensagem = '';
$mensagem_tipo = 'green';
$feedbacks = [];

// Definindo o mapeamento de status para exibição
$status_map = [
    1 => ['texto' => 'Novo (Aberto)', 'cor' => 'bg-blue-500', 'icone' => 'bi-chat-dots'],
    2 => ['texto' => 'Em Análise', 'cor' => 'bg-yellow-500', 'icone' => 'bi-hourglass-split'],
    3 => ['texto' => 'Resolvido/Fechado', 'cor' => 'bg-green-500', 'icone' => 'bi-check-circle'],
    4 => ['texto' => 'Rejeitado', 'cor' => 'bg-red-500', 'icone' => 'bi-x-circle'],
];

// === LÓGICA DE POST (Enviar Feedback) ===
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['titulo']) && isset($_POST['descricao'])) {
    $titulo = trim($_POST['titulo']);
    $descricao = trim($_POST['descricao']); 

    if (empty($titulo) || empty($descricao)) {
        $mensagem = "O título e a descrição do feedback são obrigatórios.";
        $mensagem_tipo = 'red';
    } else {
        // status = 1 (Novo/Aberto)
        $sql_insert = "INSERT INTO feedbacks (escola_id, usuario_id, titulo, descricao, status) VALUES (?, ?, ?, ?, 1)"; 
        
        $stmt = $conexao->prepare($sql_insert);
        
        if ($stmt) {
            $stmt->bind_param("iiss", $escola_id, $usuario_id, $titulo, $descricao);
            
            if ($stmt->execute()) {
                $mensagem = "Seu feedback foi enviado com sucesso! Agradecemos sua contribuição.";
                $mensagem_tipo = 'green';
            } else {
                $mensagem = "Erro ao enviar feedback: " . $stmt->error;
                $mensagem_tipo = 'red';
            }
            $stmt->close();
        } else {
            $mensagem = "Erro interno na preparação da query: " . $conexao->error;
            $mensagem_tipo = 'red';
        }
    }
}

// === LÓGICA DE LISTAGEM DE FEEDBACKS ===

if ($isAdmin) {
    // Admin vê todos os feedbacks da escola
    $sql_feedbacks = "
        SELECT f.id, f.titulo, f.descricao, f.data_envio, f.status, u.nome AS remetente_nome 
        FROM feedbacks f 
        JOIN usuarios u ON f.usuario_id = u.id
        WHERE f.escola_id = ?
        ORDER BY f.data_envio DESC
    ";
    $stmt_feedbacks = $conexao->prepare($sql_feedbacks);
    $stmt_feedbacks->bind_param("i", $escola_id);
    
} else {
    // Usuário comum vê apenas os seus feedbacks
    $sql_feedbacks = "
        SELECT id, titulo, descricao, data_envio, status
        FROM feedbacks 
        WHERE escola_id = ? AND usuario_id = ?
        ORDER BY data_envio DESC
    ";
    $stmt_feedbacks = $conexao->prepare($sql_feedbacks);
    $stmt_feedbacks->bind_param("ii", $escola_id, $usuario_id);
}

if ($stmt_feedbacks) {
    $stmt_feedbacks->execute();
    $result_feedbacks = $stmt_feedbacks->get_result();
    while ($row = $result_feedbacks->fetch_assoc()) {
        $feedbacks[] = $row;
    }
    $stmt_feedbacks->close();
} else {
    // Gerenciamento de erro na listagem (opcional)
    // $mensagem = "Erro ao carregar feedbacks."; 
    // $mensagem_tipo = 'red';
}
?>

<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedbacks e Sugestões - BoostNote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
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
        .scroll-container {
            max-height: 400px;
            overflow-y: auto;
            /* Estilos customizados para barra de rolagem (compatibilidade Chrome/Edge) */
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.5) transparent;
        }
        .scroll-container::-webkit-scrollbar {
            width: 8px;
        }
        .scroll-container::-webkit-scrollbar-thumb {
            background-color: rgba(255, 255, 255, 0.3);
            border-radius: 10px;
        }
    </style>
</head>
<body class="bg-[linear-gradient(-45deg,#6a11cb,#2575fc,#6a11cb,#2575fc)] bg-[length:400%_400%] animate-[gradientBG_15s_ease_infinite] text-white min-h-screen flex flex-col items-center p-4 md:p-8">

    <nav class="w-full flex justify-between items-center py-4 px-6 fixed top-0 left-0 z-50">
        <div class="text-2xl md:text-3xl font-bold tracking-widest drop-shadow-lg">BoostNote</div>
        
        <div class="flex space-x-3">
            <?php
            $linkPrincipal = $isAdmin ? "tela_adm.php" : "tela_inicial.php";
            // Ícone de Feedbacks/Ver Relatos (aponta para o painel principal)
            echo "
            <a href=\"feedbacks.php\" title=\"Feedbacks (Atual)\" class=\"bg-white/40 backdrop-blur-sm transition-colors duration-300 rounded-full p-2.5 flex items-center text-sm md:text-base\">
                <i class=\"bi bi-chat-dots-fill text-xl\"></i> 
            </a>";

            // Botão Voltar
            echo "
            <a href=\"$linkPrincipal\" title=\"Voltar ao Painel\" class=\"bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-4 flex items-center gap-2 text-sm md:text-base\">
                <i class=\"bi bi-box-arrow-left\"></i> Voltar
            </a>";
            ?>
        </div>
    </nav>
    
    <div class="bg-white/10 backdrop-blur-md rounded-[2rem] p-6 md:p-12 max-w-5xl w-full text-center shadow-2xl mt-20 md:mt-28 animate-[fadeInUp_0.8s_ease-out_forwards]">

        <h1 class="text-4xl md:text-5xl font-extrabold mb-4 drop-shadow-lg flex items-center justify-center gap-3">
            <i class="bi bi-chat-heart-fill"></i> Feedbacks e Sugestões
        </h1>
        <p class="text-white/80 mb-8">Ajude-nos a melhorar o BoostNote enviando suas ideias, sugestões ou elogios.</p>

        <?php if ($mensagem): ?>
            <div class="bg-<?php echo $mensagem_tipo === 'red' ? 'red-500' : 'green-500'; ?>/80 rounded-xl p-4 mb-6 text-sm font-semibold text-white">
                <p><?php echo htmlspecialchars($mensagem); ?></p>
            </div>
        <?php endif; ?>

        <!-- Formulário de Envio de Feedback -->
        <div class="bg-white/10 p-6 rounded-2xl mb-8 border border-white/20">
            <h2 class="text-2xl font-bold mb-4 text-left">Enviar Novo Feedback</h2>
            <form method="POST" action="feedbacks.php" class="space-y-4">
                <div class="flex flex-col text-left">
                    <label for="titulo" class="font-medium text-white/80 mb-1">Assunto (Máx. 50 caracteres):</label>
                    <input type="text" id="titulo" name="titulo" maxlength="50" placeholder="Ex: Sugestão de nova funcionalidade"
                           class="form-input bg-white/20 border-none rounded-xl py-2 px-4 text-white w-full focus:outline-none focus:ring-2 focus:ring-white transition-all duration-300 placeholder-white/50" required>
                </div>
                <div class="flex flex-col text-left">
                    <label for="descricao" class="font-medium text-white/80 mb-1">Descrição Detalhada (Máx. 500 caracteres):</label>
                    <textarea id="descricao" name="descricao" maxlength="500" placeholder="Detalhe sua sugestão ou problema..."
                              class="form-textarea bg-white/20 border-none rounded-xl py-2 px-4 text-white w-full focus:outline-none focus:ring-2 focus:ring-white transition-all duration-300 resize-none placeholder-white/50" rows="4" required></textarea>
                </div>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white py-3 px-8 rounded-full font-bold shadow-lg transition-colors duration-300 flex items-center justify-center w-full sm:w-auto mx-auto">
                    <i class="bi bi-send-fill mr-2"></i> Enviar Feedback
                </button>
            </form>
        </div>

        <!-- Lista de Feedbacks -->
        <h2 class="text-3xl font-bold mt-10 mb-6 text-left border-b border-white/30 pb-2">
            <?php echo $isAdmin ? 'Todos os Feedbacks da Escola' : 'Meus Feedbacks Enviados'; ?> 
            <span class="text-lg text-white/70 font-normal">(<?php echo count($feedbacks); ?>)</span>
        </h2>

        <?php if (empty($feedbacks)): ?>
            <div class="bg-white/5 rounded-xl p-8 text-center text-white/70">
                <i class="bi bi-chat-square-text-fill text-5xl mb-3"></i>
                <p><?php echo $isAdmin ? 'Nenhum feedback foi enviado para esta escola ainda.' : 'Você ainda não enviou nenhum feedback. Use o formulário acima!'; ?></p>
            </div>
        <?php else: ?>
            <div class="space-y-4 text-left scroll-container">
                <?php foreach ($feedbacks as $feedback): 
                    $status_info = $status_map[$feedback['status']] ?? $status_map[1]; // Fallback para status 1
                    $remetente = $isAdmin ? "<span class='font-semibold text-white/70'>por {$feedback['remetente_nome']}</span> - " : '';
                ?>
                    <div class="bg-white/10 rounded-xl p-5 border-l-4 border-white/50 shadow-lg hover:bg-white/20 transition-all duration-300">
                        <div class="flex flex-wrap justify-between items-start mb-2">
                            <h3 class="text-xl font-bold truncate pr-4"><?php echo htmlspecialchars($feedback['titulo']); ?></h3>
                            <div class="flex-shrink-0 flex items-center space-x-2">
                                <span class="text-xs font-medium text-white/50 whitespace-nowrap"><?php echo date('d/m/Y H:i', strtotime($feedback['data_envio'])); ?></span>
                                <span class="<?php echo $status_info['cor']; ?> text-white text-xs font-semibold px-2.5 py-0.5 rounded-full flex items-center">
                                    <i class="bi <?php echo $status_info['icone']; ?> mr-1"></i>
                                    <?php echo $status_info['texto']; ?>
                                </span>
                            </div>
                        </div>
                        <p class="text-white/80 mb-2">
                            <?php echo $remetente; ?>
                            <?php echo htmlspecialchars($feedback['descricao']); ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <a href="<?php echo $linkPrincipal; ?>" class="mt-8 inline-block bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-3 px-8 text-sm md:text-base font-semibold">
            Voltar ao Painel
        </a>
    </div>
</body>
</html>
