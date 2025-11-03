<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espaço Ainos - Celebre a Natureza e a Alegria</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        // Merriweather para títulos (serif) e Inter para corpo (sans-serif)
                        sans: ['Inter', 'sans-serif'],
                        serif: ['Merriweather', 'serif']
                    },
                    colors: {
                        // NOVA PALETA: Rústico Moderno
                        'ainos-principal': '#2D4B39', // Verde Floresta Escuro - Principal
                        'ainos-marrom': '#D99C52', // Ouro Envelhecido - Destaque (mais vivo!)
                        'ainos-fundo': '#F7F3E8', // Creme/Marfim - Fundo Limpo e Quente
                        'ainos-claro': '#C4A983', // Argila/Bege Médio - Secundário
                        'ainos-accent': '#5E3C1B', // Marrom Madeira Escuro - Detalhes
                    },
                    backgroundImage: {
                        // Imagem de fundo com maior contraste e efeito Parallax
                        "hero-pattern": "linear-gradient(to bottom, rgba(45,75,57,0.7), rgba(217,156,82,0.4)), url('https://placehold.co/1920x1080/C4A983/2D4B39?text=O%20Seu%20Momento%20Perfeito')",
                    }
                }
            }
        }
    </script>
    
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&family=Merriweather:wght@700;900&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    <style>
        .clip-path-trapezoid {
            clip-path: polygon(0 0, 100% 0, 100% 100%, 0 70%);
        }
    </style>
</head>

<body class="bg-ainos-fundo text-gray-800 font-sans leading-relaxed">

    <header class="bg-ainos-principal text-white p-5 shadow-2xl sticky top-0 z-50 rounded-b-3xl transform transition duration-500">
        <div class="container mx-auto flex justify-between items-center max-w-7xl">
            <a href="#" class="text-3xl font-serif font-extrabold text-white tracking-wider hover:text-ainos-marrom transition duration-300">
                <i class="fas fa-leaf mr-2 text-ainos-marrom"></i>Espaço Ainos
            </a>
            <nav>
                <ul class="flex space-x-8 text-lg font-semibold">
                    <li><a href="#sobre" class="hover:text-ainos-marrom transition duration-300">Nossa Essência</a></li>
                    <li><a href="#ambientes" class="hover:text-ainos-marrom transition duration-300">Ambientes</a></li>
                    <li><a href="#localizacao" class="hover:text-ainos-marrom transition duration-300">Onde Estamos</a></li>
                    <li><a href="#contato" class="hover:text-ainos-marrom transition duration-300">Reserve a Data</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <section id="banner" class="h-[85vh] flex flex-col justify-center items-center text-center p-8 bg-hero-pattern bg-cover bg-center bg-fixed" style="background-attachment: fixed;">
            <div class="bg-black/40 backdrop-blur-sm rounded-3xl p-10 md:p-16 max-w-5xl shadow-2xl border-4 border-ainos-marrom/70">
                <h1 class="text-5xl md:text-7xl lg:text-8xl text-white font-serif font-black mb-6 tracking-tight drop-shadow-xl">
                    Seu Evento, Nossa Casa.
                </h1>
                <p class="text-xl md:text-3xl text-ainos-fundo font-light italic drop-shadow-lg">
                    Onde o rústico encontra a sofisticação para celebrar momentos inesquecíveis.
                </p>
                <a href="#contato" class="mt-10 inline-block bg-ainos-marrom text-ainos-principal font-bold py-3 px-8 rounded-full shadow-xl hover:bg-ainos-accent hover:text-white transform hover:scale-105 transition duration-500 text-xl tracking-wider uppercase">
                    Quero Celebrar Aqui! <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>
        </section>

        <div class="w-full h-16 bg-ainos-claro -mt-8 relative z-10 clip-path-trapezoid"></div>
        
        <section id="sobre" class="py-20 px-4 bg-ainos-fundo">
            <div class="container mx-auto max-w-6xl text-center">
                <h2 class="text-5xl font-serif font-extrabold mb-4 text-ainos-principal border-b-4 border-ainos-marrom/50 inline-block pb-1">
                    Nossa Essência
                </h2>
                <p class="text-xl leading-relaxed mt-8 max-w-4xl mx-auto italic text-gray-700">
                    "Acreditamos que os melhores momentos da vida merecem um cenário que os eleve. O **Espaço Ainos** foi criado como um refúgio: um lugar onde a tranquilidade do campo se une à conveniência da cidade."
                </p>
                <div class="grid md:grid-cols-3 gap-8 mt-12 pt-8 border-t border-ainos-claro">
                    <div class="p-6 bg-white rounded-xl shadow-lg border-t-4 border-ainos-marrom">
                        <i class="fas fa-home text-4xl text-ainos-principal mb-3"></i>
                        <h3 class="text-2xl font-semibold mb-2 text-ainos-accent">Ambiente Aconchegante</h3>
                        <p class="text-gray-600">Sensação de casa de campo, com arquitetura rústica e detalhes naturais.</p>
                    </div>
                    <div class="p-6 bg-white rounded-xl shadow-lg border-t-4 border-ainos-marrom">
                        <i class="fas fa-map-marked-alt text-4xl text-ainos-principal mb-3"></i>
                        <h3 class="text-2xl font-semibold mb-2 text-ainos-accent">Fácil Acesso</h3>
                        <p class="text-gray-600">Localização central e inclusiva, perfeita para todos os seus convidados.</p>
                    </div>
                    <div class="p-6 bg-white rounded-xl shadow-lg border-t-4 border-ainos-marrom">
                        <i class="fas fa-camera-retro text-4xl text-ainos-principal mb-3"></i>
                        <h3 class="text-2xl font-semibold mb-2 text-ainos-accent">Cenário Perfeito</h3>
                        <p class="text-gray-600">Diversos "cantinhos instagramáveis" para fotos que durarão para sempre.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="ambientes" class="bg-ainos-claro py-20 px-4">
            <div class="container mx-auto max-w-7xl text-center">
                <h2 class="text-5xl font-serif font-extrabold mb-12 text-ainos-principal">
                    Ambientes Que Inspiram
                </h2>
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-10">
                    
                    <div class="bg-white p-8 rounded-2xl shadow-xl border-b-8 border-ainos-marrom hover:shadow-2xl transform hover:-translate-y-1 transition duration-500 group">
                        <i class="fas fa-fire-alt text-7xl text-ainos-accent mb-4 group-hover:text-ainos-marrom transition duration-300"></i>
                        <h3 class="text-3xl font-serif font-bold mb-3 text-ainos-principal">Espaço Gourmet & Churras</h3>
                        <p class="text-gray-700">Área perfeita para confraternizações, equipada para churrascos e coquetéis. <strong class="text-ainos-marrom">Disponível para aluguel isolado!</strong></p>
                    </div>

                    <div class="bg-white p-8 rounded-2xl shadow-xl border-b-8 border-ainos-marrom hover:shadow-2xl transform hover:-translate-y-1 transition duration-500 group">
                        <i class="fas fa-champagne-glasses text-7xl text-ainos-accent mb-4 group-hover:text-ainos-marrom transition duration-300"></i>
                        <h3 class="text-3xl font-serif font-bold mb-3 text-ainos-principal">Grande Salão de Festas</h3>
                        <p class="text-gray-700">Amplo e versátil, com pé direito alto e decoração rústica que se adapta a qualquer tema. Capacidade flexível.</p>
                    </div>

                    <div class="bg-white p-8 rounded-2xl shadow-xl border-b-8 border-ainos-marrom hover:shadow-2xl transform hover:-translate-y-1 transition duration-500 group">
                        <i class="fas fa-utensils text-7xl text-ainos-accent mb-4 group-hover:text-ainos-marrom transition duration-300"></i>
                        <h3 class="text-3xl font-serif font-bold mb-3 text-ainos-principal">Cozinha Completa</h3>
                        <p class="text-gray-700">Totalmente equipada para garantir o conforto do seu buffet e o sucesso gastronômico do seu evento.</p>
                    </div>
                    
                    <div class="bg-white p-8 rounded-2xl shadow-xl border-b-8 border-ainos-marrom hover:shadow-2xl transform hover:-translate-y-1 transition duration-500 group">
                        <i class="fas fa-tree text-7xl text-ainos-accent mb-4 group-hover:text-ainos-marrom transition duration-300"></i>
                        <h3 class="text-3xl font-serif font-bold mb-3 text-ainos-principal">Jardim e Área de Convívio</h3>
                        <p class="text-gray-700">Cantinho tranquilo e charmoso ao ar livre, ideal para um coquetel ou uma pausa relaxante.</p>
                    </div>

                    <div class="bg-white p-8 rounded-2xl shadow-xl border-b-8 border-ainos-marrom hover:shadow-2xl transform hover:-translate-y-1 transition duration-500 group">
                        <i class="fas fa-wheelchair text-7xl text-ainos-accent mb-4 group-hover:text-ainos-marrom transition duration-300"></i>
                        <h3 class="text-3xl font-serif font-bold mb-3 text-ainos-principal">Infraestrutura Inclusiva</h3>
                        <p class="text-gray-700">Banheiros amplos e acessíveis garantem que todos os seus convidados se sintam bem-vindos e confortáveis.</p>
                    </div>
                    
                    <div class="bg-white p-8 rounded-2xl shadow-xl border-b-8 border-ainos-marrom hover:shadow-2xl transform hover:-translate-y-1 transition duration-500 group">
                        <i class="fas fa-lightbulb text-7xl text-ainos-accent mb-4 group-hover:text-ainos-marrom transition duration-300"></i>
                        <h3 class="text-3xl font-serif font-bold mb-3 text-ainos-principal">O Seu Estilo</h3>
                        <p class="text-gray-700">O design neutro e elegante do Espaço Ainos é a tela perfeita para você criar a decoração dos seus sonhos!</p>
                    </div>

                </div>
            </div>
        </section>

        <section id="localizacao" class="py-20 px-4 text-center bg-ainos-fundo">
            <div class="container mx-auto max-w-5xl">
                <h2 class="text-5xl font-serif font-extrabold mb-8 text-ainos-principal">
                    Localização Privilegiada
                </h2>
                <p class="text-xl mb-8">Estamos em uma área de fácil acesso em Santos, com a tranquilidade e segurança que seu evento merece. Venha nos visitar!</p>
                
                <div class="mt-8 rounded-3xl overflow-hidden shadow-2xl border-4 border-ainos-marrom/50">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3644.209148560086!2d-46.33383832483842!3d-23.96583097850029!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x94ce1c41b80c33a9%3A0x8846174a81c15f94!2sRua%20Ernesto%20Fulgoso%2C%20146%20-%20Encruzilhada%2C%20Santos%20-%20SP%2C%2011070-050!5e0!3m2!1spt-BR!2sbr!4v1701389270743!5m2!1spt-BR!2sbr" class="w-full h-[450px] border-0" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
                
                <address class="mt-6 text-2xl font-bold text-ainos-accent not-italic">
                    Rua Ernesto Fulgoso, 146 - Santos - SP
                </address>
                <a href="https://maps.app.goo.gl/SEq9c6tS5gQkE2b86" target="_blank" class="text-lg text-ainos-marrom hover:underline mt-1 inline-block">
                    <i class="fas fa-directions mr-1"></i> Traçar Rota no Google Maps
                </a>
            </div>
        </section>
        
        <section id="contato" class="bg-ainos-principal py-20 px-4 text-center text-white">
            <div class="container mx-auto max-w-6xl">
                <h2 class="text-5xl font-serif font-extrabold mb-6 text-ainos-marrom">
                    Reserve Sua Data Agora!
                </h2>
                <p class="text-2xl mb-12 font-light italic">
                    Transforme seu sonho em realidade no espaço mais acolhedor de Santos.
                </p>

                <div class="grid md:grid-cols-2 gap-12 text-left">
                    
                    <!-- Coluna 1: Contato Imediato (WhatsApp) -->
                    <div class="bg-ainos-accent/50 p-8 rounded-3xl shadow-2xl border-4 border-ainos-marrom/70 flex flex-col justify-center items-center text-center">
                        <i class="fab fa-whatsapp text-6xl text-ainos-marrom mb-4"></i>
                        <h3 class="text-3xl font-serif font-bold mb-4">Fale Conosco pelo WhatsApp</h3>
                        <p class="text-lg mb-6">Para orçamentos urgentes e verificação de datas em tempo real, use nosso canal direto.</p>
                        
                        <a href="https://wa.me/5513997232252?text=Ol%C3%A1,%20gostaria%20de%20saber%20mais%20sobre%20a%20disponibilidade%20e%20valores%20do%20Espa%C3%A7o%20Ainos." target="_blank" class="w-full inline-flex items-center justify-center space-x-3 bg-ainos-marrom text-ainos-principal font-black py-4 px-6 rounded-full shadow-2xl hover:bg-green-600 hover:text-white transform hover:scale-105 transition duration-500 text-xl uppercase tracking-wider">
                            <i class="fab fa-whatsapp text-2xl"></i>
                            <span>Conversar Agora</span>
                        </a>
                    </div>

                    <!-- Coluna 2: Formulário de Contato -->
                    <div class="bg-ainos-fundo p-8 rounded-3xl shadow-2xl border-4 border-ainos-marrom/70 text-ainos-principal">
                        <h3 class="text-3xl font-serif font-bold mb-6 text-ainos-principal text-center">Orçamento Rápido</h3>
                        
                        <!-- Mensagem de feedback do formulário -->
                        <div id="form-message" class="hidden bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl mb-4 text-center font-semibold" role="alert">
                            <span class="block sm:inline">Formulário enviado com sucesso! Entraremos em contato em breve.</span>
                        </div>
                        
                        <form id="contact-form" class="space-y-4">
                            <div>
                                <label for="nome" class="block text-lg font-semibold mb-1">Seu Nome Completo</label>
                                <input type="text" id="nome" name="nome" required class="w-full p-3 rounded-xl border-2 border-ainos-claro focus:border-ainos-marrom focus:ring-ainos-marrom transition duration-300 placeholder:text-gray-500">
                            </div>
                            <div>
                                <label for="email" class="block text-lg font-semibold mb-1">Seu Melhor Email</label>
                                <input type="email" id="email" name="email" required class="w-full p-3 rounded-xl border-2 border-ainos-claro focus:border-ainos-marrom focus:ring-ainos-marrom transition duration-300 placeholder:text-gray-500">
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                 <div>
                                    <label for="evento" class="block text-lg font-semibold mb-1">Tipo de Evento</label>
                                    <select id="evento" name="evento" required class="w-full p-3 rounded-xl border-2 border-ainos-claro focus:border-ainos-marrom focus:ring-ainos-marrom transition duration-300 bg-white">
                                        <option value="">Selecione</option>
                                        <option value="casamento">Casamento</option>
                                        <option value="aniversario">Aniversário</option>
                                        <option value="corporativo">Corporativo</option>
                                        <option value="social">Outro Evento Social</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="data" class="block text-lg font-semibold mb-1">Data Estimada</label>
                                    <input type="date" id="data" name="data" class="w-full p-3 rounded-xl border-2 border-ainos-claro focus:border-ainos-marrom focus:ring-ainos-marrom transition duration-300 placeholder:text-gray-500">
                                </div>
                            </div>
                            <div>
                                <label for="mensagem" class="block text-lg font-semibold mb-1">Mensagem/Detalhes</label>
                                <textarea id="mensagem" name="mensagem" rows="3" class="w-full p-3 rounded-xl border-2 border-ainos-claro focus:border-ainos-marrom focus:ring-ainos-marrom transition duration-300 placeholder:text-gray-500"></textarea>
                            </div>
                            <button type="submit" class="w-full bg-ainos-principal text-white font-bold py-3 rounded-full shadow-lg hover:bg-ainos-accent transition duration-300 text-lg uppercase tracking-wider">
                                Enviar Orçamento <i class="fas fa-paper-plane ml-2"></i>
                            </button>
                        </form>
                    </div>
                    
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-ainos-accent text-ainos-fundo py-6 text-center text-md rounded-t-3xl shadow-2xl">
        <div class="container mx-auto">
            <p>© 2025 Espaço Ainos. Onde a sua celebração é a nossa prioridade.</p>
            <div class="flex justify-center space-x-4 mt-2">
                <a href="#" class="hover:text-ainos-marrom transition duration-300"><i class="fab fa-instagram"></i></a>
                <a href="#" class="hover:text-ainos-marrom transition duration-300"><i class="fab fa-facebook"></i></a>
            </div>
        </div>
    </footer>

    <script>
        // Smooth scrolling para os links da navegação
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Lógica simples para submissão do formulário (sem backend real)
        document.getElementById('contact-form').addEventListener('submit', function(e) {
            e.preventDefault();
            const messageBox = document.getElementById('form-message');
            
            // Exibe a mensagem de sucesso
            messageBox.classList.remove('hidden');

            // Limpa o formulário
            this.reset();
            
            // Oculta a mensagem de sucesso após 5 segundos
            setTimeout(() => {
                messageBox.classList.add('hidden');
            }, 5000);

        });
    </script>

</body>
</html>
