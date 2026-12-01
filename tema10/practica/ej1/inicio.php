<?php
session_start();

$_SESSION['usuario'] = 'Lucia';

echo 'Nombre: ' . $_SESSION['usuario'];
?>