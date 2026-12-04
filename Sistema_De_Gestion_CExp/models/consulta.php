<?php
require_once __DIR__ . '/Modelo.php';

class consulta extends Modelo
{
    protected $tabla = 'consulta';
    protected $pk = 'id_consulta';

    public const LIMITES_SIGNOS = [
        'temperatura'             => ['etiqueta' => 'Temperatura (°C)',    'step' => '0.01', 'min' => 34.0, 'max' => 43.0, 'entero' => false, 'placeholder' => '36.50'],
        'saturacion_oxigeno'      => ['etiqueta' => 'Saturación O₂ (%)',   'step' => '1',    'min' => 50,   'max' => 100,  'entero' => true,  'placeholder' => '98'],
        'frecuencia_respiratoria' => ['etiqueta' => 'Frec. Respiratoria',  'step' => '1',    'min' => 8,    'max' => 60,   'entero' => true,  'placeholder' => '16'],
        'pulso_cardiaco'          => ['etiqueta' => 'Pulso Cardíaco (lpm)','step' => '1',    'min' => 30,   'max' => 220,  'entero' => true,  'placeholder' => '72'],
    ];

    public const LIMITES_MEDICAMENTO = [
        ['name' => 'medicamento', 'max' => 100, 'placeholder' => 'Ej. Paracetamol 500 mg'],
        ['name' => 'dosis',       'max' => 50,  'placeholder' => 'Ej. 1 tableta'],
        ['name' => 'frecuencia',  'max' => 50,  'placeholder' => 'Ej. Cada 8 h'],
        ['name' => 'duracion',    'max' => 50,  'placeholder' => 'Ej. 5 días'],
    ];

    public function obtenerCitasPorPaciente($id_paciente, $id_medico = 0)
    {
        $id_paciente = (int)$id_paciente;
        if ($id_paciente <= 0) {
            return [];
        }

        $conds  = ['c.id_paciente = ?'];
        $types  = 'i';
        $params = [$id_paciente];
        $this->filtroMedico('p', $id_medico, $conds, $types, $params);
        $where  = 'WHERE ' . implode(' AND ', $conds);

        $query = "SELECT
                    c.id_cita,
                    c.id_paciente,
                    c.fecha,
                    c.estado,
                    CONCAT(p.nombre, ' ', p.apellido_paterno) AS paciente_nombre
                  FROM cita c
                  INNER JOIN paciente p ON c.id_paciente = p.id_paciente
                  {$where}
                  ORDER BY c.fecha DESC";

        return $this->obtenerTodos($query, $types, $params);
    }

    public function obtenerCitaPorId($id_cita, $id_medico = 0)
    {
        $conds  = ['c.id_cita = ?'];
        $types  = 'i';
        $params = [(int)$id_cita];
        $this->filtroMedico('p', $id_medico, $conds, $types, $params);
        $where  = 'WHERE ' . implode(' AND ', $conds);

        $query = "SELECT c.id_cita, c.id_paciente, c.fecha, c.estado
                  FROM cita c
                  INNER JOIN paciente p ON c.id_paciente = p.id_paciente
                  {$where}
                  LIMIT 1";
        return $this->obtenerUno($query, $types, $params);
    }

    public function registrarConsultaConReceta($datos, $medicamentos = [])
    {
        return $this->transaccion(function () use ($datos, $medicamentos) {
            $this->ejecutar(
                "INSERT INTO receta (diagnostico, fecha) VALUES (?, ?)",
                'ss',
                [$datos['diagnostico'], $datos['fecha']]
            );
            $id_receta = (int)$this->conn->insert_id;

            // Sentencia preparada reutilizada en bucle por rendimiento dentro de la transacción
            $stmtDetalle = $this->conn->prepare(
                "INSERT INTO receta_detalle (id_receta, medicamento, dosis, duracion, frecuencia)
                 VALUES (?, ?, ?, ?, ?)"
            );
            if (!$stmtDetalle) {
                throw new RuntimeException("Error al preparar detalle de receta: " . $this->conn->error);
            }

            foreach ($medicamentos as $med) {
                $stmtDetalle->bind_param(
                    'issss',
                    $id_receta,
                    $med['medicamento'],
                    $med['dosis'],
                    $med['duracion'],
                    $med['frecuencia']
                );
                $stmtDetalle->execute();
            }

            $id_cita = $datos['id_cita'] > 0 ? (int)$datos['id_cita'] : null;
            $queryConsulta = "INSERT INTO {$this->tabla}
                                (id_paciente, id_receta, id_cita, fecha, temperatura, saturacion_oxigeno, frecuencia_respiratoria, pulso_cardiaco)
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $this->ejecutar($queryConsulta, 'iiisdiii', [
                (int)$datos['id_paciente'],
                $id_receta,
                $id_cita,
                $datos['fecha'],
                (float)$datos['temperatura'],
                (int)$datos['saturacion_oxigeno'],
                (int)$datos['frecuencia_respiratoria'],
                (int)$datos['pulso_cardiaco'],
            ]);
            $id_consulta = (int)$this->conn->insert_id;

            if ($id_cita !== null) {
                $this->ejecutar("UPDATE cita SET estado = 'concluida' WHERE id_cita = ?", 'i', [$id_cita]);
            }

            return $id_consulta;
        });
    }

    public function obtenerConsultas($id_paciente = 0, $limite = 15, $id_medico = 0)
    {
        $id_paciente = (int)$id_paciente;
        $limite      = (int)$limite;
        $conds       = [];
        $types       = '';
        $params      = [];

        if ($id_paciente > 0) {
            $conds[]  = 'c.id_paciente = ?';
            $types   .= 'i';
            $params[] = $id_paciente;
        }
        $this->filtroMedico('p', $id_medico, $conds, $types, $params);

        $where    = !empty($conds) ? 'WHERE ' . implode(' AND ', $conds) : '';
        $types   .= 'i';
        $params[] = $limite;

        $query = "SELECT
                    c.id_consulta,
                    c.id_paciente,
                    c.id_receta,
                    c.id_cita,
                    c.fecha,
                    c.temperatura,
                    c.saturacion_oxigeno,
                    c.frecuencia_respiratoria,
                    c.pulso_cardiaco,
                    r.diagnostico,
                    CONCAT(p.nombre, ' ', p.apellido_paterno) AS paciente_nombre
                FROM {$this->tabla} c
                INNER JOIN paciente p ON c.id_paciente = p.id_paciente
                INNER JOIN receta r ON c.id_receta = r.id_receta
                {$where}
                ORDER BY c.fecha DESC
                LIMIT ?";

        $consultas = $this->obtenerTodos($query, $types, $params);
        if (empty($consultas)) {
            return [];
        }

        $idsReceta = array_values(array_unique(array_map(fn($c) => (int)$c['id_receta'], $consultas)));
        $detallesPorReceta = $this->obtenerDetallesPorRecetas($idsReceta);

        foreach ($consultas as &$cons) {
            $cons['detalles'] = $detallesPorReceta[(int)$cons['id_receta']] ?? [];
        }

        return $consultas;
    }

    private function obtenerDetallesPorRecetas(array $idsReceta)
    {
        if (empty($idsReceta)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($idsReceta), '?'));
        $types        = str_repeat('i', count($idsReceta));
        $filas        = $this->obtenerTodos(
            "SELECT id_receta, id_detalle, medicamento, dosis, duracion, frecuencia
             FROM receta_detalle
             WHERE id_receta IN ({$placeholders})
             ORDER BY id_detalle ASC",
            $types,
            $idsReceta
        );

        $agrupados = [];
        foreach ($filas as $f) {
            $idR = (int)$f['id_receta'];
            unset($f['id_receta']);
            $agrupados[$idR][] = $f;
        }
        return $agrupados;
    }
}
