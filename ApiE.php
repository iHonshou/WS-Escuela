<?php
require_once "ADEstudiante.php";

$response = ['error' => false, 'msg' => ''];

if (isset($_GET['api'])) {

    $db = new ADEstudiante();

    switch ($_GET['api']) {

        case 'validar':
            $response['msg'] = $db->buscarEs($_POST['correo'], $_POST['pass']);
            break;

        case 'guardar':
            $result = $db->guardar(
                $_POST['matricula'], $_POST['nombre'],
                $_POST['app'], $_POST['apm'],
                $_POST['correo'], $_POST['pass'],
                $_POST['estado'], $_POST['genero']
            );
            $response['msg'] = $result;
            break;

        case 'consultarPorCorreo':
            $result = $db->consultarPorCorreo($_POST['correo']);
            $response['msg'] = $result;
            break;

        case 'actualizar':
            $pass = isset($_POST['pass']) ? $_POST['pass'] : '';
            $result = $db->actualizar(
                $_POST['id_estudiante'], $_POST['matricula'], $_POST['nombre'],
                $_POST['app'], $_POST['apm'],
                $_POST['correo'], $pass,
                $_POST['estado'], $_POST['genero']
            );
            $response['msg'] = $result;
            break;

        case 'grupos':
            $response['msg'] = $db->consultarGrupos($_POST['id_estudiante']);
            break;

        case 'horarios':
            $response['msg'] = $db->consultarHorarios($_POST['id_estudiante']);
            break;

        case 'materiasDisponibles':
            $response['msg'] = $db->consultarMateriasDisponibles($_POST['id_estudiante']);
            break;

        case 'asistencias':
            $response['msg'] = $db->consultarAsistencias($_POST['id_estudiante']);
            break;

        case 'asistenciasPorMateria':
            $response['msg'] = $db->consultarAsistenciasPorMateria($_POST['id_estudiante']);
            break;

        case 'darDeBaja':
            $result = $db->eliminarInscripcion($_POST['id_estudiante'], $_POST['id_grupo']);
            $response['msg'] = $result;
            break;

        default:
            $response['error'] = true;
            $response['msg'] = 'API no reconocida';
            break;
    }

} else {
    $response['error'] = true;
    $response['msg'] = 'No se llamó a API';
}

echo json_encode($response);
?>
