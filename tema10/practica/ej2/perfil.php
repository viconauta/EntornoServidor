<?php
session_start();

$nombre = $_SESION['usuario'] ?? 'Invitado';