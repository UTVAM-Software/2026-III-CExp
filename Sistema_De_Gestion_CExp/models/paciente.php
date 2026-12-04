<?php
require_once __DIR__ . '/Modelo.php';

class paciente extends Modelo
{
    protected $tabla = 'paciente';
    protected $pk = 'id_paciente';

    private function consulta_base_con_medico($extraSelect = '')
    {
        return "SELECT
                    p.id_paciente,
                    p.id_medico,
                    p.nombre,
                    p.apellido_paterno,
                    COALESCE(p.apellido_materno, '') AS apellido_materno,
                    p.fecha_nacimiento,
                    COALESCE(p.alergia, '') AS alergia,
                    COALESCE(p.contacto, '') AS contacto,
                    COALESCE(p.estado, 'activo') AS estado,
                    CONCAT(m.nombre, ' ', m.apellido_paterno) AS medico_nombre"
            . ($extraSelect !== '' ? ",\n                    {$extraSelect}" : '') . "
                FROM {$this->tabla} p
                INNER JOIN medico m ON p.id_medico = m.id_medico";
    }

    public function listarConFiltros($buscar = '', $id_medico = 0, $alergia = '', $solo_activos = false)
    {
        $condiciones = [];
        $types       = '';
        $params      = [];

        if ($solo_activos) {
            $condiciones[] = "p.estado = 'activo'";
        }

        $buscar = trim($buscar);
        if ($buscar !== '') {
            $like = '%' . $buscar . '%';
            $condiciones[] = "(p.nombre LIKE ? OR p.apellido_paterno LIKE ? OR p.apellido_materno LIKE ? OR p.contacto LIKE ? OR p.alergia LIKE ?)";
            $types .= 'sssss';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $this->filtroMedico('p', $id_medico, $condiciones, $types, $params);

        if ($alergia === 'con_alergia') {
            $condiciones[] = "(p.alergia IS NOT NULL AND TRIM(p.alergia) <> '')";
        } elseif ($alergia === 'sin_alergia') {
            $condiciones[] = "(p.alergia IS NULL OR TRIM(p.alergia) = '')";
        }

        $where = !empty($condiciones) ? 'WHERE ' . implode(' AND ', $condiciones) : '';
        $subAntecedente = "COALESCE((SELECT a.notas FROM antecedentes a WHERE a.id_paciente = p.id_paciente ORDER BY a.id_antecedente DESC LIMIT 1), '') AS antecedentes";
        $query = $this->consulta_base_con_medico($subAntecedente) . "
                {$where}
                ORDER BY p.id_paciente ASC";

        return $this->obtenerTodos($query, $types, $params);
    }

    public function perteneceAMedico($id_paciente, $id_medico)
    {
        $id_medico = (int)$id_medico;
        if ($id_medico === 0) {
            return true;
        }
        $fila = $this->obtenerUno(
            "SELECT id_paciente FROM {$this->tabla} WHERE {$this->pk} = ? AND id_medico = ? LIMIT 1",
            'ii',
            [(int)$id_paciente, $id_medico]
        );
        return (bool)$fila;
    }

    public function crearPaciente($id_medico, $nombre, $apellido_paterno, $apellido_materno, $fecha_nacimiento, $alergia, $contacto, $estado = 'activo')
    {
        $estadoValido = ($estado === 'inactivo') ? 'inactivo' : 'activo';
        $query = "INSERT INTO {$this->tabla} (id_medico, nombre, apellido_paterno, apellido_materno, fecha_nacimiento, alergia, contacto, estado)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $this->ejecutar($query, 'isssssss', [(int)$id_medico, $nombre, $apellido_paterno, $apellido_materno, $fecha_nacimiento, $alergia, $contacto, $estadoValido]);
        return (int)$this->conn->insert_id;
    }

    public function actualizarPaciente($id_paciente, $id_medico, $nombre, $apellido_paterno, $apellido_materno, $fecha_nacimiento, $alergia, $contacto, $estado = 'activo')
    {
        $estadoValido = ($estado === 'inactivo') ? 'inactivo' : 'activo';
        $query = "UPDATE {$this->tabla}
                SET id_medico = ?, nombre = ?, apellido_paterno = ?, apellido_materno = ?,
                fecha_nacimiento = ?, alergia = ?, contacto = ?, estado = ?
                WHERE {$this->pk} = ?";
        $this->ejecutar($query, 'isssssssi', [(int)$id_medico, $nombre, $apellido_paterno, $apellido_materno, $fecha_nacimiento, $alergia, $contacto, $estadoValido, (int)$id_paciente]);
        return true;
    }

    public function cambiarEstado($id_paciente, $estado)
    {
        $estadoValido = ($estado === 'inactivo') ? 'inactivo' : 'activo';
        $this->ejecutar("UPDATE {$this->tabla} SET estado = ? WHERE {$this->pk} = ?", 'si', [$estadoValido, (int)$id_paciente]);
        return true;
    }

    public function guardarAntecedentes($id_paciente, $notas)
    {
        $id_paciente = (int)$id_paciente;
        $existente = $this->obtenerUno(
            "SELECT id_antecedente FROM antecedentes WHERE id_paciente = ? ORDER BY id_antecedente DESC LIMIT 1",
            'i',
            [$id_paciente]
        );

        if ($existente) {
            $this->ejecutar("UPDATE antecedentes SET notas = ? WHERE id_antecedente = ?", 'si', [$notas, (int)$existente['id_antecedente']]);
        } else {
            $this->agregarAntecedente($id_paciente, $notas);
        }

        return true;
    }

    public function agregarAntecedente($id_paciente, $notas)
    {
        $this->ejecutar("INSERT INTO antecedentes (id_paciente, notas) VALUES (?, ?)", 'is', [(int)$id_paciente, $notas]);
        return (int)$this->conn->insert_id;
    }

    public function obtenerPorIdConMedico($id_paciente, $id_medico = 0)
    {
        $conds  = ['p.id_paciente = ?'];
        $types  = 'i';
        $params = [(int)$id_paciente];
        $this->filtroMedico('p', $id_medico, $conds, $types, $params);
        $query = $this->consulta_base_con_medico() . ' WHERE ' . implode(' AND ', $conds) . ' LIMIT 1';
        return $this->obtenerUno($query, $types, $params);
    }

    public function obtenerAntecedentes($id_paciente)
    {
        $query = "SELECT id_antecedente, id_paciente, notas FROM antecedentes WHERE id_paciente = ? ORDER BY id_antecedente DESC";
        return $this->obtenerTodos($query, 'i', [(int)$id_paciente]);
    }
}
