<?php session_start(); if(!empty($_SESSION['uid'])){header('Location: php/Inicio.php');exit;} ?>
<!doctype html>
<html lang="es">
<head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>NEXAGRO | Gestión Agropecuaria</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="Css/estilos.css"></head><body class="login-body">

<div class="login-wrap">
    <section class="login-cover">
        <div class="sena-logo">
            <img src="Img/senalogo.png" alt="Logo oficial del SENA">
        </div>
        <div class="sena-tag">NEXAGRO · GESTIÓN AGROPECUARIA</div>
        <div class="plant-icon">✳</div>

        <h1>Tecnología que impulsa<br>la gestión del campo.</h1>
        <p>Inventario, solicitudes y control de materiales en un solo lugar.</p>
        <div class="cover-foot">NEXAGRO · CAUCA · VERSIÓN 3.0</div>
    </section>

    <section class="login-side">
            <div class="brand-row">
                <div class="brand-icon">
                    N
                </div>
                    <div>
                        <b>NEXAGRO</b>
                        <small>Gestión inteligente de recursos</small>
                    </div>
            <div>
        <div class="login-content">
            <span class="eyebrow">PLATAFORMA NEXAGRO</span>
            <h2>Bienvenido</h2>
            <p class="muted">Ingresa tus credenciales para continuar.</p>
            <form id="loginForm">
                <label class="form-label">Correo electrónico</label>
                <input class="form-control" type="email" name="correo" placeholder="usuario@correo.com" required>
                <label class="form-label mt-3">Contraseña</label>
                <input class="form-control" type="password" name="clave" placeholder="Tu contraseña" required>
                <button class="btn btn-main w-100 mt-4">Ingresar al sistema <span>→</span></button>
                <div id="loginMsg" class="mt-3"></div>
            </form>
                <div class="text-center mt-4">
    <span class="muted">¿No tienes una cuenta?</span>
    <button type="button" class="btn btn-link p-0"
        data-bs-toggle="modal" data-bs-target="#registroModal">
        Regístrate aquí
    </button>
</div>

<!-- MODAL DE REGISTRO -->
<div class="modal fade" id="registroModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Registro de usuario NEXAGRO</h5>
                <button type="button" class="btn-close"
                    data-bs-dismiss="modal"></button>
            </div>

            <form id="registroForm">
                <div class="modal-body">

                    <label class="form-label">Nombre</label>
                    <input type="text" name="nombre"
                        class="form-control mb-3" required>

                    <label class="form-label">Apellido</label>
                    <input type="text" name="apellido"
                        class="form-control mb-3" required>

                    <label class="form-label">Correo electrónico</label>
                    <input type="email" name="correo"
                        class="form-control mb-3" required>

                    <label class="form-label">Programa de formación</label>
                    <input type="text" name="programa"
                        class="form-control mb-3"
                        placeholder="Ej. Agrotecnia" required>

                    <label class="form-label">Bodega</label>
                    <select name="bodega" id="registroBodega"
                        class="form-select mb-3" required>
                        <option value="">Selecciona una bodega</option>
                    </select>

                    <label class="form-label">Contraseña</label>
                    <input type="password" name="clave"
                        class="form-control mb-3" minlength="8" required>

                    <label class="form-label">Confirmar contraseña</label>
                    <input type="password" name="confirmar"
                        class="form-control" minlength="8" required>

                    <div id="registroMsg" class="mt-3"></div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light"
                        data-bs-dismiss="modal">Cancelar</button>

                    <button type="submit" class="btn btn-main">
                        Registrarme
                    </button>
                </div>
            </form>

        </div>
    </div>
</div>
            <div class="login-note">
                <span class="status-dot"></span> 
                Acceso para usuarios autorizados
            </div>
        </div>
    </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="Js/login.js"></script>

</body>
</html>