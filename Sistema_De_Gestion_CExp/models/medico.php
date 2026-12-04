<?php
require_once __DIR__ . '/Modelo.php';

class medico extends Modelo
{
    protected $tabla = 'medico';
    protected $pk = 'id_medico';

    public function obtenerIdPorUsuario($id_usuario)
    {
        $fila = $this->obtenerUno(
            "SELECT id_medico FROM {$this->tabla} WHERE id_usuario = ? LIMIT 1",
            'i',
            [(int)$id_usuario]
        );
        return (int)($fila['id_medico'] ?? 0);
    }

    public function listar($id_medico = 0)
    {
        $conds  = [];
        $types  = '';
        $params = [];
        $this->filtroMedico('', $id_medico, $conds, $types, $params);
        $where  = !empty($conds) ? 'WHERE ' . implode(' AND ', $conds) : '';

        $query = "SELECT
                    id_medico,
                    nombre,
                    apellido_paterno,
                    especialidad,
                    CONCAT(nombre, ' ', apellido_paterno) AS nombre_completo
                  FROM {$this->tabla}
                  {$where}
                  ORDER BY nombre ASC";

        return $this->obtenerTodos($query, $types, $params);
    }
}
