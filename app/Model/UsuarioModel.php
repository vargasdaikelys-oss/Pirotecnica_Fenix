<?php
namespace App\Pirotecnicafenix\Model;

use PDO;
use PDOException;
use Exception;
use App\Pirotecnicafenix\Config\Connect\ConnectDB;

class UsuarioModel extends ConnectDB
{
    private $conex;
    private $lastError = null;

    public function __construct()
    {
        parent::__construct();
        $this->conex = $this->getConnection();
    }

    public function obtenerUsuariosConPersona()
    {
        try {
            $sql = "SELECT
                        u.id_usuario,
                        u.usuario,
                        u.id_rol,
                        u.eliminado,
                        p.id_persona,
                        p.nombre,
                        p.apellido,
                        p.direccion,
                        p.cedula,
                        p.telefono,
                        p.correo_electronico,
                        r.nombre_rol AS rol_nombre
                    FROM usuario u
                    INNER JOIN persona p ON u.id_persona = p.id_persona
                    LEFT JOIN rol r ON u.id_rol = r.id_rol
                    ORDER BY u.eliminado ASC, u.id_usuario DESC";

            $stmt = $this->conex->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en obtenerUsuariosConPersona: " . $e->getMessage());
            return [];
        }
    }

    public function contarUsuarios($busqueda = null)
    {
        try {
            $busqueda = trim((string) $busqueda);

            if ($busqueda !== '') {
                $sql = "SELECT COUNT(*)
                        FROM usuario u
                        INNER JOIN persona p ON u.id_persona = p.id_persona
                        WHERE (u.usuario LIKE :busqueda
                           OR p.nombre LIKE :busqueda
                           OR p.apellido LIKE :busqueda
                           OR p.cedula LIKE :busqueda)";
                $stmt = $this->conex->prepare($sql);
                $stmt->execute([':busqueda' => '%' . $busqueda . '%']);
            } else {
                $sql = "SELECT COUNT(*) FROM usuario";
                $stmt = $this->conex->prepare($sql);
                $stmt->execute();
            }

            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error en contarUsuarios: " . $e->getMessage());
            return 0;
        }
    }

    public function obtenerUsuarioPorId($id)
    {
        try {
            $sql = "SELECT
                        u.id_usuario,
                        u.usuario,
                        u.id_rol,
                        u.eliminado,
                        p.id_persona,
                        p.nombre,
                        p.apellido,
                        p.direccion,
                        p.cedula,
                        p.telefono,
                        p.correo_electronico,
                        r.nombre_rol AS rol_nombre
                    FROM usuario u
                    INNER JOIN persona p ON u.id_persona = p.id_persona
                    LEFT JOIN rol r ON u.id_rol = r.id_rol
                    WHERE u.id_usuario = :id
                    LIMIT 1";

            $stmt = $this->conex->prepare($sql);
            $stmt->execute([':id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en obtenerUsuarioPorId: " . $e->getMessage());
            return null;
        }
    }

    public function buscarUsuarios($busqueda)
    {
        try {
            $sql = "SELECT
                        u.id_usuario,
                        u.usuario,
                        u.id_rol,
                        u.eliminado,
                        p.id_persona,
                        p.nombre,
                        p.apellido,
                        p.direccion,
                        p.cedula,
                        p.telefono,
                        p.correo_electronico,
                        r.nombre_rol AS rol_nombre
                    FROM usuario u
                    INNER JOIN persona p ON u.id_persona = p.id_persona
                    LEFT JOIN rol r ON u.id_rol = r.id_rol
                    WHERE (u.usuario LIKE :busqueda
                       OR p.nombre LIKE :busqueda
                       OR p.apellido LIKE :busqueda
                       OR p.cedula LIKE :busqueda)
                    ORDER BY u.eliminado ASC, u.id_usuario DESC";

            $stmt = $this->conex->prepare($sql);
            $stmt->execute([':busqueda' => '%' . $busqueda . '%']);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en buscarUsuarios: " . $e->getMessage());
            return [];
        }
    }

    public function existeUsuario($usuario, $idExcluir = null)
    {
        try {
            $sql = "SELECT COUNT(*) FROM usuario
                    WHERE usuario = :usuario
                    AND eliminado = 0";

            $params = [':usuario' => $usuario];

            if ($idExcluir !== null) {
                $sql .= " AND id_usuario != :id";
                $params[':id'] = $idExcluir;
            }

            $stmt = $this->conex->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log("Error en existeUsuario: " . $e->getMessage());
            return false;
        }
    }

    public function existeCedula($cedula, $idPersonaExcluir = null)
    {
        try {
            $sql = "SELECT COUNT(*) FROM persona
                    WHERE cedula = :cedula
                    AND eliminado = 0";

            $params = [':cedula' => $cedula];

            if ($idPersonaExcluir !== null) {
                $sql .= " AND id_persona != :id";
                $params[':id'] = $idPersonaExcluir;
            }

            $stmt = $this->conex->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log("Error en existeCedula: " . $e->getMessage());
            return false;
        }
    }

   
    public function obtenerIdPersonaPorUsuario($idUsuario)
    {
        try {
            $stmt = $this->conex->prepare("SELECT id_persona FROM usuario WHERE id_usuario = :id");
            $stmt->execute([':id' => $idUsuario]);
            $id = $stmt->fetchColumn();
            return $id ?: null;
        } catch (PDOException $e) {
            error_log("Error en obtenerIdPersonaPorUsuario: " . $e->getMessage());
            return null;
        }
    }

    public function obtenerRoles()
    {
        try {
            $stmt = $this->conex->prepare("SELECT id_rol, nombre_rol FROM rol WHERE eliminado = 0 ORDER BY id_rol ASC");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en obtenerRoles: " . $e->getMessage());
            return [];
        }
    }


    public function registrarUsuarioCompleto($datosPersona, $datosUsuario)
    {
        $this->conex->beginTransaction();
        try {
            $checkUserSql = "SELECT COUNT(*) FROM usuario WHERE usuario = :usuario AND eliminado = 0";
            $checkUserStmt = $this->conex->prepare($checkUserSql);
            $checkUserStmt->execute([':usuario' => $datosUsuario['usuario']]);
            if ($checkUserStmt->fetchColumn() > 0) {
                throw new Exception("El nombre de usuario '{$datosUsuario['usuario']}' ya está registrado.");
            }

            $checkCedulaSql = "SELECT COUNT(*) FROM persona WHERE cedula = :cedula AND eliminado = 0";
            $checkCedulaStmt = $this->conex->prepare($checkCedulaSql);
            $checkCedulaStmt->execute([':cedula' => $datosPersona['cedula']]);
            if ($checkCedulaStmt->fetchColumn() > 0) {
                throw new Exception("La cédula '{$datosPersona['cedula']}' ya está registrada.");
            }

            $sqlPersona = "INSERT INTO persona
                                (nombre, apellido, direccion, cedula, telefono, correo_electronico, eliminado)
                            VALUES
                                (:nombre, :apellido, :direccion, :cedula, :telefono, :correo_electronico, 0)";

            $stmtPersona = $this->conex->prepare($sqlPersona);
            $stmtPersona->execute([
                ':nombre' => $datosPersona['nombre'],
                ':apellido' => $datosPersona['apellido'] ?? '',
                ':direccion' => $datosPersona['direccion'] ?? null,
                ':cedula' => $datosPersona['cedula'],
                ':telefono' => $datosPersona['telefono'] ?? null,
                ':correo_electronico' => $datosPersona['correo'] ?? null
            ]);

            $idPersona = $this->conex->lastInsertId();
            if ($idPersona <= 0) {
                throw new Exception("No se pudo insertar la persona.");
            }

            $sqlUsuario = "INSERT INTO usuario
                                (id_persona, usuario, id_rol, clave, eliminado)
                            VALUES
                                (:id_persona, :usuario, :id_rol, :clave, 0)";

            $stmtUsuario = $this->conex->prepare($sqlUsuario);
            $stmtUsuario->execute([
                ':id_persona' => $idPersona,
                ':usuario' => $datosUsuario['usuario'],
                ':id_rol' => $datosUsuario['id_rol'] ?? 2,
                ':clave' => $datosUsuario['clave']
            ]);

            $this->conex->commit();
            return true;
        } catch (Exception $e) {
            $this->conex->rollBack();
            $this->lastError = $e->getMessage();
            error_log("Error en registrarUsuarioCompleto: " . $e->getMessage());
            return false;
        }
    }

    public function actualizarUsuario($id, array $datos)
    {
        $this->conex->beginTransaction();
        try {
            $checkSql = "SELECT id_persona FROM usuario WHERE id_usuario = :id AND eliminado = 0";
            $checkStmt = $this->conex->prepare($checkSql);
            $checkStmt->execute([':id' => $id]);
            $usuario = $checkStmt->fetch(PDO::FETCH_ASSOC);
            if (!$usuario) {
                throw new Exception("El usuario con ID {$id} no existe.");
            }

            $checkUserSql = "SELECT COUNT(*) FROM usuario WHERE usuario = :usuario AND id_usuario != :id AND eliminado = 0";
            $checkUserStmt = $this->conex->prepare($checkUserSql);
            $checkUserStmt->execute([
                ':usuario' => $datos['usuario'],
                ':id' => $id
            ]);
            if ($checkUserStmt->fetchColumn() > 0) {
                throw new Exception("El nombre de usuario '{$datos['usuario']}' ya está registrado en otro usuario.");
            }

            $sqlPersona = "UPDATE persona SET
                                nombre = :nombre,
                                apellido = :apellido,
                                direccion = :direccion,
                                cedula = :cedula,
                                telefono = :telefono,
                                correo_electronico = :correo_electronico
                            WHERE id_persona = :id_persona";

            $stmtPersona = $this->conex->prepare($sqlPersona);
            $stmtPersona->execute([
                ':nombre' => $datos['nombre'] ?? 'Usuario',
                ':apellido' => $datos['apellido'] ?? '',
                ':direccion' => $datos['direccion'] ?? null,
                ':cedula' => $datos['cedula'] ?? '00000000',
                ':telefono' => $datos['telefono'] ?? null,
                ':correo_electronico' => $datos['correo_electronico'] ?? null,
                ':id_persona' => $usuario['id_persona']
            ]);

            $sqlUsuario = "UPDATE usuario SET
                                usuario = :usuario,
                                id_rol = :id_rol";

            if (isset($datos['clave']) && !empty($datos['clave'])) {
                $sqlUsuario .= ", clave = :clave";
            }

            $sqlUsuario .= " WHERE id_usuario = :id";

            $params = [
                ':usuario' => $datos['usuario'],
                ':id_rol' => $datos['id_rol'] ?? 2,
                ':id' => $id
            ];

            if (isset($datos['clave']) && !empty($datos['clave'])) {
                $params[':clave'] = password_hash($datos['clave'], PASSWORD_DEFAULT);
            }

            $stmtUsuario = $this->conex->prepare($sqlUsuario);
            $stmtUsuario->execute($params);

            $this->conex->commit();
            return true;
        } catch (Exception $e) {
            $this->conex->rollBack();
            $this->lastError = $e->getMessage();
            error_log("Error en actualizarUsuario: " . $e->getMessage());
            return false;
        }
    }

    public function eliminarUsuario($id)
    {
        $this->conex->beginTransaction();
        try {
            $checkSql = "SELECT id_persona FROM usuario WHERE id_usuario = :id AND eliminado = 0";
            $checkStmt = $this->conex->prepare($checkSql);
            $checkStmt->execute([':id' => $id]);
            $usuario = $checkStmt->fetch(PDO::FETCH_ASSOC);
            if (!$usuario) {
                throw new Exception("El usuario con ID {$id} no existe.");
            }

            $idPersona = $usuario['id_persona'];

            $sqlUsuario = "UPDATE usuario SET eliminado = 1 WHERE id_usuario = :id";
            $stmtUsuario = $this->conex->prepare($sqlUsuario);
            $stmtUsuario->execute([':id' => $id]);

            $sqlPersona = "UPDATE persona SET eliminado = 1 WHERE id_persona = :id_persona";
            $stmtPersona = $this->conex->prepare($sqlPersona);
            $stmtPersona->execute([':id_persona' => $idPersona]);

            $this->conex->commit();
            return true;
        } catch (Exception $e) {
            $this->conex->rollBack();
            $this->lastError = $e->getMessage();
            error_log("Error en eliminarUsuario: " . $e->getMessage());
            return false;
        }
    }

    public function reactivarUsuario($id)
    {
        $this->conex->beginTransaction();
        try {
            $checkSql = "SELECT id_persona FROM usuario WHERE id_usuario = :id";
            $checkStmt = $this->conex->prepare($checkSql);
            $checkStmt->execute([':id' => $id]);
            $usuario = $checkStmt->fetch(PDO::FETCH_ASSOC);
            if (!$usuario) {
                throw new Exception("El usuario con ID {$id} no existe.");
            }

            $idPersona = $usuario['id_persona'];

            $sqlUsuario = "UPDATE usuario SET eliminado = 0 WHERE id_usuario = :id";
            $stmtUsuario = $this->conex->prepare($sqlUsuario);
            $stmtUsuario->execute([':id' => $id]);

            $sqlPersona = "UPDATE persona SET eliminado = 0 WHERE id_persona = :id_persona";
            $stmtPersona = $this->conex->prepare($sqlPersona);
            $stmtPersona->execute([':id_persona' => $idPersona]);

            $this->conex->commit();
            return true;
        } catch (Exception $e) {
            $this->conex->rollBack();
            $this->lastError = $e->getMessage();
            error_log("Error en reactivarUsuario: " . $e->getMessage());
            return false;
        }
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }
}