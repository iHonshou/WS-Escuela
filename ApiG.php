<?php
 /**
     * Autor: Mario Pérez Bautista
     * Fecha: 22/10/25
     * Descripción: Gestiona las peticiones a la API para GRUPO
	 * 
     */

require_once 'ADGrupo.php';
require_once 'Conexion.php';


//una matriz para mostrar las respuestas de nuestro api
$response = array();

//si se trata de una llamada api
//que significa que un parametro get llamado se establece un la URL
//y con estos parametros estamos concluyendo que es una llamada api

if(isset($_GET['api'])){

	//Aqui iran todos los llamados de nuestra api
	switch ($_GET['api']) {	
		
		case 'listar':
			$db = new ADGrupo();
			$response['msg'] = $db->listar($_POST['id_docente']);
		break;
	}

}else{
	//si no es un api el que se esta invocando
	//empujar los valores apropiados en la estructura json
	$response['error'] = true;
	$response['aviso'] = 'No se llamo a Api';
}

echo json_encode($response);

?>