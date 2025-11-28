<?php
require_once "ADAlumno.php";

$response = ['error' => false, 'msg' => ''];

if (isset($_GET['api'])) {

    $db = new ADAlumno();

    switch ($_GET['api']) {

        case 'validar':
            $response['msg'] = $db->buscarEs($_POST['correo'], $_POST['pass']);
            break;

        case 'guardar':
            $result = $db->guardar(
                $_POST['matricula'],
                $_POST['nombre'],
                $_POST['app'],
                $_POST['apm'],
                $_POST['correo'],
                $_POST['pass'],
                $_POST['estado'],
                $_POST['genero'],
                $_POST['foto']
            );
            $response['msg'] = $result;
            break;


        case 'consultarPorCorreo':
            $result = $db->consultarPorCorreo($_POST['correo']);
            $response['msg'] = $result;
            break;

        case 'actualizar':
            $pass = isset($_POST['pass']) ? $_POST['pass'] : '';
            // Verificar si se envió una foto nueva, si no, pasar null o string vacío
            $foto = isset($_POST['foto']) ? $_POST['foto'] : null;

            $result = $db->actualizar(
                $_POST['id_estudiante'],
                $_POST['matricula'],
                $_POST['nombre'],
                $_POST['app'],
                $_POST['apm'],
                $_POST['correo'],
                $pass,
                $_POST['estado'],
                $_POST['genero'],
                $foto
            );
            $response['msg'] = $result;
            break;

        case 'cambiarPasswordPorCorreo':
            $result = $db->actualizarPasswordPorCorreo($_POST['correo'], $_POST['nuevoPass']);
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

        case 'generarInscripcion':
            $result = $db->generarInscripcion(
                $_POST['id_grupo'],
                $_POST['id_estudiante'],
                $_POST['modalidad']
            );
            $response['msg'] = $result ? "Inscripción generada" : "Error al generar inscripción";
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
