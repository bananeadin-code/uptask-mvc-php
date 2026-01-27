<?php include_once __DIR__ . '/header-dashboard.php'; ?>

<div class="contenedor-sm">
    <?php include_once __DIR__ . '/../templates/alertas.php'; ?>

    <a href="/perfil" class="enlace">Volver a Perfil</a>

    <form class="formulario" method="POST" action="/cambiar-password">

        <div class="campo">
            <label for="">Actual</label>
            <input 
                type="password"
                name="password_actual"
                placeholder="Tu Contraseña Actual"
                >
        </div>

        <div class="campo">
            <label for="email">Nueva</label>
            <input 
                type="password"
                name="password_nuevo"
                placeholder="Tu Contraseña Nueva"
                >
        </div>

        <input type="submit" value="Guardar Contraseña">

    </form>
</div>

<?php include_once __DIR__ . '/footer-dashboard.php'; ?>