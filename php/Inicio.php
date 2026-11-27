<?php

session_start();

// --------------------------------------------------
// VERIFICAR SESIÓN
// --------------------------------------------------
if (empty($_SESSION['uid'])) {
    header('Location: ../index.php');
    exit;
}


// --------------------------------------------------
// FUNCIÓN PARA ESCAPAR TEXTO HTML
// --------------------------------------------------
function esc($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}


// --------------------------------------------------
// DATOS DEL USUARIO
// --------------------------------------------------
$name = esc($_SESSION['nombre'] ?? 'Usuario');
$role = esc($_SESSION['rol_nombre'] ?? 'Usuario');
$idRole = (int) ($_SESSION['rol'] ?? 0);


// --------------------------------------------------
// NOMBRES DE LOS ROLES
// --------------------------------------------------
$roleLabels = [
    1 => 'Administrador',
    2 => 'Instructor',
    3 => 'Coordinador',
    4 => 'Encargado de bodega'
];

$roleName = $roleLabels[$idRole] ?? 'Usuario';

?>

<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>NEXAGRO | Panel</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../Css/estilos.css">
</head>

<body>

    <div class="app-shell">

        <!-- --------------------------------
             MENÚ LATERAL
        --------------------------------- -->
        <aside class="sidebar" id="sidebar">

            <!-- LOGO -->
            <div class="brand-row">
                <div class="brand-icon">N</div>

                <div>
                    <b>NEXAGRO</b>
                    <small>Centro Agropecuario</small>
                </div>
            </div>

            <div class="sidebar-caption">
                MENÚ PRINCIPAL
            </div>

            <!-- INICIO -->
            <button class="side-link active" data-view="inicio">
                ⌂
                <span>Inicio</span>
            </button>

            <!-- INVENTARIO: ADMINISTRADOR Y ENCARGADO -->
            <?php if (in_array($idRole, [1, 4])): ?>
                <button class="side-link" data-view="inventario">
                    ▦
                    <span>Inventario</span>
                </button>
            <?php endif; ?>

            <!-- USUARIOS: SOLO ADMINISTRADOR -->
            <?php if ($idRole === 1): ?>
                <button class="side-link" data-view="usuarios">
                    ♙
                    <span>Usuarios</span>
                </button>
            <?php endif; ?>

            <!-- NUEVA SOLICITUD: SOLO INSTRUCTOR -->
            <?php if ($idRole === 2): ?>
                <button class="side-link" data-view="nueva">
                    ＋
                    <span>Nueva solicitud</span>
                </button>
            <?php endif; ?>

            <!-- SOLICITUDES -->
            <button class="side-link" data-view="solicitudes">
                ☷
                <span>
                    <?= $idRole === 2 ? 'Mis solicitudes' : 'Solicitudes' ?>
                </span>
            </button>

            <!-- MOVIMIENTOS: ADMINISTRADOR Y ENCARGADO -->
            <?php if (in_array($idRole, [1, 4])): ?>
                <button class="side-link" data-view="movimientos">
                    ↔
                    <span>Movimientos</span>
                </button>
            <?php endif; ?>

            <!-- ======================================
                 USUARIO Y CERRAR SESIÓN
            ======================================= -->
            <div class="sidebar-bottom">
                <div class="user-mini">
                    <div class="user-avatar">
                        <?= mb_strtoupper(mb_substr($name, 0, 1)) ?>
                    </div>

                    <div>
                        <strong><?= $name ?></strong>
                        <small><?= $roleName ?></small>
                    </div>
                </div>

                <button id="logoutBtn" class="logout-link">
                    ↪ Cerrar sesión
                </button>
            </div>
        </aside>


        <!-- --------------------------------
             CONTENIDO PRINCIPAL DEL INICIO
        --------------------------------= -->
        <main class="main-area">

            <!-- BARRA SUPERIOR -->
            <header class="topbar">

                <button class="menu-toggle" id="toggleSide">
                    ☰
                </button>

                <div class="topbar-title">
                    <h1 id="pageTitle">Inicio</h1>
                    <p>NEXAGRO · Centro Agropecuario</p>
                </div>

                <!-- NOTIFICACIONES -->
                <div class="notification-wrap">

                    <button type="button" class="notification-toggle" id="notificationToggle" aria-label="Notificaciones">
                        🔔

                        <span id="notificationBadge" class="notification-badge" style="display: none">
                            0
                        </span>
                    </button>

                    <div
                        class="notification-panel"
                        id="notificationPanel">

                        <div class="notification-heading">
                            <b>Notificaciones</b>
                            <small>Actualizadas automáticamente</small>
                        </div>

                        <div id="notificationList" class="notification-list">
                            <div class="loading">
                                Cargando…
                            </div>
                        </div>
                    </div>
                </div>

                <div class="topbar-profile">

                    <div class="profile-avatar">
                        <?= mb_strtoupper(mb_substr($name, 0, 1)) ?>
                    </div>

                    <div>
                        <b><?= $name ?></b>
                        <small><?= $roleName ?></small>
                    </div>

                </div>

            </header>


            <!-- CONTENIDO QUE CARGA JAVASCRIPT -->
            <div class="page-content" id="content">
                <div class="loading">
                    Cargando tu panel…
                </div>
            </div>

        </main>

    </div>


    <!-- --------------------------------
        MENSAJES EMERGENTES
    --------------------------------= -->
    <div id="toast" class="toast-message"></div>


    <!-- --------------------------------
         MODAL: PARA REGISTRAR A UNUSUARIO
    --------------------------------= -->
    <div class="modal fade" id="userModal" tabindex="-1">

        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">
                        Registrar usuario
                    </h5>

                    <button
                        class="btn-close"
                        data-bs-dismiss="modal"
                    ></button>
                </div>

                <form id="userForm">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">
                                    Nombre *
                                </label>

                                <input name="nombre" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">
                                    Apellido *
                                </label>

                                <input name="apellido" class="form-control" required>
                            </div>

                            <div class="col-12">
                                <label class="form-label">
                                    Correo *
                                </label>

                                <input name="correo" type="email" class="form-control" required>
                            </div>

                            <div class="col-12">
                                <label class="form-label">
                                    Contraseña *
                                </label>

                                <input name="clave" type="password" minlength="8" class="form-control" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">
                                    Bodega *
                                </label>

                                <select
                                    name="bodega"
                                    id="userWarehouse"
                                    class="form-select"
                                    required
                                ></select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">
                                    Rol *
                                </label>

                                <select
                                    name="rol" class="form-select" required >
                                    <option value="">
                                        Seleccionar rol
                                    </option>

                                    <option value="2">
                                        Instructor
                                    </option>

                                    <option value="3">
                                        Coordinador
                                    </option>

                                    <option value="4">
                                        Encargado de bodega
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">

                        <button
                            type="button" class="btn btn-light" data-bs-dismiss="modal">
                            Cancelar
                        </button>

                        <button class="btn btn-main">
                            Guardar usuario
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- --------------------------------
         MODAL: PARA REGISTRAR ARTÍCULO
    --------------------------------= -->
    <div class="modal fade" id="itemModal" tabindex="-1">

        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">
                        Registrar artículo en inventario
                    </h5>
                    <button
                        class="btn-close"
                        data-bs-dismiss="modal"
                    ></button>
                </div>

                <form id="itemForm">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">
                                    Código (opcional)
                                </label>

                                <input name="codigo" class="form-control">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">
                                    Nombre *
                                </label>

                                <input name="nombre" class="form-control" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">
                                    Tipo
                                </label>

                                <select name="tipo" class="form-select">
                                    <option>Insumo</option>
                                    <option>Herramienta</option>
                                    <option>Concentrado</option>
                                    <option>Material</option>
                                    <option>Otro</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">
                                    Categoría
                                </label>

                                <input name="categoria" class="form-control">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">
                                    Unidad
                                </label>

                                <input name="unidad" class="form-control" value="unidad">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">
                                    Stock inicial
                                </label>

                                <input
                                    name="stock" class="form-control" type="number" min="0" step="0.001" value="0">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">
                                    Stock mínimo
                                </label>

                                <input
                                    name="minimo" class="form-control" type="number" min="0" step="0.001" value="0">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">
                                    Bodega
                                </label>

                                <select
                                    name="bodega"
                                    class="form-select"
                                    id="itemWarehouse"
                                    required
                                ></select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">
                                    Fecha de vencimiento (opcional)
                                </label>

                                <input name="vencimiento" type="date" class="form-control">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">
                                    Ubicación
                                </label>

                                <input
                                    name="ubicacion" class="form-control" placeholder="Ej. Estante A-03">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">

                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                            Cancelar
                        </button>

                        <button class="btn btn-main">
                            Guardar artículo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- --------------------------------
         VARIABLES GLOBALES DE JAVASCRIPT
    --------------------------------= -->
    <script>
        window.BODEGA_ROLE = <?= $idRole ?>;

        window.BODEGA_USER = <?= json_encode($name, JSON_UNESCAPED_UNICODE) ?>;
    </script>


    <!-- --------------------------------
         LIBRERÍAS Y ARCHIVOS JAVASCRIPT
    --------------------------------= -->

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- JavaScript del proyecto -->
    <script src="../Js/app.js"></script>

</body>
</html>