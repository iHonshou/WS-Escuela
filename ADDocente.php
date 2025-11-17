<?php
require_once "Conexion.php";

class ADDocente {

    public static function buscarDoc($correo, $pass) {
        $stmt = Conexion::conectar()->prepare("
            SELECT pass FROM DOCENTE WHERE correo = :correo
        ");
        $stmt->bindParam(":correo", $correo, PDO::PARAM_STR);
        $stmt->execute();

        if ($stmt->rowCount() == 0) return 0;

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $hashFromDb = $row['pass'];

        if (password_verify($pass, $hashFromDb)) {
            return 2; // correo y contraseña correctos
        } else {
            return 1; // contraseña incorrecta
        }
    }

    public static function guardar($numero, $nombre, $app, $apm, $correo, $pass, $estado, $genero, $grado) {
        $stmt = Conexion::conectar()->prepare("SELECT * FROM DOCENTE WHERE correo = :correo");
        $stmt->bindParam(":correo", $correo, PDO::PARAM_STR);
        $stmt->execute();
        $existe = $stmt->fetchColumn();

        if ($existe > 0) {
            return false;
        } else {
            $result = Conexion::conectar()->prepare("
                INSERT INTO DOCENTE (numero, nombre, app, apm, correo, pass, estado, genero, grado)
                VALUES (:numero, :nombre, :app, :apm, :correo, :pass, :estado, :genero, :grado)
            ");

            // 🔑 cambio aquí
            $hashed = password_hash($pass, PASSWORD_BCRYPT);

            $result->bindParam(":numero", $numero, PDO::PARAM_STR);
            $result->bindParam(":nombre", $nombre, PDO::PARAM_STR);
            $result->bindParam(":app", $app, PDO::PARAM_STR);
            $result->bindParam(":apm", $apm, PDO::PARAM_STR);
            $result->bindParam(":correo", $correo, PDO::PARAM_STR);
            $result->bindParam(":pass", $hashed, PDO::PARAM_STR);
            $result->bindParam(":estado", $estado, PDO::PARAM_INT);
            $result->bindParam(":genero", $genero, PDO::PARAM_INT);
            $result->bindParam(":grado", $grado, PDO::PARAM_INT);
            return $result->execute();
        }
    }

    public static function consultarPorCorreo($correo) {
        try {
            $cnx = Conexion::conectar();
            $stmt = $cnx->prepare("
                SELECT id_docente, numero, nombre, app, apm, correo, estado, genero, grado
                FROM DOCENTE WHERE correo = :correo
            ");
            $stmt->bindParam(":correo", $correo, PDO::PARAM_STR);
            $stmt->execute();

            $lista = [];
            while ($fila = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $lista[] = $fila;
            }
            return $lista;
        } catch (PDOException $e) {
            return false;
        }
    }

    public static function actualizar($id, $numero, $nombre, $app, $apm, $correo, $pass, $estado, $genero, $grado) {
        try {
            $cnx = Conexion::conectar();

            if (!empty($pass)) {
                $stmt = $cnx->prepare("
                    UPDATE DOCENTE SET 
                        numero = :numero,
                        nombre = :nombre,
                        app = :app,
                        apm = :apm,
                        correo = :correo,
                        pass = :pass,
                        estado = :estado,
                        genero = :genero,
                        grado = :grado
                    WHERE id_docente = :id
                ");

                // 🔑 cambio aquí también
                $hashed = password_hash($pass, PASSWORD_BCRYPT);
                $stmt->bindParam(":pass", $hashed, PDO::PARAM_STR);
            } else {
                $stmt = $cnx->prepare("
                    UPDATE DOCENTE SET 
                        numero = :numero,
                        nombre = :nombre,
                        app = :app,
                        apm = :apm,
                        correo = :correo,
                        estado = :estado,
                        genero = :genero,
                        grado = :grado
                    WHERE id_docente = :id
                ");
            }

            $stmt->bindParam(":id", $id, PDO::PARAM_INT);
            $stmt->bindParam(":numero", $numero, PDO::PARAM_STR);
            $stmt->bindParam(":nombre", $nombre, PDO::PARAM_STR);
            $stmt->bindParam(":app", $app, PDO::PARAM_STR);
            $stmt->bindParam(":apm", $apm, PDO::PARAM_STR);
            $stmt->bindParam(":correo", $correo, PDO::PARAM_STR);
            $stmt->bindParam(":estado", $estado, PDO::PARAM_INT);
            $stmt->bindParam(":genero", $genero, PDO::PARAM_INT);
            $stmt->bindParam(":grado", $grado, PDO::PARAM_INT);

            return $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error en actualizar docente: " . $e->getMessage());
            return false;
        }
    }
}
?>
