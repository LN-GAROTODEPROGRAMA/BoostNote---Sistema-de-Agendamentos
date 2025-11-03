<?php
session_start();
include 'conexao.php'; 

// CRÍTICO: Verifica se o usuário está logado
if (!isset($_SESSION['usuario_nivel'])) {
    header("Location: login.php");
    exit();
}

// Cabeçalhos para prevenir cache
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

$nome_usuario = isset($_SESSION['usuario_nome']) ? htmlspecialchars($_SESSION['usuario_nome']) : '';
$usuario_id = intval($_SESSION['usuario_id']);
$usuario_nivel = intval($_SESSION['usuario_nivel']);

if (!isset($_SESSION['escola_id'])) {
    header("Location: logout.php"); 
    exit();
}
$escola_id = intval($_SESSION['escola_id']);


$nome_escola = "Escola Desconhecida";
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


$equipamentos_retirados = 0;
// Esta contagem é crucial apenas para o nível 0 (Professor), mas mantemos a query para segurança
if ($usuario_nivel == 0) {
    $stmt_count = $conexao->prepare("
        SELECT COUNT(id) AS total_retirados 
        FROM equipamentos 
        WHERE professor = ? AND status = 1 AND escola_id = ?
    ");

    if ($stmt_count) {
        $stmt_count->bind_param("ii", $usuario_id, $escola_id);
        $stmt_count->execute();
        $result_count = $stmt_count->get_result();
        $row_count = $result_count->fetch_assoc();
        $equipamentos_retirados = $row_count['total_retirados'];
        $stmt_count->close();
    }
}

// 3. Verifica mensagens de sucesso/erro (reuso do padrão do ADM)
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

// Supondo que você tenha a URL da foto de perfil armazenada na sessão ou em outro lugar.
$foto_perfil_url = isset($_SESSION['usuario_foto']) ? htmlspecialchars($_SESSION['usuario_foto']) : '';

// Se a URL da foto estiver vazia, usamos a imagem fornecida pelo usuário como demonstração
// O ID do arquivo é 'Carlos candido.jpg-3e9bc7b7-8f94-41a1-aebc-7920f6547d32'
if (empty($foto_perfil_url)) {
    // Usando o Content ID para o arquivo 'Carlos candido.jpg'
    $foto_perfil_url = 'uploaded:Carlos candido.jpg-3e9bc7b7-8f94-41a1-aebc-7920f6547d32';
}

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel de Controle - BoostNote</title>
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
             /* Aplica a animação e usa 'animation-delay' via JS */
             animation: cardFadeInUp 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards;
             opacity: 0;
        }
        
        .user-info-text {
             /* Para textos em gradiente sutil no glass-card */
            text-shadow: 0 0 5px rgba(0,0,0,0.5);
            background: linear-gradient(180deg, #fff, #bbf7fe);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .profile-img {
            width: 48px; /* Tamanho da imagem de perfil */
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #00BCD4; /* Borda da cor do tema */
            box-shadow: 0 0 8px rgba(0, 188, 212, 0.6); /* Sombra luminosa */
        }
        
        /* Adiciona animação para o dropdown */
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
    </style>
</head>
<body class="bg-[linear-gradient(-45deg,#6a11cb,#2575fc,#6a11cb,#2575fc)] bg-[length:400%_400%] animate-[gradientBG_15s_ease_infinite] text-white min-h-screen flex flex-col items-center p-4 md:p-8">

    <nav class="w-full flex justify-between items-center py-4 px-6 fixed top-0 left-0 z-50 glass-card bg-white/5 rounded-none md:rounded-b-3xl">
        
        <!-- NOVO: BoostNote no canto esquerdo da NAV -->
        <div class="text-xl md:text-4xl font-extrabold tracking-widest drop-shadow-lg text-white-300">BoostNote</div>
        
        <div class="flex items-center space-x-4">
            <a href="sobre.php" 
               class="bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-3 md:px-4 flex items-center gap-1 md:gap-2 text-sm md:text-base font-semibold shadow-md hover:shadow-lg hover:scale-[1.02]"
               title="Sobre o BoostNote">
                <i class="bi bi-info-circle"></i> <span class="hidden sm:inline">Sobre</span>
            </a>
            
            <button id="btnSair" class="bg-red-500/80 hover:bg-red-600 transition-colors duration-300 rounded-full py-2 px-3 md:px-4 flex items-center gap-1 md:gap-2 text-sm md:text-base font-semibold shadow-md hover:shadow-lg hover:scale-[1.02]">
                <i class="bi bi-box-arrow-right"></i> SAIR
            </button>
        </div>
    </nav>

        <div id="profile-dropdown-container" class="absolute top-20 md:top-24 left-4 z-40">
        <!-- Elemento Clicável (Toggle) -->
        <div id="profile-dropdown-toggle" class="flex items-center gap-3 p-3 rounded-xl hover:bg-white/10 glass-card transition duration-200 cursor-pointer max-w-[calc(100%-2rem)] md:max-w-xs group shadow-lg relative">
            
            <!-- Imagem / Ícone -->
            <?php if (!empty($foto_perfil_url)): ?>
                <img src="<?php echo $foto_perfil_url; ?>" alt="Foto de Perfil" onerror="this.onerror=null;this.src='https://placehold.co/48x48/00BCD4/ffffff?text=U'" class="profile-img group-hover:scale-105 transition-transform">
            <?php else: ?>
                <i class="bi bi-person-circle text-4xl text-cyan-400 group-hover:scale-105 transition-transform"></i>
            <?php endif; ?>
            
            <!-- Nomes -->
            <div class="text-left leading-tight truncate flex-grow min-w-0">
                <span class="text-base md:text-lg font-semibold user-info-text truncate block"><?php echo $nome_usuario; ?></span>
                <span class="block text-xs md:text-sm text-white/70 truncate"><?php echo $nome_escola; ?></span>
            </div>
            
            <!-- Seta do Dropdown -->
            <i class="bi bi-caret-down-fill text-white/50 text-xs transition-transform duration-300" id="dropdown-arrow"></i>
        </div>

        <!-- Dropdown Menu (Inicialmente Oculto) -->
        <div id="profile-dropdown" class="absolute left-0 mt-2 w-full min-w-[200px] hidden glass-card rounded-xl p-2 shadow-2xl origin-top-left border border-cyan-400/20">
            <!-- Opção Perfil -->
            <a href="perfil.php" class="flex items-center gap-3 p-3 text-white/90 rounded-lg hover:bg-white/10 transition duration-150 font-medium">
                <i class="bi bi-person-fill text-lg text-cyan-300"></i>
                Meu Perfil
            </a>
            <!-- Opção Trocar Usuário -->
            <a href="login.php" class="flex items-center gap-3 p-3 text-white/90 rounded-lg hover:bg-white/10 transition duration-150 font-medium">
                <i class="bi bi-box-arrow-left text-lg text-white/70"></i>
                Trocar Usuário
            </a>
        </div>
    </div>


    <header class="mt-40 md:mt-48 mb-10 text-center animate-[slideInDown_0.8s_ease-out_forwards] drop-shadow-2xl">
        <h1 class="text-4xl md:text-5xl font-extrabold tracking-tight">
            Painel do Professor
        </h1>
        <p class="text-white/80 mt-3 text-xl md:text-2xl font-light">
            Bem-vindo(a), <strong class="text-cyan-300 font-bold"><?php echo $nome_usuario; ?></strong>! Gerencie seus recursos na <strong class="text-cyan-300 font-bold"><?php echo $nome_escola; ?></strong>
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

    <?php if ($usuario_nivel == 0):  ?>
    <div class="glass-card bg-yellow-500/10 text-white font-bold p-4 rounded-xl mb-8 shadow-xl animate-[slideInDown_0.8s_ease-out_forwards] border-yellow-500/30">
        <i class="bi bi-info-circle-fill mr-2 text-yellow-400"></i> Você tem <?php echo $equipamentos_retirados; ?> equipamento(s) atualmente sob sua responsabilidade.
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 w-full max-w-6xl pb-8">
        
        <?php
        // Cartões adaptados para o Nível Professor
        $cards = [
            ['href' => 'retirar.php', 'icon' => 'bi-box-arrow-in-up', 'text' => 'Retirar Equipamento', 'color' => 'blue'],
            ['href' => 'devolver.php', 'icon' => 'bi-arrow-repeat', 'text' => 'Devolver Equipamento', 'color' => 'green'],
            ['href' => 'problema.php', 'icon' => 'bi-exclamation-triangle-fill', 'text' => 'Relatar Problemas', 'color' => 'yellow'],
            ['href' => 'perfil.php', 'icon' => 'bi-person-fill', 'text' => 'Meu Perfil', 'color' => 'white'],
        ];

        // Se for ADM (Nível 1), adiciona o link para o Painel Administrativo
        if ($usuario_nivel == 1) {
             $cards[] = ['href' => 'tela_adm.php', 'icon' => 'bi-person-workspace', 'text' => 'Painel Administrativo', 'color' => 'indigo'];
        }

        foreach ($cards as $index => $card) {
            $icon_color_class = "text-{$card['color']}-400";
            
            // CORREÇÃO DE ROBUSTEZ: Garantindo que o match tenha uma entrada para cada cor e um default.
            $style_variable = "--color-{$card['color']}: " . match($card['color']) {
                'red' => '239, 68, 68',
                'blue' => '59, 130, 246',
                'indigo' => '99, 102, 241',
                'yellow' => '253, 224, 71', 
                'white' => '255, 255, 255',
                'green' => '34, 197, 94',
                default => '255, 255, 255', // Garante que não haja erro se uma cor desconhecida for usada
            } . ';';
            
            echo <<<HTML
            <a href="{$card['href']}"
                class="group relative overflow-hidden glass-card rounded-3xl p-6 md:p-8 flex flex-col items-center justify-center text-center cursor-pointer card-stagger card-effect 
                        hover:shadow-[0_0_40px_rgba(var(--color-{$card['color']}),0.4)]"
                style="--card-index: {$index}; {$style_variable}">
                
                <div class="absolute inset-0 transition-opacity duration-700 opacity-0 group-hover:opacity-100 z-0"
                    style="background: radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.08) 0%, transparent 70%);">
                </div>

                <i class="bi {$card['icon']} text-5xl md:text-6xl mb-4 relative z-10 {$icon_color_class} transition-all duration-300 group-hover:scale-110"></i>
                <span class="text-base md:text-xl font-bold relative z-10 text-shadow">{$card['text']}</span>
            </a>
            HTML;
        }
        ?>

    </div>

    <div id="modalSair" class="fixed inset-0 bg-black/70 z-[100] hidden justify-center items-center p-4 transition-opacity duration-300 opacity-0">
        <div class="glass-card bg-white/5 backdrop-blur-xl rounded-3xl p-8 max-w-sm w-full text-center shadow-2xl scale-90 transition-transform duration-300">
            <h2 class="text-2xl font-extrabold mb-6 text-red-400">Encerrar Sessão</h2>
            <p class="text-white/90 mb-8">Você está prestes a sair. Tem certeza?</p>
            <div class="flex justify-center gap-4">
                <a href="logout.php" id="confirmarSair" class="py-3 px-8 font-bold rounded-full bg-red-600 text-white no-underline transition-all duration-300 hover:bg-red-700 hover:scale-[1.05] shadow-lg">Sim, Sair</a>
                <button id="cancelarSair" class="py-3 px-8 font-bold border-2 border-white/30 rounded-full bg-transparent text-white no-underline transition-all duration-300 hover:bg-white/10 hover:border-white/50">Cancelar</button>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            
            // --- LÓGICA DO MODAL SAIR (existente) ---
            const btnSair = document.getElementById("btnSair");
            const modalSair = document.getElementById("modalSair");
            const modalContent = modalSair.querySelector('.scale-90'); 
            const cancelarSair = document.getElementById("cancelarSair");
            
            // Função para abrir o modal (com transição)
            btnSair.addEventListener("click", function(e) {
                e.preventDefault();
                modalSair.style.display = "flex";
                setTimeout(() => {
                    modalSair.style.opacity = "1";
                    modalContent.style.transform = "scale(1)";
                }, 10);
            });

            // Função para fechar o modal (com transição)
            cancelarSair.addEventListener("click", function() {
                modalSair.style.opacity = "0";
                modalContent.style.transform = "scale(0.9)";
                setTimeout(() => {
                    modalSair.style.display = "none";
                }, 300);
            });

            // --- LÓGICA DO DROPDOWN DE PERFIL (NOVO) ---
            const dropdownToggle = document.getElementById('profile-dropdown-toggle');
            const dropdownMenu = document.getElementById('profile-dropdown');
            const dropdownArrow = document.getElementById('dropdown-arrow');
            const dropdownContainer = document.getElementById('profile-dropdown-container');

            function toggleDropdown(isOpen) {
                // Se nenhum estado for passado, inverte o estado atual (se está aberto, fecha; se está fechado, abre)
                const shouldOpen = isOpen !== undefined ? isOpen : dropdownMenu.classList.contains('hidden');
                
                if (shouldOpen) {
                    // Abrir
                    dropdownMenu.classList.remove('hidden');
                    dropdownArrow.classList.add('rotate-180');
                    // Adiciona classes para animação de abertura
                    dropdownMenu.classList.add('animate-[fadeIn_0.2s_ease-out]');
                    dropdownMenu.classList.remove('animate-[fadeOut_0.2s_ease-out]');
                } else {
                    // Fechar
                    dropdownMenu.classList.add('animate-[fadeOut_0.2s_ease-out]'); // Assume uma classe 'fadeOut' para fechar
                    dropdownArrow.classList.remove('rotate-180');
                    
                    // Espera a animação de fadeOut terminar antes de adicionar 'hidden'
                    setTimeout(() => {
                        dropdownMenu.classList.add('hidden');
                        dropdownMenu.classList.remove('animate-[fadeIn_0.2s_ease-out]');
                        dropdownMenu.classList.remove('animate-[fadeOut_0.2s_ease-out]');
                    }, 200); // 200ms é o tempo da animação fadeIn/fadeOut
                }
            }
            
            // 1. Ouve o clique no toggle
            dropdownToggle.addEventListener('click', () => {
                toggleDropdown(); // Inverte o estado
            });

            // 2. Ouve cliques em qualquer lugar do documento para fechar o menu se for fora do container
            document.addEventListener('click', (event) => {
                if (dropdownMenu.classList.contains('hidden')) {
                    return; // Já está fechado, nada a fazer
                }
                
                // Verifica se o clique NÃO ocorreu dentro do container do dropdown
                if (!dropdownContainer.contains(event.target)) {
                    toggleDropdown(false); // Fecha o menu
                }
            });

            // --- LÓGICA DO STAGGER DOS CARDS (existente) ---
            // Aplica o efeito de cascata (stagger) nos cards
            const cards = document.querySelectorAll('.card-stagger');
            cards.forEach((card, index) => {
                // Calcula o delay com base na ordem
                const delay = (index + 1) * 0.1;
                card.style.animationDelay = `${delay}s`;
            });
        });
    </script>
</body>
</html>
