
<?php
session_start();

// Cerrar la sesión del usuario
session_unset();
session_destroy();

// Regresar al menú principal
header("Location: menu.php");
exit();
?>
