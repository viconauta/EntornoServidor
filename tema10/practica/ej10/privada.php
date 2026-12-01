<?pho
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
}
$_SESSION['visitas'] = ($_SESSION['visitas'] ?? 0) + 1;

