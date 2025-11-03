<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sobre o BoostNote - Gestão Inteligente de Equipamentos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* Reutiliza o estilo de fundo e animação do site original (registrar_equipamentos.php) */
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
        /* Cor de destaque para o texto e ícones, inspirada no botão de cadastro do seu original */
        .text-boost-primary { color: #00BCD4; }
        .bg-boost-primary { background-color: #00BCD4; }
        .bg-boost-primary:hover { background-color: #0097A7; }
    </style>
</head>
<body class="bg-[linear-gradient(-45deg,#6a11cb,#2575fc,#6a11cb,#2575fc)] bg-[length:400%_400%] animate-[gradientBG_15s_ease_infinite] text-white min-h-screen flex flex-col items-center p-4 md:p-8">

    <nav class="w-full flex justify-between items-center py-4 px-6 fixed top-0 left-0 z-50">
        <div class="text-3xl font-extrabold tracking-widest drop-shadow-lg text-boost-primary">BoostNote</div>
        <a href="javascript:history.back()" class="bg-white/20 hover:bg-white/30 backdrop-blur-sm transition-colors duration-300 rounded-full py-2 px-4 flex items-center gap-2 text-sm md:text-base font-semibold">
            <i class="bi bi-box-arrow-left"></i> Voltar
        </a>
    </nav>
    
    <div class="bg-white/10 backdrop-blur-lg rounded-[2.5rem] p-8 md:p-14 max-w-5xl w-full shadow-2xl mt-24 md:mt-32 animate-[fadeInUp_0.8s_ease-out_forwards]">

        <h1 class="text-5xl md:text-6xl font-black mb-4 drop-shadow-lg text-center">
            O que é <span class="text-boost-primary">BoostNote</span>?
        </h1>
        <p class="text-xl text-white/80 font-medium mb-10 text-center">
            A gestão de equipamentos escolares reinventada: Simples, Rápida e Transparente.
        </p>

        <div class="bg-white/5 p-8 rounded-3xl mb-12 border border-white/10 shadow-xl">
            <div class="flex items-center justify-center space-x-4 mb-6">
                <i class="bi bi-lightbulb text-6xl text-boost-primary"></i>
                <h2 class="text-3xl font-bold">Nosso Intuito e Missão</h2>
            </div>
            <p class="text-lg text-white/90 leading-relaxed text-center">
                O **BoostNote** nasceu da necessidade de eliminar a confusão e a burocracia na locação de equipamentos (como Chromebooks, projetores e tablets) dentro das escolas. Nossa missão é oferecer uma ferramenta digital que garanta que o recurso certo chegue ao professor certo, na hora certa, com responsabilidade e controle total.
            </p>
        </div>

        <h2 class="text-4xl font-black mb-8 text-center drop-shadow-lg">
            Por que Adotar o <span class="text-boost-primary">BoostNote</span> na Escola?
        </h2>
        
        <div class="grid md:grid-cols-3 gap-8">
            
            <div class="bg-white/5 p-6 rounded-2xl border border-white/10 shadow-lg transition-all duration-300 hover:bg-white/10 transform hover:scale-[1.03]">
                <i class="bi bi-speedometer2 text-4xl text-boost-primary mb-3"></i>
                <h3 class="text-xl font-bold mb-2">Máxima Rapidez</h3>
                <p class="text-sm text-white/80">O professor agenda o equipamento em segundos, eliminando filas e planilhas confusas. Menos tempo com burocracia, mais tempo ensinando.</p>
            </div>

            <div class="bg-white/5 p-6 rounded-2xl border border-white/10 shadow-lg transition-all duration-300 hover:bg-white/10 transform hover:scale-[1.03]">
                <i class="bi bi-check2-square text-4xl text-boost-primary mb-3"></i>
                <h3 class="text-xl font-bold mb-2">Controle Total</h3>
                <p class="text-sm text-white/80">O administrador tem uma visão clara e em tempo real de quem está com qual equipamento e quando ele deve ser devolvido. Sem perdas ou desencontros.</p>
            </div>

            <div class="bg-white/5 p-6 rounded-2xl border border-white/10 shadow-lg transition-all duration-300 hover:bg-white/10 transform hover:scale-[1.03]">
                <i class="bi bi-eye text-4xl text-boost-primary mb-3"></i>
                <h3 class="text-xl font-bold mb-2">Transparência</h3>
                <p class="text-sm text-white/80">O histórico de uso de cada equipamento fica registrado. Ideal para prestação de contas e para identificar a necessidade de manutenção.</p>
            </div>
        </div>

        <h2 class="text-4xl font-black mt-12 mb-8 text-center drop-shadow-lg">
            O que Você Encontra no Site
        </h2>

        <ul class="space-y-4 text-left mx-auto max-w-2xl">
            <li class="flex items-center space-x-3 bg-white/5 p-4 rounded-xl border border-white/10">
                <i class="bi bi-calendar-check text-2xl text-boost-primary"></i>
                <span class="text-lg font-semibold">Agendamento Simplificado:</span> <span class="text-white/80">Professores reservam equipamentos em apenas 3 cliques.</span>
            </li>
            <li class="flex items-center space-x-3 bg-white/5 p-4 rounded-xl border border-white/10">
                <i class="bi bi-gear text-2xl text-boost-primary"></i>
                <span class="text-lg font-semibold">Gestão Administrativa:</span> <span class="text-white/80">Área exclusiva para Admins gerenciarem o inventário e aprovarem retiradas.</span>
            </li>
            <li class="flex items-center space-x-3 bg-white/5 p-4 rounded-xl border border-white/10">
                <i class="bi bi-list-task text-2xl text-boost-primary"></i>
                <span class="text-lg font-semibold">Status em Tempo Real:</span> <span class="text-white/80">Saiba instantaneamente se um equipamento está disponível, emprestado ou em manutenção.</span>
            </li>
        </ul>
        
        <div class="mt-12 text-center">
            <a href="tela_inicial.php" class="inline-block bg-boost-primary hover:bg-[#0097A7] text-white py-3 px-10 rounded-full font-bold shadow-2xl transition-all duration-300 text-lg uppercase transform hover:scale-105">
                Começar a Usar Agora
            </a>
        </div>
    </div>
</body>
</html>