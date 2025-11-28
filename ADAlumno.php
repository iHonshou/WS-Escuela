<?php

require_once "Conexion.php";
class AdAlumno
{

    public static function buscarEs($correo, $pass)
    {
        $stmt = Conexion::conectar()->prepare("SELECT pass 
                                              FROM estudiante
                                              WHERE correo = :correo");
        $stmt->bindParam(":correo", $correo, PDO::PARAM_STR);
        $stmt->execute();

        if ($stmt->rowCount() == 0) {
            return 0;
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $passFromDb = $row['pass'];

        return ($pass === $passFromDb) ? 2 : 1;
    }

    public static function guardar($matricula, $nombre, $app, $apm, $correo, $pass, $estado, $genero, $fotoBase64)
    {
        // 1️⃣ Verificar correo duplicado
        $stmt = Conexion::conectar()->prepare("SELECT COUNT(*) 
                                          FROM estudiante 
                                          WHERE correo = :correo");
        $stmt->bindParam(":correo", $correo, PDO::PARAM_STR);
        $stmt->execute();
        $existe = $stmt->fetchColumn();

        if ($existe > 0) {
            return "Correo ya registrado";
        }

        // 2️⃣ Guardar foto en carpeta (NO en BD)
        // Usar ruta absoluta para evitar errores de ubicación
        $carpeta = __DIR__ . "/fotos/";

        if (!file_exists($carpeta)) {
            if (!mkdir($carpeta, 777, true)) {
                error_log("Error: No se pudo crear la carpeta de fotos en " . $carpeta);
                return "Error en el servidor al crear directorio";
            }
        }

        $rutaFoto = $carpeta . $matricula . ".jpg";

        // Limpiar el Base64 si viene con encabezado (ej: data:image/jpeg;base64,...)
        if (strpos($fotoBase64, ',') !== false) {
            $fotoBase64 = explode(',', $fotoBase64)[1];
        }

        // Decodificar Base64 a binario
        $imagenDecodificada = base64_decode($fotoBase64);

        if ($imagenDecodificada === false) {
            error_log("Error: La cadena Base64 no es válida.");
            return "Error: Imagen inválida";
        }

        // Guardar archivo físicamente y validar
        if (file_put_contents($rutaFoto, $imagenDecodificada) === false) {
            error_log("Error: No se pudo escribir el archivo en " . $rutaFoto);
            return "Error al guardar la imagen en el servidor";
        }

        // 3️⃣ Guardar datos en la BD (SIN la foto)
        $sql = "INSERT INTO estudiante 
            (matricula, nombre, app, apm, correo, pass, estado, genero)
            VALUES
            (:matricula, :nombre, :app, :apm, :correo, :pass, :estado, :genero)";

        $stmt = Conexion::conectar()->prepare($sql);

        $stmt->bindParam(":matricula", $matricula);
        $stmt->bindParam(":nombre", $nombre);
        $stmt->bindParam(":app", $app);
        $stmt->bindParam(":apm", $apm);
        $stmt->bindParam(":correo", $correo);
        $stmt->bindParam(":pass", $pass);
        $stmt->bindParam(":estado", $estado);
        $stmt->bindParam(":genero", $genero);

        if ($stmt->execute()) {
            return "Registro exitoso";
        } else {
            return "Error al registrar";
        }
    }

    public static function actualizarPasswordPorCorreo($correo, $nuevoPass)
    {
        if (empty($correo)) {
            return array('success' => false, 'msg' => 'El correo no puede estar vacío');
        }
        if (!isset($nuevoPass) || $nuevoPass === '' || $nuevoPass === null) {
            return array('success' => false, 'msg' => 'La nueva contraseña no puede estar vacía');
        }
        try {
            $stmt = Conexion::conectar()->prepare("UPDATE estudiante SET pass = :nuevoPass WHERE correo = :correo");
            $stmt->bindParam(":correo", $correo, PDO::PARAM_STR);
            $stmt->bindParam(":nuevoPass", $nuevoPass, PDO::PARAM_STR);
            $stmt->execute();
            if ($stmt->rowCount() > 0) {
                return array('success' => true, 'msg' => 'Contraseña actualizada correctamente');
            } else {
                // Verificar si el correo existe
                $check = Conexion::conectar()->prepare("SELECT COUNT(*) FROM estudiante WHERE correo = :correo");
                $check->bindParam(":correo", $correo, PDO::PARAM_STR);
                $check->execute();
                $exists = $check->fetchColumn();
                if ($exists == 0) {
                    return array('success' => false, 'msg' => 'El correo no existe');
                } else {
                    return array('success' => false, 'msg' => 'La contraseña es igual a la anterior o no se pudo actualizar');
                }
            }
        } catch (PDOException $e) {
            error_log("Error en actualizarPasswordPorCorreo: " . $e->getMessage());
            return array('success' => false, 'msg' => 'Error en actualizarPasswordPorCorreo: ' . $e->getMessage());
        }
    }

    public static function existe($correo)
    {
        $stmt = Conexion::conectar()->prepare("SELECT COUNT(*) 
                                              FROM estudiante 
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
                               FROM estudiante
                               WHERE correo = :correo");
            $stmt->bindParam(":correo", $correo, PDO::PARAM_STR);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $estudiante = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Recuperar la foto del sistema de archivos
                $rutaFoto = __DIR__ . "/fotos/" . $estudiante['matricula'] . ".jpg";
                
                if (file_exists($rutaFoto)) {
                    $contenidoImagen = file_get_contents($rutaFoto);
                    $estudiante['foto'] = base64_encode($contenidoImagen);
                } else {
                    $estudiante['foto'] = null;
                }

                return $estudiante;
            } else {
                return array('error' => 'No se encontró el estudiante con ese correo');
            }
        } catch (PDOException $e) {
            error_log("Error en consultarPorCorreo: " . $e->getMessage());
            return array('error' => 'Error en la consulta: ' . $e->getMessage());
        }
    }

    public static function actualizar($id_estudiante, $matricula, $nombre, $app, $apm, $correo, $pass, $estado, $genero, $fotoBase64 = null)
    {
        try {
            $cnx = Conexion::conectar();

            // Actualizar foto si se envía
            if ($fotoBase64 != null && $fotoBase64 != "") {
                $carpeta = __DIR__ . "/fotos/";
                if (!file_exists($carpeta)) {
                    mkdir($carpeta, 777, true);
                }
                $rutaFoto = $carpeta . $matricula . ".jpg";
                
                // Limpiar Base64
                if (strpos($fotoBase64, ',') !== false) {
                    $fotoBase64 = explode(',', $fotoBase64)[1];
                }
                
                $imagenDecodificada = base64_decode($fotoBase64);
                if ($imagenDecodificada !== false) {
                    file_put_contents($rutaFoto, $imagenDecodificada);
                }
            }

            if (!empty($pass)) {
                $stmt = $cnx->prepare("UPDATE estudiante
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
                $stmt = $cnx->prepare("UPDATE estudiante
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

    public static function generarInscripcion($id_grupo, $id_estudiante, $modalidad)
    {
        try {

            $sql = "INSERT INTO inscripcion 
                (id_grupo, id_estudiante, modalidad, estado) 
                VALUES 
                (:id_grupo, :id_estudiante, :modalidad, 0)";

            $stmt = Conexion::conectar()->prepare($sql);

            $stmt->bindParam(":id_grupo", $id_grupo, PDO::PARAM_INT);
            $stmt->bindParam(":id_estudiante", $id_estudiante, PDO::PARAM_INT);
            $stmt->bindParam(":modalidad", $modalidad, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error en generarInscripcion: " . $e->getMessage());
            return false;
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
