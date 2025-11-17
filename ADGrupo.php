<?php

/**
 * Autor: Mario Pérez Bautista
 * Fecha: 22/10/25
 * Descripción: Gestiona las transacciones de la tabla Grupo y Horario
 */
require_once "Conexion.php";
class ADGrupo {

public static function listar($idDocente) {

    $stmt = Conexion::conectar()->prepare("
        SELECT 
            g.id_grupo,
            g.clave,
            g.periodo,
            g.carrera,
            g.Asignatura,
            g.estado,
            (SELECT COUNT(DISTINCT i.id_inscripcion)
            FROM inscripcion i
            WHERE i.id_grupo = g.id_grupo) AS inscripciones,
            (SELECT GROUP_CONCAT(
                        CONCAT(
                            CASE h.dia
                                WHEN 1 THEN 'LU'
                                WHEN 2 THEN 'MA'
                                WHEN 3 THEN 'MI'
                                WHEN 4 THEN 'JU'
                                WHEN 5 THEN 'VI'
                                WHEN 6 THEN 'SA'
                            END,
                            ' ', h.inicio, ':00-', h.fin, ':00 ', h.aula
                        ) SEPARATOR ' '
                    )
            FROM horario h
            WHERE h.id_grupo = g.id_grupo) AS horarios
        FROM grupo g
        WHERE g.id_docente = :id_docente
        ORDER BY g.periodo DESC, g.clave;

    ");

    
    $stmt->bindParam(":id_docente", $idDocente, PDO::PARAM_INT);
    $stmt->execute();

    
    $stmt->bindColumn("id_grupo", $idGrupo);
    $stmt->bindColumn("clave", $clave);
    $stmt->bindColumn("periodo", $periodo);
    $stmt->bindColumn("carrera", $carrera);
    $stmt->bindColumn("Asignatura", $asignatura);
    $stmt->bindColumn("estado", $estado);
    $stmt->bindColumn("inscripciones", $inscripciones);
    $stmt->bindColumn("horarios", $horarios);

    $lista = array();

    
    while ($fila = $stmt->fetch(PDO::FETCH_BOUND)) {
        $modelo = array();
        $modelo["id_grupo"] = $idGrupo;
        $modelo["clave"] = $clave;
        $modelo["periodo"] = $periodo;
        $modelo["carrera"] = $carrera;
        $modelo["Asignatura"] = $asignatura;
        $modelo["estado"] = $estado;
        $modelo["inscripciones"] = $inscripciones;
        $modelo["horarios"] = $horarios;

        array_push($lista, $modelo);
    }

    return $lista;
}


}
