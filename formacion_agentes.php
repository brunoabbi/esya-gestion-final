<?php
require_once 'includes/config.php';

// Configuración específica para la página
$page_title = APP_NAME . ' - Formación de Agentes';
$breadcrumb = [
    ['url' => 'inicio.php', 'text' => 'Inicio'],
    ['text' => 'Formación de Agentes']
];

$systems = [
    [
        'title' => 'Sistema de Gestión de la ESyA',
        'description' => 'Gestión integral de la Escuela de Suboficiales y Agentes - Control de cursantes, materias, asistencia y novedades.',
        'link' => 'esya.php',
        'image' => 'assets/gestion.png',
        'class' => '',
        'btn_class' => 'bg-gradient-to-r from-blue-500 to-cyan-600 hover:from-blue-600 hover:to-cyan-700',
        'btn_text' => 'Acceder'
    ],
    [
        'title' => 'Aula Virtual',
        'description' => 'Plataforma destinada a los cursantes para brindarles recursos digitales para su formación.',
        'link' => '#',
        'image' => 'assets/aulavirtual.png',
        'class' => 'disabled',
        'btn_class' => 'bg-gradient-to-r from-blue-500 to-cyan-600 hover:from-blue-600 hover:to-cyan-700 opacity-70 cursor-not-allowed',
        'btn_text' => 'En Desarrollo'
    ]
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($page_title) ?></title>
  <link rel="icon" type="image/png" href="assets/logo.png">
  
  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  
  <!-- Estilos unificados -->
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/unified_header_footer.css">
  
  <style>
    body { 
        font-family: 'Inter', sans-serif; 
        background: linear-gradient(135deg, #1b2b44, #243b55, #111827);
        min-height: 100vh;
    }
    
    /* Estilos para el menú desplegable fijo */
    .dropdown-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: transparent;
      z-index: 40;
      display: none;
    }
    
    .dropdown-overlay.active {
      display: block;
    }
    
    .dropdown-menu {
      opacity: 0;
      visibility: hidden;
      transform: translateY(-10px);
      transition: all 0.3s ease;
    }
    
    .dropdown-menu.active {
      opacity: 1;
      visibility: visible;
      transform: translateY(0);
    }
    
    .nav-card {
        transition: all 0.3s ease;
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(10px);
        border-radius: 1rem;
    }
    .nav-card:hover {
        transform: translateY(-3px) scale(1.01);
    }
    .disabled {
        opacity: 0.8;
    }
  </style>
</head>

<body class="min-h-screen flex flex-col text-gray-100">

  <!-- Navbar -->
  <nav class="fixed top-0 w-full z-50 bg-black/30 backdrop-blur-md border-b border-white/10 shadow-md">
    <div class="max-w-7xl mx-auto px-6 py-3 flex justify-between items-center">
      <a href="inicio.php" class="flex items-center space-x-3 text-white font-bold tracking-wide text-lg">
        <img src="assets/logo.png" alt="Logo" class="w-9">
      </a>
      <div class="relative">
        <button id="menuButton" class="px-3 py-1 bg-white/10 hover:bg-white/20 rounded-md transition text-sm flex items-center">
          <span>Menú</span>
          <span class="ml-1">▼</span>
        </button>
        <div id="dropdownMenu" class="dropdown-menu absolute right-0 mt-2 bg-gray-900/95 border border-white/10 rounded-lg shadow-lg overflow-hidden z-50">
          <a href="inicio.php" class="block px-4 py-2 text-sm hover:bg-blue-600 hover:text-white transition-colors">Inicio</a>
          <a href="./nuestrahistoria.php" class="block px-4 py-2 text-sm hover:bg-blue-600 hover:text-white transition-colors">Nuestra Historia</a>
        </div>
      </div>
    </div>
  </nav>
  
  <!-- Overlay para cerrar el menú al hacer clic fuera -->
  <div id="dropdownOverlay" class="dropdown-overlay"></div>

  <!-- Main Content -->
  <main class="flex-1 flex flex-col items-center justify-center pt-28 pb-16 px-4">
    <h1 class="text-3xl sm:text-4xl font-extrabold text-white mb-4 text-center">
      Formación de Agentes
    </h1>
    <p class="text-lg text-gray-300 mb-8 text-center">Seleccione el sistema al que desea acceder</p>

    <div class="grid gap-6 sm:grid-cols-2 max-w-4xl w-full">
      <?php foreach ($systems as $system): ?>
      <!-- Card -->
      <div class="nav-card <?= $system['class'] ?> p-5 flex flex-col items-center text-center shadow-lg">
        <img src="<?= $system['image'] ?>" alt="<?= htmlspecialchars($system['title']) ?>" class="w-16 mb-3 drop-shadow-lg">
        <h2 class="text-lg font-semibold text-white mb-2"><?= htmlspecialchars($system['title']) ?></h2>
        <p class="text-gray-300 text-xs leading-relaxed mb-4">
          <?= htmlspecialchars($system['description']) ?>
        </p>
        <a href="<?= $system['link'] ?>" class="px-5 py-1.5 rounded-xl font-semibold <?= $system['btn_class'] ?> text-white text-sm shadow-md hover:shadow-lg transition">
          <?= htmlspecialchars($system['btn_text']) ?>
        </a>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Back button -->
    <div class="mt-10">
      <a href="inicio.php" class="px-5 py-1.5 rounded-xl font-semibold bg-gradient-to-r from-gray-600 to-gray-700 text-white text-sm shadow-md hover:shadow-lg hover:from-gray-700 hover:to-gray-800 transition">
        Volver al Inicio
      </a>
    </div>
  </main>

  <!-- Footer -->
  <footer class="bg-black/30 border-t border-white/10 py-4 backdrop-blur-sm mt-auto">
    <div class="max-w-7xl mx-auto text-center">
      <p class="text-sm text-gray-400">
        © 2025 Sistema Web de Gestión - Escuela de Suboficiales y Agentes "Agente Juan José Vides"
      </p>
    </div>
  </footer>

  <!-- JavaScript para el dropdown fijo -->
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const menuButton = document.getElementById('menuButton');
      const dropdownMenu = document.getElementById('dropdownMenu');
      const dropdownOverlay = document.getElementById('dropdownOverlay');
      
      // Función para abrir el menú
      function openMenu() {
        dropdownMenu.classList.add('active');
        dropdownOverlay.classList.add('active');
      }
      
      // Función para cerrar el menú
      function closeMenu() {
        dropdownMenu.classList.remove('active');
        dropdownOverlay.classList.remove('active');
      }
      
      // Alternar menú al hacer clic en el botón
      menuButton.addEventListener('click', function(e) {
        e.stopPropagation();
        if (dropdownMenu.classList.contains('active')) {
          closeMenu();
        } else {
          openMenu();
        }
      });
      
      // Cerrar menú al hacer clic fuera
      dropdownOverlay.addEventListener('click', closeMenu);
      
      // Cerrar menú al seleccionar una opción
      dropdownMenu.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', closeMenu);
      });
      
      // Prevenir que el menú se cierre al hacer clic dentro del mismo
      dropdownMenu.addEventListener('click', function(e) {
        e.stopPropagation();
      });
      
      // Prevenir click en elementos deshabilitados
      document.querySelectorAll('.disabled a').forEach(link => {
        link.addEventListener('click', (e) => {
          e.preventDefault();
          alert('Esta funcionalidad está en desarrollo y estará disponible próximamente.');
        });
      });
    });
  </script>
</body>
</html>