<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user = $auth->getUserInfo();
$db = new Database();
$conn = $db->getConnection();

// Función para verificar si una tabla existe
function tableExists($conn, $tableName)
{
    $result = $conn->query("SHOW TABLES LIKE '$tableName'");
    return $result->num_rows > 0;
}

// Función segura para contar registros
function safeCount($conn, $table, $where = '')
{
    if (!tableExists($conn, $table)) {
        return 0;
    }

    try {
        $query = "SELECT COUNT(*) as total FROM $table";
        if (!empty($where)) {
            $query .= " WHERE $where";
        }

        $result = $conn->query($query);
        if ($result) {
            return $result->fetch_assoc()['total'];
        }
        return 0;
    } catch (Exception $e) {
        error_log("Error counting records from $table: " . $e->getMessage());
        return 0;
    }
}

// Obtener estadísticas de manera segura
$stats = [
    'aspirantes' => safeCount($conn, 'aspirantes'),
    'activos' => safeCount($conn, 'aspirantes', "estado = 'activo'"),
    'asistencias_hoy' => 0
];

// Asistencias de hoy (solo si la tabla existe) - CORREGIDO: solo presentes
if (tableExists($conn, 'asistencia')) {
    $today = date('Y-m-d');
    // Contar solo los registros donde presente = 1 (true)
    $stats['asistencias_hoy'] = safeCount($conn, 'asistencia', "fecha = '$today' AND presente = 1");

    // Asegurar que no supere el total de aspirantes
    if ($stats['asistencias_hoy'] > $stats['aspirantes']) {
        $stats['asistencias_hoy'] = $stats['aspirantes'];
    }
}

// Verificar si es necesario crear tablas básicas
$tablesToCheck = ['aspirantes', 'asistencia', 'materias'];
$missingTables = [];

foreach ($tablesToCheck as $table) {
    if (!tableExists($conn, $table)) {
        $missingTables[] = $table;
    }
}

// Si el usuario es admin y faltan tablas, mostrar alerta
$showSetupAlert = (!empty($missingTables) && $user['rol'] === 'admin');
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo APP_NAME; ?> - Dashboard</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  
  <!-- Estilos unificados -->
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/unified_header_footer.css">
  
  <style>

    :root {
  --card-1-start: #4facfe;
  --card-1-end: #00f2fe;
  --card-2-start: #fa709a;
  --card-2-end: #fee140;
  --card-3-start: #43e97b;
  --card-3-end: #38f9d7;
}

body {
      font-family: 'Inter', sans-serif;
      padding-top: 4rem;
      background-image: linear-gradient(to bottom right, #0A0E1A, #1A1F30, #0A0E1A);
      background-attachment: fixed;
      min-height: 100vh;
    }

    .btn-outline-alt {
      transition: all 0.3s ease;
      position: relative;
      z-index: 1;
      padding: 14px 36px;
      border-radius: 9999px;
      font-weight: 600;
      font-size: 1.125rem;
      color: #0000008a; /* Color de texto base */
      border: 2px solid transparent; /* Borde transparente para el efecto */
      background-image: linear-gradient(to right, #c2c3ff, #c5c5c5);
      background-origin: border-box;
      background-clip: padding-box, border-box;
    }

    .btn-outline-alt:hover {
      color: #ffffff; /* Color de texto del hover */
      transform: translateY(-2px);
      box-shadow: 0 4px 20px rgba(255, 255, 255, 0.4);
      background-image: linear-gradient(to right, #2339ff93, #5d75ff54);
      background-clip: border-box;
    }

    .text-gradient-alt {
      
      -webkit-text-fill-color: white;
    }
    

/* Estilos base para las cards */
.modern-card {
  position: relative;
  border-radius: 24px;
  overflow: hidden;
  padding: 2.5rem 1.5rem;
  backdrop-filter: blur(12px);
  background: rgba(255, 255, 255, 0.07);
  border: 1px solid rgba(255, 255, 255, 0.1);
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
  transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
  z-index: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  height: 100%;
  min-height: 280px;
}

.modern-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 5px;
  background: linear-gradient(90deg, var(--start-color), var(--end-color));
  z-index: 2;
}

.modern-card::after {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: 24px;
  padding: 2px;
  background: linear-gradient(45deg, var(--start-color), transparent, var(--end-color));
  -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
  -webkit-mask-composite: xor;
  mask-composite: exclude;
  opacity: 0;
  transition: opacity 0.4s ease;
  z-index: -1;
}

.modern-card:hover {
  transform: translateY(-8px) scale(1.02);
  box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
}

.modern-card:hover::after {
  opacity: 1;
}

.card-1 { --start-color: var(--card-1-start); --end-color: var(--card-1-end); }
.card-2 { --start-color: var(--card-2-start); --end-color: var(--card-2-end); }
.card-3 { --start-color: var(--card-3-start); --end-color: var(--card-3-end); }

.stat-container {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  width: 100%;
  margin-bottom: 1rem;
}

.stat-number {
  font-size: 4.5rem;
  font-weight: 800;
  line-height: 1;
  background: linear-gradient(135deg, var(--start-color), var(--end-color));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  margin-bottom: 0.5rem;
  text-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
  position: relative;
  display: inline-block;
}

.stat-number::after {
  content: '';
  position: absolute;
  bottom: -10px;
  left: 50%;
  transform: translateX(-50%);
  width: 60%;
  height: 5px;
  background: linear-gradient(90deg, var(--start-color), var(--end-color));
  border-radius: 4px;
  transform: translateX(-50%) scaleX(0);
  transform-origin: center;
  transition: transform 0.5s ease;
}

.modern-card:hover .stat-number::after {
  transform: translateX(-50%) scaleX(1);
}

.stat-icon {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(10px);
  color: white;
  font-size: 1.8rem;
  margin-bottom: 1.5rem;
  position: relative;
  z-index: 2;
  transition: all 0.3s ease;
}

.stat-icon i {
  background: linear-gradient(135deg, var(--start-color), var(--end-color));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.stat-title {
  font-size: 1.5rem;
  font-weight: 700;
  color: white;
  margin-bottom: 0.5rem;
  width: 100%;
}

.stat-description {
  color: rgba(255, 255, 255, 0.7);
  font-size: 0.95rem;
  max-width: 200px;
  margin: 0 auto;
  line-height: 1.5;
}

/* Estilos para dispositivos móviles */
@media (max-width: 768px) {
  .modern-card {
    padding: 1.5rem 1rem;
    border-radius: 20px;
    min-height: 220px;
  }
  
  .stat-icon {
    width: 45px;
    height: 45px;
    font-size: 1.4rem;
    margin-bottom: 1rem;
  }
  
  .stat-number {
    font-size: 3rem;
    margin-bottom: 0.3rem;
  }
  
  .stat-number::after {
    height: 3px;
    bottom: -6px;
  }
  
  .stat-title {
    font-size: 1.2rem;
    margin-bottom: 0.3rem;
  }
  
  .stat-description {
    font-size: 0.85rem;
    max-width: 160px;
  }
  
  /* Ocultar ícono en móviles cuando tenga la clase mobile-hide-icon */
  .mobile-hide-icon .stat-icon {
    display: none;
  }
  
  /* Ajustar grid para móviles */
  .stats-grid {
    gap: 1rem;
  }
}

/* Para pantallas muy pequeñas (menos de 400px) */
@media (max-width: 400px) {
  .modern-card {
    padding: 1.2rem 0.8rem;
    min-height: 200px;
  }
  
  .stat-number {
    font-size: 2.5rem;
  }
  
  .stat-title {
    font-size: 1.1rem;
  }
  
  .stat-description {
    font-size: 0.8rem;
    max-width: 140px;
  }
  
  /* Ocultar ícono en pantallas muy pequeñas incluso sin clase */
  .stat-icon {
    display: none;
  }
  
  .stats-grid {
    gap: 0.8rem;
  }
}

/* Resto del CSS (partículas, animaciones, etc.) se mantiene igual */
.particles {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  overflow: hidden;
  z-index: -1;
  pointer-events: none;
}

.particle {
  position: absolute;
  background: linear-gradient(var(--start-color), var(--end-color));
  border-radius: 50%;
  opacity: 0.3;
  animation: float 15s infinite linear;
}

@keyframes float {
  0% {
    transform: translateY(0) translateX(0) rotate(0deg);
    opacity: 0.3;
  }
  100% {
    transform: translateY(-100px) translateX(50px) rotate(360deg);
    opacity: 0;
  }
}

.glow-effect {
  position: absolute;
  width: 200px;
  height: 200px;
  background: radial-gradient(circle, var(--start-color) 0%, transparent 70%);
  opacity: 0;
  filter: blur(60px);
  z-index: -1;
  transition: opacity 0.5s ease;
}

.modern-card:hover .glow-effect {
  opacity: 0.15;
}


.stats-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 1.5rem;
}

@media (min-width: 768px) {
  .stats-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}
  </style>
</head>

<body class="min-h-screen flex flex-col text-gray-100">
<!-- Navbar -->
<nav class="fixed top-0 left-0 w-full z-50 bg-gray-900/30 backdrop-blur-xl shadow-xl border-b border-blue-700/30">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between items-center h-16">

      <div class="flex items-center">
        <a href="dashboard.php" class="flex items-center space-x-2">
          <img src="assets/logo.png" alt="Logo" class="h-10 w-10">
        </a>
      </div>

      <div class="hidden md:flex space-x-6">
        <!-- Espacio para elementos de navegación adicionales -->
      </div>

      <div class="hidden md:flex items-center space-x-3 relative group">
        <div class="w-10 h-10 rounded-full bg-violet-600 flex items-center justify-center font-bold text-white cursor-pointer text-base shadow-md ring-2 ring-violet-400 ring-offset-2 ring-offset-[#0A0E1A]">
          <?php echo strtoupper(substr($user['nombre_completo'], 0, 2)); ?>
        </div>
        <span class="text-gray-200 font-medium"><?php echo htmlspecialchars($user['nombre_completo']); ?></span>

        <div class="absolute right-0 mt-2 top-full w-48 bg-gray-800 rounded-lg shadow-2xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 transform group-hover:translate-y-2 border border-gray-700 z-10">
          <a href="perfil.php" class="block px-4 py-2 text-gray-200 hover:bg-violet-700/50 rounded-t-lg transition-colors duration-200">
            <i class="fas fa-user-circle mr-2"></i> Perfil
          </a>
          <button onclick="openLogoutModal()" class="block w-full text-left px-4 py-2 text-gray-200 hover:bg-violet-700/50 rounded-b-lg transition-colors duration-200">
  <i class="fas fa-sign-out-alt mr-2"></i> Cerrar sesión
</button>

        </div>
      </div>

      <div class="md:hidden flex items-center">
        <button id="menu-btn" class="text-gray-100 text-2xl focus:outline-none hover:text-white transition-colors">
          <i class="fas fa-bars"></i>
        </button>
      </div>
    </div>
  </div>

  <div id="mobile-menu" class="hidden md:hidden bg-gray-900/90 backdrop-blur-xl rounded-b-lg shadow-lg absolute w-full left-0 border-t border-blue-700/30">
    <a href="dashboard.php" class="block px-4 py-3 text-gray-100 hover:bg-blue-700/40 transition-colors flex items-center gap-2">
      <i class="fas fa-home"></i> Inicio
    </a>
    <div class="border-t border-gray-700/50 mt-2 pt-2">
      <div class="flex items-center px-4 py-3 space-x-3">
        <div class="w-9 h-9 rounded-full bg-violet-300 flex items-center justify-center font-bold text-violet-900 text-sm">
          <?php echo strtoupper(substr($user['nombre_completo'], 0, 2)); ?>
        </div>
        <span class="text-gray-100 font-medium"><?php echo htmlspecialchars($user['nombre_completo']); ?></span>
      </div>
      <a href="perfil.php" class="block px-4 py-3 text-gray-100 hover:bg-violet-700/40 transition-colors">Perfil</a>
      <a href="logout.php" class="block px-4 py-3 text-gray-100 hover:bg-violet-700/40 transition-colors">Cerrar sesión</a>
    </div>
  </div>
</nav>

<main class="flex flex-col items-center justify-center p-4 sm:p-6 lg:p-8 pt-20 flex-1">
  <!-- Alerta de configuración para administradores -->
  <?php if ($showSetupAlert): ?>
    <div class="setup-alert w-full max-w-6xl mb-8">
      <h3>⚠️ Configuración Requerida</h3>
      <p>El sistema detectó que faltan algunas tablas esenciales en la base de datos:</p>
      <ul>
        <?php foreach ($missingTables as $table): ?>
          <li><?php echo htmlspecialchars($table); ?></li>
        <?php endforeach; ?>
      </ul>
      <p>Por favor, ejecute el script de configuración para crear las tablas necesarias.</p>
      <button class="btn-setup mt-4" onclick="runSetup()">Ejecutar Configuración</button>
    </div>
  <?php endif; ?>

  <div class="bg-white/5 backdrop-blur-xl rounded-4xl p-6 sm:p-10 md:p-12 max-w-5xl w-full text-center shadow-3xl border border-blue-500/20 transform transition-all duration-500 ease-in-out hover:scale-[1.01] hover:shadow-blue-500/20">
    <h1 class="text-4xl sm:text-5xl md:text-6xl lg:text-7xl font-extrabold text-white mb-3 leading-tight drop-shadow-lg">
      ¡Bienvenido, <span class="text-gradient-alt"><?php echo htmlspecialchars($user['nombre_completo']); ?></span>!
    </h1>
    
    <?php if (isset($user['division_name'])): ?>
      <div class="inline-block bg-blue-600/30 backdrop-blur-sm px-4 py-2 rounded-full mb-4 border border-blue-400/30">
        <span class="text-blue-200 text-sm font-medium"><?php echo htmlspecialchars($user['division_name']); ?></span>
      </div>
    <?php endif; ?>
    
    <p class="text-blue-200 font-medium mb-2">Rol: <?php echo ucfirst($user['rol']); ?></p>
    <p class="text-base md:text-xl text-gray-300 mb-5 max-w-2xl mx-auto font-light">
      Tu centro de mando te espera. Desde aquí, podrás gestionar usuarios, monitorear estadísticas vitales y controlar el sistema con total eficiencia.
    </p>
  </div>

  <div class="w-full max-w-6xl mt-10 md:mt-20 px-4">
  <div class="stats-grid">
    
    <!-- Card 1: Total Cursantes -->
    <div class="modern-card card-1 mobile-hide-icon">
      <div class="glow-effect" style="top: -50px; right: -50px;"></div>
      <div class="particles" id="particles-1"></div>
      <div class="stat-icon">
        <i class="fas fa-users"></i>
      </div>
      <div class="stat-container">
        <div class="stat-number" id="counter-aspirantes">0</div>
      </div>
      <h2 class="stat-title">Total Cursantes</h2>
      <p class="stat-description">Registro completo de candidatos</p>
    </div>

    <!-- Card 2: Cursantes Activos -->
    <div class="modern-card card-2 mobile-hide-icon">
      <div class="glow-effect" style="top: -50px; right: -50px;"></div>
      <div class="particles" id="particles-2"></div>
      <div class="stat-icon">
        <i class="fas fa-user-check"></i>
      </div>
      <div class="stat-container">
        <div class="stat-number" id="counter-activos">0</div>
      </div>
      <h2 class="stat-title">Cursantes Activos</h2>
      <p class="stat-description">Candidatos en formación</p>
    </div>

    <!-- Card 3: Asistencias Hoy -->
    <div class="modern-card card-3 mobile-hide-icon">
      <div class="glow-effect" style="top: -50px; right: -50px;"></div>
      <div class="particles" id="particles-3"></div>
      <div class="stat-icon">
        <i class="fas fa-clipboard-list"></i>
      </div>
      <div class="stat-container">
        <div class="stat-number" id="counter-asistencias">0</div>
      </div>
      <h2 class="stat-title">Asistencias Hoy</h2>
      <p class="stat-description">Registros de asistencia</p>
    </div>

  </div>
</div>

  <div class="w-full max-w-6xl mt-16 md:mt-24 grid grid-cols-1 md:grid-cols-3 gap-6 md:gap-16">
    
    <div class="bg-white/5 backdrop-blur-xl rounded-4xl p-6 sm:p-10 shadow-2xl border border-blue-500/20 flex flex-col items-center text-center transition-all duration-300 ease-in-out hover:scale-105 hover:shadow-blue-500/30">
      <i class="fas fa-user-graduate text-5xl sm:text-6xl md:text-7xl text-sky-400 drop-shadow-lg mb-4 md:mb-6"></i>
      <h2 class="text-2xl md:text-3xl font-bold text-white mb-3">Cursantes</h2>
      <p class="text-sm md:text-base text-gray-300 mb-6 flex-1 leading-relaxed">Gestiona integralmente a los cursantes: desde su registro hasta el seguimiento de su progreso académico y sus datos personales.</p>
      <a href="modules/aspirantes/" class="btn-outline-alt text-lg">
        Acceder al Módulo
      </a>
    </div>

    <div class="bg-white/5 backdrop-blur-xl rounded-4xl p-6 sm:p-10 shadow-2xl border border-violet-500/20 flex flex-col items-center text-center transition-all duration-300 ease-in-out hover:scale-105 hover:shadow-violet-500/30">
      <i class="fas fa-clipboard-check text-5xl sm:text-6xl md:text-7xl text-violet-400 drop-shadow-lg mb-4 md:mb-6"></i>
      <h2 class="text-2xl md:text-3xl font-bold text-white mb-3">Control de Asistencia</h2>
      <p class="text-sm md:text-base text-gray-300 mb-6 flex-1 leading-relaxed">Registra la asistencia diaria por materia y fecha, con opciones de observaciones y generación de reportes automáticos.</p>
      <a href="modules/asistencia/" class="btn-outline-alt text-lg">
        Registrar Asistencia
      </a>
    </div>

    <div class="bg-white/5 backdrop-blur-xl rounded-4xl p-6 sm:p-10 shadow-2xl border border-green-500/20 flex flex-col items-center text-center transition-all duration-300 ease-in-out hover:scale-105 hover:shadow-green-500/30">
      <i class="fas fa-book-open text-5xl sm:text-6xl md:text-7xl text-green-400 drop-shadow-lg mb-4 md:mb-6"></i>
      <h2 class="text-2xl md:text-3xl font-bold text-white mb-3">Gestión de Materias</h2>
      <p class="text-sm md:text-base text-gray-300 mb-6 flex-1 leading-relaxed">Administra el plan de estudios, asignación de profesores, y la carga horaria de cada materia de forma eficiente.</p>
      <a href="modules/materias/" class="btn-outline-alt text-lg">
        Ver Materias
      </a>
    </div>

    <?php if ($user['rol'] === 'admin'): ?>
      <div class="bg-white/5 backdrop-blur-xl rounded-4xl p-6 sm:p-10 shadow-2xl border border-purple-500/20 flex flex-col items-center text-center transition-all duration-300 ease-in-out hover:scale-105 hover:shadow-purple-500/30">
        <i class="fas fa-users-cog text-5xl sm:text-6xl md:text-7xl text-purple-400 drop-shadow-lg mb-4 md:mb-6"></i>
        <h2 class="text-2xl md:text-3xl font-bold text-white mb-3">Administración de Usuarios</h2>
        <p class="text-sm md:text-base text-gray-300 mb-6 flex-1 leading-relaxed">Gestión completa de usuarios del sistema: creación, edición, asignación de roles y control de permisos.</p>
        <a href="modules/usuarios/" class="btn-outline-alt text-lg">
          Gestionar Usuarios
        </a>
      </div>
    <?php endif; ?>

  </div>
</main>
<!-- Modal de Confirmación Cerrar Sesión -->
<div id="logoutModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm hidden z-50 flex items-center justify-center">
  <div class="bg-gray-800 rounded-2xl shadow-xl p-6 w-full max-w-sm text-center border border-gray-700">
    <div class="text-4xl text-red-400 mb-3">
      <i class="fas fa-sign-out-alt"></i>
    </div>
    <h2 class="text-xl font-bold text-white mb-2">¿Cerrar sesión?</h2>
    <p class="text-gray-300 mb-6">Se cerrará tu sesión actual y deberás iniciar sesión de nuevo.</p>
    <div class="flex justify-center gap-4">
      <button onclick="closeLogoutModal()" class="px-4 py-2 rounded-lg bg-gray-600 hover:bg-gray-500 text-white font-medium">
        Cancelar
      </button>
      <a href="logout.php" class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-500 text-white font-medium">
        Sí, salir
      </a>
    </div>
  </div>
</div>


<footer class="mt-auto py-8 bg-gray-909/40 backdrop-blur-lg text-center text-gray-400 border-t border-blue-700/30">
  <div class="max-w-7xl mx-auto px-4">
    <p class="text-md">&copy; 2025 - <?php echo APP_NAME; ?> - Gestión de usuarios</p>
  </div>
</footer>

<script>
  // Menu móvil
  const btn = document.getElementById("menu-btn");
  const menu = document.getElementById("mobile-menu");

  btn.addEventListener("click", () => {
    menu.classList.toggle("hidden");
  });

  // Valores finales de los contadores desde PHP
  const finalValues = {
    aspirantes: <?php echo $stats['aspirantes']; ?>,
    activos: <?php echo $stats['activos']; ?>,
    asistencias: <?php echo $stats['asistencias_hoy']; ?>
  };

  // Función mejorada para animar contadores
  function animateCounter(elementId, finalValue, duration = 2000) {
    const element = document.getElementById(elementId);
    const startTime = performance.now();
    const startValue = 0;
    
    function updateCounter(currentTime) {
      const elapsedTime = currentTime - startTime;
      const progress = Math.min(elapsedTime / duration, 1);
      
      // Función de easing para una animación más suave
      const easeOutQuart = 1 - Math.pow(1 - progress, 4);
      const currentValue = Math.floor(startValue + (finalValue - startValue) * easeOutQuart);
      
      element.textContent = currentValue.toLocaleString();
      
      // Añadir clase de animación cuando el contador está cambiando
      if (progress < 1) {
        element.classList.add('counting');
        requestAnimationFrame(updateCounter);
      } else {
        element.classList.remove('counting');
      }
    }
    
    requestAnimationFrame(updateCounter);
  }

  // Crear partículas para las cards
  function createParticles(containerId, count) {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    for (let i = 0; i < count; i++) {
      const particle = document.createElement('div');
      particle.classList.add('particle');
      
      // Tamaño aleatorio entre 3 y 8px
      const size = Math.random() * 5 + 3;
      particle.style.width = `${size}px`;
      particle.style.height = `${size}px`;
      
      // Posición aleatoria
      particle.style.left = `${Math.random() * 100}%`;
      particle.style.top = `${Math.random() * 100}%`;
      
      // Retraso de animación aleatorio
      particle.style.animationDelay = `${Math.random() * 5}s`;
      particle.style.animationDuration = `${15 + Math.random() * 10}s`;
      
      container.appendChild(particle);
    }
  }

  // Iniciar animaciones cuando el DOM esté cargado
  document.addEventListener('DOMContentLoaded', function() {
    // Crear partículas para cada card
    createParticles('particles-1', 15);
    createParticles('particles-2', 15);
    createParticles('particles-3', 15);
    
    // Iniciar animación de contadores con un pequeño retraso para mejor UX
    setTimeout(() => {
      animateCounter('counter-aspirantes', finalValues.aspirantes);
      animateCounter('counter-activos', finalValues.activos);
      animateCounter('counter-asistencias', finalValues.asistencias);
    }, 500);
  });

  // Función para ejecutar configuración
  function runSetup() {
    if (confirm('¿Está seguro de que desea ejecutar la configuración del sistema? Esto creará las tablas necesarias en la base de datos.')) {
      fetch('setup.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          action: 'setup_tables'
        })
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          alert('Configuración completada con éxito. La página se recargará.');
          location.reload();
        } else {
          alert('Error en la configuración: ' + data.message);
        }
      })
      .catch(error => {
        alert('Error de conexión: ' + error.message);
      });
    }
  }

  function openLogoutModal() {
  document.getElementById('logoutModal').classList.remove('hidden');
}

function closeLogoutModal() {
  document.getElementById('logoutModal').classList.add('hidden');
}

</script>
</body>
</html>