<?php
// CRÍTICO: session_start() deve ser chamada apenas uma vez no topo do arquivo.
session_start();
include 'conexao.php'; 

// CRÍTICO: Verifica se é nível 1 (ADM) e se as variáveis de sessão essenciais estão definidas
if (!isset($_SESSION['usuario_nivel']) || $_SESSION['usuario_nivel'] != 1 || !isset($_SESSION['escola_id'])) {
    header("Location: login.php");
    exit();
}

// Cabeçalhos para prevenir cache, essencial para páginas de painel
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

$nome_usuario = isset($_SESSION['usuario_nome']) ? htmlspecialchars($_SESSION['usuario_nome']) : '';

$escola_id = intval($_SESSION['escola_id']);

// Busca o nome da escola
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

// === LÓGICA DE NOTIFICAÇÃO: Contagem de Solicitações Pendentes ===

$count_reset = 0;
$count_problemas = 0;

// Consulta 1: Contar Solicitações de Reset Pendentes (para o cartão "Gerenciar Usuários")
$stmt_reset_count = $conexao->prepare("
    SELECT COUNT(r.id) AS count
    FROM reset_solicitacoes r
    JOIN usuarios u ON r.user_id = u.id
    WHERE r.status = 'Pendente' AND u.escola_id = ?
");

if ($stmt_reset_count) {
    $stmt_reset_count->bind_param("i", $escola_id);
    $stmt_reset_count->execute();
    $result_reset_count = $stmt_reset_count->get_result();
    $count_reset = $result_reset_count->fetch_assoc()['count'];
    $stmt_reset_count->close();
}

// Consulta 2: Contar Problemas/Relatos Pendentes (para o cartão "Resolver Problemas")
// *Assumindo a existência da tabela 'problemas' com status 'Pendente'*
$stmt_problemas_count = $conexao->prepare("
    SELECT COUNT(p.id) AS count
    FROM problemas p
    JOIN equipamentos e ON p.equipamento_id = e.id
    WHERE p.status = 'Pendente' AND e.escola_id = ?
"); 

if ($stmt_problemas_count) {
    $stmt_problemas_count->bind_param("i", $escola_id);
    $stmt_problemas_count->execute();
    $result_problemas_count = $stmt_problemas_count->get_result();
    $count_problemas = $result_problemas_count->fetch_assoc()['count'];
    $stmt_problemas_count->close();
}


// 3. Verifica mensagens de sucesso/erro (se houver)
$mensagem = '';
$mensagem_tipo = 'green';
if (isset($_GET['msg'])) {
    $mensagem = htmlspecialchars($_GET['msg']);
    $mensagem_tipo = 'green'; 
}
if (isset($_GET['erro'])) {
    $mensagem = htmlspecialchars($_GET['erro']);
    $mensagem_tipo = 'red';
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin - BoostNote</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* Importação da fonte Inter */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
        }

        @keyframes gradientBG {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Definição do efeito Glassmorphism */
        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px); 
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 10px 40px 0 rgba(0, 0, 0, 0.4);
        }

        .card-effect {
            transition: all 0.3s ease-in-out;
        }

        .card-effect:hover {
            transform: scale(1.03);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .card-effect:active {
            transform: scale(0.98);
        }

        @keyframes slideInDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        /* Keyframes para animação dos cartões em cascata (stagger) */
        @keyframes cardFadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .card-stagger {
             /* Aplica a animação e usa 'animation-delay' via PHP */
             animation: cardFadeInUp 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards;
             opacity: 0;
        }
        @keyframes pulse-dot {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .animate-pulse-dot {
            animation: pulse-dot 1.5s infinite;
        }
    </style>
</head>
<body class="bg-[linear-gradient(-45deg,#6a11cb,#2575fc,#6a11cb,#2575fc)] bg-[length:400%_400%] animate-[gradientBG_15s_ease_infinite] text-white min-h-screen flex flex-col items-center p-4 md:p-8">

    <nav class="w-full flex justify-between items-center py-4 px-6 fixed top-0 left-0 z-50 glass-card bg-white/5 rounded-none md:rounded-b-3xl">
        <div class="text-2xl md:text-4xl font-extrabold tracking-widest drop-shadow-lg text-white-300">BoostNote</div>
        
        <div class="flex space-x-4">
            
            <a href="sobre.php" 
               class="bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-4 flex items-center gap-2 text-sm md:text-base font-semibold shadow-md hover:shadow-lg hover:scale-[1.02]"
               title="Sobre o BoostNote">
                 <i class="bi bi-info-circle"></i> Sobre
            </a>
            
            <button id="btnSair" class="bg-red-500/80 hover:bg-red-600 transition-colors duration-300 rounded-full py-2 px-4 flex items-center gap-2 text-sm md:text-base font-semibold shadow-md hover:shadow-lg hover:scale-[1.02]">
                 <i class="bi bi-box-arrow-right"></i> SAIR
            </button>
        </div>
    </nav>
    
    <a href="perfil.php" class="absolute top-20 md:top-24 left-4 z-40 flex items-center gap-3 p-3 rounded-xl hover:bg-white/10 glass-card transition duration-200 cursor-pointer max-w-[calc(100%-2rem)] md:max-w-xs group shadow-lg">
        <i class="bi bi-person-circle text-4xl text-cyan-400 group-hover:scale-105 transition-transform"></i>
        <div class="text-left leading-tight truncate flex-grow">
            <span class="text-base md:text-lg font-semibold user-info-text truncate block"><?php echo $nome_usuario; ?></span>
            <span class="block text-xs md:text-sm text-white/70 truncate"><?php echo $nome_escola; ?></span>
        </div>
    </a>

    <header class="mt-24 md:mt-32 mb-10 text-center animate-[slideInDown_0.8s_ease-out_forwards] drop-shadow-2xl">
        <h1 class="text-4xl md:text-5xl font-extrabold tracking-tight">
            Painel Administrativo
        </h1>
        <p class="text-white/80 mt-3 text-xl md:text-2xl font-light">
            Gerencie os recursos da <strong class="text-cyan-300 font-bold"><?php echo $nome_escola; ?></strong>, <strong class="text-cyan-300 font-bold">ADM <?php echo $nome_usuario; ?></strong>
        </p>
    </header>

    <?php if ($mensagem): ?>
        <div id="alert-toast" class="fixed top-24 md:top-32 right-4 z-50 animate-[slideInDown_0.5s_ease-out_forwards]">
            <div class="glass-card p-4 rounded-xl shadow-xl flex items-center gap-3
                <?php echo $mensagem_tipo === 'red' ? 'bg-red-900/40 border-red-500/50' : 'bg-green-900/40 border-green-500/50'; ?>
                text-sm font-medium border">
                <i class="bi <?php echo $mensagem_tipo === 'red' ? 'bi-x-circle-fill text-red-400' : 'bi-check-circle-fill text-green-400'; ?> text-xl"></i>
                <p><?php echo htmlspecialchars($mensagem); ?></p>
            </div>
        </div>
        <script>
            setTimeout(() => {
                const toast = document.getElementById('alert-toast');
                if (toast) toast.remove();
            }, 5000);
        </script>
    <?php endif; ?>

    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5 w-full max-w-7xl pb-8">
        
        <?php
        $cards = [
            ['href' => 'registrar_equipamentos.php', 'icon' => 'bi-plus-square', 'text' => 'Cadastrar Equipamentos', 'color' => 'cyan'],
            // Corrigido para um nome de arquivo mais descritivo: lista_equipamentos.php
            ['href' => 'lista.php', 'icon' => 'bi-table', 'text' => 'Equipamentos Cadastrados', 'color' => 'blue'], 
            ['href' => 'devolver.php', 'icon' => 'bi-arrow-repeat', 'text' => 'Devolver Equipamentos (ADM)', 'color' => 'green'],
            ['href' => 'problema.php', 'icon' => 'bi-exclamation-triangle-fill', 'text' => 'Relatar Problemas', 'color' => 'yellow'],
            ['href' => 'resolver.php', 'icon' => 'bi-check-circle', 'text' => 'Resolver Problemas', 'color' => 'teal'],
            ['href' => 'gerenciar_usuarios.php', 'icon' => 'bi-people', 'text' => 'Gerenciar Usuários/Professores', 'color' => 'indigo'],
            ['href' => 'excluir_equipamentos.php', 'icon' => 'bi-trash', 'text' => 'Excluir Equipamento', 'color' => 'red'],
            ['href' => 'tela_inicial.php', 'icon' => 'bi-house', 'text' => 'Voltar para o Painel Principal', 'color' => 'purple'], // Adicionando link para painel principal
        ];

        foreach ($cards as $index => $card) {
            // Cria um atraso escalonado para o efeito de cascata (stagger)
            $delay = ($index + 1) * 0.1;
            $icon_color_class = "text-{$card['color']}-400";
            
            // LÓGICA DE NOTIFICAÇÃO
            $notification_count = 0;
            if ($card['href'] === 'gerenciar_usuarios.php') {
                $notification_count = $count_reset; // Usa a contagem de resets pendentes
            } elseif ($card['href'] === 'resolver.php') {
                $notification_count = $count_problemas; // Usa a contagem de problemas pendentes
            }
            
            $notification_badge = '';
            if ($notification_count > 0) {
                // Notificação visual: Apenas a bolinha vermelha piscante (dot)
                $notification_badge = '<span class="absolute top-2 right-2 h-3 w-3 rounded-full bg-red-600 z-20 shadow-xl border-2 border-white/50 animate-pulse-dot"></span>';
            }
            
            // Define variáveis CSS para a cor de hover/sombra
            $style_variable = "--color-{$card['color']}: " . match($card['color']) {
                'white' => '000',
                'blue' => '59, 130, 246',
                'green' => '34, 197, 94',
                'yellow' => '253, 224, 71',
                'teal' => '20, 184, 166',
                'indigo' => '99, 102, 241',
                'red' => '239, 68, 68',
                'purple' => '165, 59, 243', // Novo roxo
                default => '255, 255, 255',
            } . ';';
            
            echo <<<HTML
            <a href="{$card['href']}"
                class="group relative overflow-hidden glass-card rounded-3xl p-6 md:p-8 flex flex-col items-center justify-center text-center cursor-pointer card-stagger card-effect 
                        hover:shadow-[0_0_40px_rgba(var(--color-{$card['color']}),0.4)]"
                style="animation-delay: {$delay}s; {$style_variable}">
                
                {$notification_badge} <!-- Notificação injetada aqui -->
                
                <div class="absolute inset-0 transition-opacity duration-700 opacity-0 group-hover:opacity-100 z-0"
                    style="background: radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.08) 0%, transparent 70%);">
                </div>

                <i class="bi {$card['icon']} text-5xl md:text-6xl mb-4 relative z-10 {$icon_color_class} transition-all duration-300 group-hover:scale-110"></i>
                <span class="text-base md:text-lg font-bold relative z-10 text-shadow">{$card['text']}</span>
            </a>
            HTML;
        }
        ?>

    </div>

    <div id="modalSair" class="fixed inset-0 bg-black/70 z-[100] hidden justify-center items-center p-4 transition-opacity duration-300 opacity-0">
        <div class="glass-card bg-white/5 backdrop-blur-xl rounded-3xl p-8 max-w-sm w-full text-center shadow-2xl scale-90 transition-transform duration-300">
            <h2 class="text-2xl font-extrabold mb-6 text-red-400">Encerrar Sessão</h2>
            <p class="text-white/90 mb-8">Você está prestes a sair do painel. Tem certeza?</p>
            <div class="flex justify-center gap-4">
                <a href="logout.php" id="confirmarSair" class="py-3 px-8 font-bold rounded-full bg-red-600 text-white no-underline transition-all duration-300 hover:bg-red-700 hover:scale-[1.05] shadow-lg">Sim, Sair</a>
                <button id="cancelarSair" class="py-3 px-8 font-bold border-2 border-white/30 rounded-full bg-transparent text-white no-underline transition-all duration-300 hover:bg-white/10 hover:border-white/50">Cancelar</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const btnSair = document.getElementById("btnSair");
            const modalSair = document.getElementById("modalSair");
            const modalContent = modalSair.querySelector('.scale-90'); 
            const cancelarSair = document.getElementById("cancelarSair");
            
            // Função para abrir o modal
            btnSair.addEventListener("click", function(e) {
                e.preventDefault();
                modalSair.style.display = "flex";
                // Força o reflow para aplicar a transição
                setTimeout(() => {
                    modalSair.style.opacity = "1";
                    modalContent.style.transform = "scale(1)";
                }, 10);
            });

            // Função para fechar o modal
            cancelarSair.addEventListener("click", function() {
                modalSair.style.opacity = "0";
                modalContent.style.transform = "scale(0.9)";
                setTimeout(() => {
                    modalSair.style.display = "none";
                }, 300); // Deve corresponder à duração da transição CSS
            });
        });
    </script>

</body>
</html>
