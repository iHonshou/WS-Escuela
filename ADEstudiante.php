<?php

require_once "Conexion.php";
class ADEstudiante
{

    public static function buscarEs($correo, $pass)
    {
        $stmt = Conexion::conectar()->prepare("SELECT pass 
                                              FROM ESTUDIANTE 
                                              WHERE correo = :correo");
        $stmt->bindParam(":correo", $correo, PDO::PARAM_STR);
        $stmt->execute();

        if ($stmt->rowCount() == 0) {
            return 0; // no existe correo
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $passFromDb = $row['pass'];

        return ($pass === $passFromDb) ? 2 : 1;
    }

    public static function guardar($matricula, $nombre, $app, $apm, $correo, $pass, $estado, $genero)
    {
        $stmt = Conexion::conectar()->prepare("SELECT COUNT(*) 
                                              FROM ESTUDIANTE 
                                              WHERE correo = :correo");
        $stmt->bindParam(":correo", $correo, PDO::PARAM_STR);
        $stmt->execute();
        $existe = $stmt->fetchColumn();

        if ($existe > 0) {
            return false;
        } else {
            $result = Conexion::conectar()->prepare("INSERT INTO ESTUDIANTE (
                                                    matricula, nombre, app, apm, 
                                                    correo, pass, estado, genero
                                                    ) VALUES (
                                                    :matricula, :nombre, :app, :apm, 
                                                    :correo, :pass, :estado, :genero
                                                    )");
            $result->bindParam(":matricula", $matricula, PDO::PARAM_STR);
            $result->bindParam(":nombre", $nombre, PDO::PARAM_STR);
            $result->bindParam(":app", $app, PDO::PARAM_STR);
            $result->bindParam(":apm", $apm, PDO::PARAM_STR);
            $result->bindParam(":correo", $correo, PDO::PARAM_STR);
            $result->bindParam(":pass", $pass, PDO::PARAM_STR);
            $result->bindParam(":estado", $estado, PDO::PARAM_INT);
            $result->bindParam(":genero", $genero, PDO::PARAM_INT);
            return $result->execute();
        }
    }

    public static function existe($correo)
    {
        $stmt = Conexion::conectar()->prepare("SELECT COUNT(*) 
                                              FROM ESTUDIANTE 
                                              WHERE correo = :correo");
        $stmt->bindParam(":correo", $correo, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    public static function consultarPorCorreo($correo)
    {
        try {
            $cnx = Conexion::conectar();
            $stmt = $cnx->prepare("SELECT 
                                    id_estudiante,
                                    matricula,
                                    nombre,
                                    app,
                                    apm,
                                    correo,
                                    estado,
                                    genero
                               FROM ESTUDIANTE
                               WHERE correo = :correo");
            $stmt->bindParam(":correo", $correo, PDO::PARAM_STR);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                return $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                return array('error' => 'No se encontró el estudiante con ese correo');
            }
        } catch (PDOException $e) {
            error_log("Error en consultarPorCorreo: " . $e->getMessage());
            return array('error' => 'Error en la consulta: ' . $e->getMessage());
        }
    }

    public static function actualizar($id_estudiante, $matricula, $nombre, $app, $apm, $correo, $pass, $estado, $genero)
    {
        try {
            $cnx = Conexion::conectar();

            if (!empty($pass)) {
                $stmt = $cnx->prepare("UPDATE ESTUDIANTE
                                   SET matricula = :matricula,
                                       nombre = :nombre,
                                       app = :app,
                                       apm = :apm,
                                       correo = :correo,
                                       pass = :pass,
                                       estado = :estado,
                                       genero = :genero
                                   WHERE id_estudiante = :id_estudiante");
                $stmt->bindParam(":pass", $pass, PDO::PARAM_STR);
            } else {
                $stmt = $cnx->prepare("UPDATE ESTUDIANTE
                                   SET matricula = :matricula,
                                       nombre = :nombre,
                                       app = :app,
                                       apm = :apm,
                                       correo = :correo,
                                       estado = :estado,
                                       genero = :genero
                                   WHERE id_estudiante = :id_estudiante");
            }

            $stmt->bindParam(":id_estudiante", $id_estudiante, PDO::PARAM_INT);
            $stmt->bindParam(":matricula", $matricula, PDO::PARAM_STR);
            $stmt->bindParam(":nombre", $nombre, PDO::PARAM_STR);
            $stmt->bindParam(":app", $app, PDO::PARAM_STR);
            $stmt->bindParam(":apm", $apm, PDO::PARAM_STR);
            $stmt->bindParam(":correo", $correo, PDO::PARAM_STR);
            $stmt->bindParam(":estado", $estado, PDO::PARAM_INT);
            $stmt->bindParam(":genero", $genero, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error en actualizar: " . $e->getMessage());
            return false;
        }
    }

    /* ==============================
       CONSULTAS ACADÉMICAS NUEVAS
    ============================== */

    public static function consultarGrupos($id_estudiante)
    {
        try {
            $sql = "SELECT 
                        g.id_grupo,
                        g.clave,
                        g.Asignatura,
                        g.carrera,
                        g.periodo,
                        d.nombre AS nombre_docente,
                        d.app AS apellido_paterno_docente,
                        d.apm AS apellido_materno_docente
                    FROM inscripcion i
                    INNER JOIN grupo g ON i.id_grupo = g.id_grupo
                    INNER JOIN docente d ON g.id_docente = d.id_docente
                    WHERE i.id_estudiante = :id_estudiante 
                      AND i.estado = 1";
            $stmt = Conexion::conectar()->prepare($sql);
            $stmt->bindParam(":id_estudiante", $id_estudiante, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en consultarGrupos: " . $e->getMessage());
            return [];
        }
    }

    public static function consultarHorarios($id_estudiante)
    {
        try {
            $sql = "SELECT 
                        g.id_grupo,
                        g.Asignatura,
                        h.dia,
                        h.inicio,
                        h.fin,
                        h.aula
                    FROM inscripcion i
                    INNER JOIN grupo g ON i.id_grupo = g.id_grupo
                    INNER JOIN horario h ON g.id_grupo = h.id_grupo
                    WHERE i.id_estudiante = :id_estudiante
                    ORDER BY h.dia, h.inicio";
            $stmt = Conexion::conectar()->prepare($sql);
            $stmt->bindParam(":id_estudiante", $id_estudiante, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en consultarHorarios: " . $e->getMessage());
            return [];
        }
    }

    public static function consultarMateriasDisponibles($id_estudiante)
    {
        try {
            $sql = "SELECT 
                        g.id_grupo,
                        g.Asignatura,
                        g.clave,
                        g.carrera,
                        g.periodo,
                        d.nombre AS nombre_docente
                    FROM grupo g
                    INNER JOIN docente d ON g.id_docente = d.id_docente
                    WHERE g.estado = 1
                      AND g.id_grupo NOT IN (
                            SELECT id_grupo 
                            FROM inscripcion 
                            WHERE id_estudiante = :id_estudiante
                      )";
            $stmt = Conexion::conectar()->prepare($sql);
            $stmt->bindParam(":id_estudiante", $id_estudiante, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en consultarMateriasDisponibles: " . $e->getMessage());
            return [];
        }
    }

    public static function consultarAsistencias($id_estudiante)
    {
        try {
            $sql = "SELECT 
                        g.Asignatura,
                        p.fecha,
                        p.valor AS tipo_asistencia,
                        CASE 
                            WHEN p.valor = 1 THEN 'Asistencia'
                            WHEN p.valor = 2 THEN 'Permiso'
                            WHEN p.valor = 3 THEN 'Falta'
                            WHEN p.valor = 4 THEN 'Justificada'
                            ELSE 'Desconocido'
                        END AS descripcion
                    FROM pase p
                    INNER JOIN inscripcion i ON p.id_inscripcion = i.id_inscripcion
                    INNER JOIN grupo g ON i.id_grupo = g.id_grupo
                    WHERE i.id_estudiante = :id_estudiante
                    ORDER BY p.fecha DESC";
            $stmt = Conexion::conectar()->prepare($sql);
            $stmt->bindParam(":id_estudiante", $id_estudiante, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en consultarAsistencias: " . $e->getMessage());
            return [];
        }
    }

    public static function consultarAsistenciasPorMateria($id_estudiante)
    {
        try {
            $sql = "SELECT 
                        g.Asignatura,
                        SUM(CASE WHEN p.valor = 1 THEN 1 ELSE 0 END) AS asistencias,
                        SUM(CASE WHEN p.valor = 2 THEN 1 ELSE 0 END) AS permisos,
                        SUM(CASE WHEN p.valor = 3 THEN 1 ELSE 0 END) AS faltas,
                        SUM(CASE WHEN p.valor = 4 THEN 1 ELSE 0 END) AS justificadas
                    FROM pase p
                    INNER JOIN inscripcion i ON p.id_inscripcion = i.id_inscripcion
                    INNER JOIN grupo g ON i.id_grupo = g.id_grupo
                    WHERE i.id_estudiante = :id_estudiante
                    GROUP BY g.Asignatura
                    ORDER BY g.Asignatura ASC";
            $stmt = Conexion::conectar()->prepare($sql);
            $stmt->bindParam(":id_estudiante", $id_estudiante, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en consultarCasosPorMateria: " . $e->getMessage());
            return [];
        }
    }
    public static function eliminarInscripcion($id_estudiante, $id_grupo)
    {
        try {
            $sql = "DELETE FROM inscripcion WHERE id_estudiante = :id_estudiante AND id_grupo = :id_grupo";
            $stmt = Conexion::conectar()->prepare($sql);
            $stmt->bindParam(":id_estudiante", $id_estudiante, PDO::PARAM_INT);
            $stmt->bindParam(":id_grupo", $id_grupo, PDO::PARAM_INT);
            if ($stmt->execute()) {
                return array('success' => true, 'msg' => 'Inscripción eliminada correctamente');
            } else {
                return array('success' => false, 'msg' => 'No se pudo eliminar la inscripción');
            }
        } catch (PDOException $e) {
            error_log("Error en eliminarInscripcion: " . $e->getMessage());
            return array('success' => false, 'msg' => 'Error en eliminarInscripcion: ' . $e->getMessage());
        }
    }
}
