<?php
/**
 * Autor: Mario Pérez Bautista
 * Fecha: 28/09/25
 * Descripción: Gestiona las peticiones a la API para DOCENTE
 */

header('Content-Type: application/json; charset=utf-8');
require_once 'ADDocente.php';
require_once 'Conexion.php';

$response = [];

if (isset($_GET['api'])) {
    try {
        $db = new ADDocente();

        switch ($_GET['api']) {
            case 'validar':
                $correo = $_POST['correo'] ?? '';
                $pass = $_POST['pass'] ?? '';
                $response['msg'] = $db->buscarDoc($correo, $pass);
                break;

            case 'guardar':
                $response['msg'] = $db->guardar(
                    $_POST['numero'] ?? '',
                    $_POST['nombre'] ?? '',
                    $_POST['app'] ?? '',
                    $_POST['apm'] ?? '',
                    $_POST['correo'] ?? '',
                    $_POST['pass'] ?? '',
                    $_POST['estado'] ?? 1,
                    $_POST['genero'] ?? 0,
                    $_POST['grado'] ?? 0
                );
                break;

            case 'consultarPorCorreo':
                $correo = $_POST['correo'] ?? '';
                $response['msg'] = $db->consultarPorCorreo($correo);
                break;

            case 'actualizar':
                $response['msg'] = $db->actualizar(
                    $_POST['id_docente'] ?? '',
                    $_POST['numero'] ?? '',
                    $_POST['nombre'] ?? '',
                    $_POST['app'] ?? '',
                    $_POST['apm'] ?? '',
                    $_POST['correo'] ?? '',
                    $_POST['pass'] ?? '',
                    $_POST['estado'] ?? 1,
                    $_POST['genero'] ?? 0,
                    $_POST['grado'] ?? 0
                );
                break;

            default:
                $response['error'] = true;
                $response['msg'] = 'API no reconocida';
        }
    } catch (Throwable $e) {
        $response['error'] = true;
        $response['msg'] = 'Excepción: ' . $e->getMessage();
    }
} else {
    $response['error'] = true;
    $response['msg'] = 'No se llamó a la API correctamente';
}

echo json_encode($response);
?>