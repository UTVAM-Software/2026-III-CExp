<?php
$pagina_activa         = $pagina_activa ?? '';
$nombre_usuario_sesion = $_SESSION['nombre_completo'] ?? $_SESSION['username'] ?? 'Usuario';
$rol_usuario_sesion    = $_SESSION['nombre_grupo'] ?? 'Sin rol';
?>

<aside class="col-3 col-lg-2 p-3 bg-white d-flex flex-column border-end shadow-sm" id="sidebar">

    <!-- Cabecera del Sidebar -->
    <header class="mb-4">
        <div class="profile-card d-flex align-items-center gap-2 p-2 border rounded-3 bg-light">
            <div class="doctor-avatar bg-primary-subtle rounded-5 d-flex align-items-center justify-content-center">
                <i class="bi bi-person text-primary fs-5"></i>
            </div>

            <div class="doctor-info text-start text-truncate">
                <h6 class="mb-0 fw-bold text-truncate" style="font-size: 0.9rem;"><?= htmlspecialchars($nombre_usuario_sesion) ?></h6>
                <small class="text-muted d-block text-truncate" style="font-size: 0.75rem;"><?= htmlspecialchars($rol_usuario_sesion) ?></small>
            </div>
        </div>
    </header>

    <!-- Menu de Navegacion-->
    <h6 class="text-muted fw-bold mb-3">MENÚ PRINCIPAL</h6>

    <nav class="nav flex-column mb-auto gap-2">
        <a href="reportes.php" class="nav-link sidebar-item d-flex align-items-center p-3 <?= ($pagina_activa === 'reportes') ? 'active' : '' ?>">
            <i class="bi bi-bar-chart-line me-2"></i>
            <span class="fw-bold">Reportes</span>
        </a>

        <?php if (tienePermiso('add_consultation')): ?>
            <a href="consultas.php" class="nav-link sidebar-item d-flex align-items-center p-3 <?= ($pagina_activa === 'consultas') ? 'active' : '' ?>">
                <i class="bi bi-heart-pulse me-2"></i>
                <span class="fw-bold">Consultas</span>
            </a>
        <?php endif; ?>

        <a href="citas.php" class="nav-link sidebar-item d-flex align-items-center p-3 <?= ($pagina_activa === 'citas') ? 'active' : '' ?>">
            <i class="bi bi-calendar-check me-2"></i>
            <span class="fw-bold">Citas</span>
        </a>

        <a href="pacientes.php" class="nav-link sidebar-item d-flex align-items-center p-3 <?= ($pagina_activa === 'pacientes') ? 'active' : '' ?>">
            <i class="bi bi-person-fill me-2"></i>
            <span class="fw-bold">Pacientes</span>
        </a>

        <?php if (tienePermiso('ver_agenda')): ?>
            <a href="agenda.php" class="nav-link sidebar-item d-flex align-items-center p-3 <?= ($pagina_activa === 'agenda') ? 'active' : '' ?>">
                <i class="bi bi-journal-text me-2"></i>
                <span class="fw-bold">Agenda</span>
            </a>
        <?php endif; ?>

        <?php if (tienePermiso('add_roles')): ?>
            <a href="configuracion.php" class="nav-link sidebar-item d-flex align-items-center p-3 <?= ($pagina_activa === 'configuracion') ? 'active' : '' ?>">
                <i class="bi bi-gear me-2"></i>
                <span class="fw-bold">Configuración</span>
            </a>
        <?php endif; ?>
    </nav>

    <!-- Boton Cerrar sesion -->
    <footer class="mt-auto pt-3">
        <form action="../controllers/logoutController.php" method="POST" class="m-0">
            <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
            <button type="submit" class="btn btn-danger w-100">
                <i class="bi bi-box-arrow-right m-1"></i>Cerrar sesión
            </button>
        </form>
    </footer>
</aside>
