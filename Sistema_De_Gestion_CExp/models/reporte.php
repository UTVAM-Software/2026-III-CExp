<?php
require_once __DIR__ . '/Modelo.php';

class reporte extends Modelo
{
    protected $tabla = 'cita';
    protected $pk = 'id_cita';

    private function contarPorMedico($sqlBase, $aliasMedico, $condsBase, $id_medico)
    {
        $conds  = $condsBase;
        $types  = '';
        $params = [];
        $this->filtroMedico($aliasMedico, $id_medico, $conds, $types, $params);
        $where  = !empty($conds) ? ' WHERE ' . implode(' AND ', $conds) : '';
        $fila   = $this->obtenerUno($sqlBase . $where, $types, $params);
        return (int)($fila['total'] ?? 0);
    }

    public function contarPacientes($id_medico = 0)
    {
        return $this->contarPorMedico(
            "SELECT COUNT(*) AS total FROM paciente p",
            'p',
            ["p.estado = 'activo'"],
            $id_medico
        );
    }

    public function contarCitasPendientes($id_medico = 0)
    {
        return $this->contarPorMedico(
            "SELECT COUNT(*) AS total FROM cita c INNER JOIN paciente p ON c.id_paciente = p.id_paciente",
            'p',
            ["c.estado IN ('programada', 'confirmada')"],
            $id_medico
        );
    }

    public function contarConsultas($id_medico = 0)
    {
        return $this->contarPorMedico(
            "SELECT COUNT(*) AS total FROM consulta c INNER JOIN paciente p ON c.id_paciente = p.id_paciente",
            'p',
            [],
            $id_medico
        );
    }

    public function calcularTasaAsistencia($id_medico = 0)
    {
        $conds  = [];
        $types  = '';
        $params = [];
        $this->filtroMedico('p', $id_medico, $conds, $types, $params);
        $where  = !empty($conds) ? ' WHERE ' . implode(' AND ', $conds) : '';

        $fila = $this->obtenerUno(
            "SELECT COUNT(*) AS total, SUM(CASE WHEN c.estado != 'cancelada' THEN 1 ELSE 0 END) AS asistidas
             FROM cita c INNER JOIN paciente p ON c.id_paciente = p.id_paciente{$where}",
            $types,
            $params
        );

        $total = (int)($fila['total'] ?? 0);
        if ($total === 0) {
            return 0.0;
        }
        return round((((int)($fila['asistidas'] ?? 0)) / $total) * 100, 1);
    }

    public function obtenerProximasCitas($limite = 4, $id_medico = 0)
    {
        $conds  = ["c.estado IN ('programada', 'confirmada')"];
        $types  = '';
        $params = [];
        $this->filtroMedico('p', $id_medico, $conds, $types, $params);
        $where    = 'WHERE ' . implode(' AND ', $conds);
        $types   .= 'i';
        $params[] = (int)$limite;

        $query = "SELECT
                    c.id_cita,
                    c.id_paciente,
                    c.fecha,
                    c.estado,
                    p.nombre AS paciente_nombre,
                    p.apellido_paterno AS paciente_apellido,
                    CONCAT('Dr(a). ', m.nombre, ' ', m.apellido_paterno) AS medico_nombre
                FROM cita c
                INNER JOIN paciente p ON c.id_paciente = p.id_paciente
                INNER JOIN medico m ON p.id_medico = m.id_medico
                {$where}
                ORDER BY c.fecha ASC
                LIMIT ?";

        return $this->obtenerTodos($query, $types, $params);
    }

    public function obtenerTendenciaSemestral($meses = 6, $id_medico = 0)
    {
        $meses        = max(1, (int)$meses);
        $nombres      = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        $inicio       = (new DateTimeImmutable('first day of this month'))->modify('-' . ($meses - 1) . ' months');
        $fecha_inicio = $inicio->format('Y-m-01 00:00:00');

        $etiquetas  = [];
        $claves_mes = [];
        $series     = ['consultas' => array_fill(0, $meses, 0), 'citas' => array_fill(0, $meses, 0)];

        for ($i = 0; $i < $meses; $i++) {
            $mes = $inicio->modify("+{$i} months");
            $etiquetas[] = $nombres[(int)$mes->format('n')];
            $claves_mes[$mes->format('Y-m')] = $i;
        }

        foreach (['consultas' => 'consulta', 'citas' => 'cita'] as $clave => $tabla) {
            $conds  = ['t.fecha >= ?'];
            $types  = 's';
            $params = [$fecha_inicio];
            $this->filtroMedico('p', $id_medico, $conds, $types, $params);
            $where  = 'WHERE ' . implode(' AND ', $conds);

            $filas = $this->obtenerTodos(
                "SELECT DATE_FORMAT(t.fecha, '%Y-%m') AS ym, COUNT(*) AS total
                 FROM {$tabla} t
                 INNER JOIN paciente p ON t.id_paciente = p.id_paciente
                 {$where}
                 GROUP BY ym",
                $types,
                $params
            );
            foreach ($filas as $fila) {
                if (isset($claves_mes[$fila['ym']])) {
                    $series[$clave][$claves_mes[$fila['ym']]] = (int)$fila['total'];
                }
            }
        }

        return ['etiquetas' => $etiquetas] + $series;
    }
}
