<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = AutenticacionControl::iniciarSesion((string) ($_POST['usuario'] ?? ''), (string) ($_POST['clave'] ?? ''));
    session_regenerate_id(true);
    $_SESSION = ['id_usuario' => (int) $u['id_usuario'], 'actividad' => time()];
    ir('inicio');
}
encabezado('Bienvenido de nuevo'); ?>
<form method="post" action="<?= url('login') ?>">
  <?= csrf() ?>
  <label>Usuario <input name="usuario" required autofocus autocomplete="username" value="<?= anterior('usuario') ?>"></label>
  <label>Contraseña <input type="password" name="clave" required autocomplete="current-password"></label>
  <button>Iniciar sesión</button>
</form>
<?php pie();
