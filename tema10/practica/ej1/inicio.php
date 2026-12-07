<?php
session_start();

$_SESSION['usuario'] = 'Lucia';

echo $_SESSION['usuario'];
?>