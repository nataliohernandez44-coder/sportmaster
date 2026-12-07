<?php
/** actualizar_empleado.php - POST JSON. Actualiza un Administrador/Empleado (solo Administrador). */
$accion = 'actualizar';
$roles_tabla = ['Administrador', 'Empleado'];
require __DIR__ . "/_api_personas.php";