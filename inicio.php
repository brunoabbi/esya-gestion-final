<?php
require_once 'includes/config.php';

// Configuración específica para la página de inicio
$page_title = APP_NAME . ' - Inicio';
$page_subtitle = 'Jefatura de Educación y Capacitación';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= $page_title ?></title>
    <link rel="icon" type="image/png" href="assets/logo.png" />

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Estilos unificados -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/unified_header_footer.css">
    <link rel="stylesheet" href="assets/css/inicio.css">
    
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(135deg, #1b2b44, #243b55);
        }
        video {
            object-fit: cover;
            width: 100%;
            height: 100%;
        }
        @keyframes fade-in {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in { animation: fade-in 1s ease-out; }
    </style>
</head>

<body class="min-h-screen flex flex-col text-white relative">
    <!-- Video de fondo -->
    <video autoplay muted loop playsinline class="hidden md:block absolute top-0 left-0 w-full h-full -z-10 object-cover">
        <source src="assets/horizontal.mp4" type="video/mp4">
    </video>
  
    <video id="mobileVideo" autoplay muted loop playsinline class="block md:hidden absolute top-0 left-0 w-full h-full -z-10 object-cover">
        <source src="assets/vertical.mp4" type="video/mp4">
    </video>

    <div class="absolute inset-0 bg-black/40 -z-10"></div>

    <!-- NAVBAR -->
    <nav class="w-full bg-white/10 backdrop-blur-md shadow-md fixed top-0 left-0 z-50">
        <div class="max-w-7xl mx-auto flex justify-between items-center px-6 py-3">
            <div class="flex items-center gap-2">
                <!-- Logo o elemento de marca -->
            </div>
            <div class="relative">
                <button id="dropdownBtn" class="text-white font-semibold hover:text-blue-300 transition">
                    ▼
                </button>
                <div id="dropdownMenu" class="hidden absolute right-0 mt-2 w-48 bg-[#1b2b44]/95 rounded-lg shadow-lg overflow-hidden">
                    <a href="nuestrahistoria.php" class="block px-4 py-3 hover:bg-white/10 transition">Nuestra Historia</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <main class="flex flex-col justify-center items-center flex-grow pt-32 px-4 text-center">
        <img src="assets/logo.png" alt="Escudo" class="w-36 h-36 mb-6 animate-fade-in" />
        <h1 class="text-3xl md:text-4xl font-bold mb-4">¡Bienvenidos al Sistema de Gestión!</h1>
        <p class="text-lg text-gray-200 mb-10">Selecciona una opción:</p>
        
        <div class="flex flex-wrap justify-center gap-6 mb-16">
            <a href="formacion_agentes.php" 
               class="px-8 py-3 rounded-full bg-gradient-to-r from-blue-800 to-blue-600 shadow-lg font-semibold transition transform hover:scale-105">
                Formación de agentes
            </a>
            <a href="#" id="comingSoonBtn"
               class="px-8 py-3 rounded-full bg-gradient-to-r from-blue-700 to-blue-600 shadow-lg font-semibold transition transform hover:scale-105">
                Capacitación continua
            </a>
        </div>
    </main>

    <!-- FOOTER -->
    <footer class="bg-black/40 backdrop-blur-md text-center py-4 text-sm mt-auto">
        &copy; 2025 Sistema Web de Gestión - 
        <span class="font-medium">Escuela de suboficiales y agentes "Agente Juan José Vides"</span>
    </footer>

    <!-- JavaScript -->
    <script>
        // Dropdown menu functionality
        const btn = document.getElementById("dropdownBtn");
        const menu = document.getElementById("dropdownMenu");
        btn.addEventListener("click", () => {
            menu.classList.toggle("hidden");
        });

        // Mobile video autoplay
        const mobileVideo = document.getElementById("mobileVideo");
        window.addEventListener("load", () => {
            mobileVideo.play().catch(() => {
                document.addEventListener("touchstart", () => {
                    mobileVideo.play();
                }, { once: true });
            });
        });

        // Coming soon button alert
        document.getElementById('comingSoonBtn').addEventListener('click', function(e) {
            e.preventDefault();
            alert('Esta funcionalidad estará disponible próximamente.');
        });
    </script>
</body>
</html>