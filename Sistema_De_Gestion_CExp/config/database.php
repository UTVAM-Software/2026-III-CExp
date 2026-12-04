<?php
require_once __DIR__ . '/env.php';

class Database
{
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $port = DB_PORT;
    private static $cnn = null;

    
    public function getConnection()
    {
        if (self::$cnn === null) {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            try {
                self::$cnn = new mysqli($this->host, $this->username, $this->password, $this->db_name, $this->port);
                self::$cnn->set_charset("utf8mb4");
                self::$cnn->query("SET time_zone = '-06:00'");
            } catch (mysqli_sql_exception $e) {
                error_log("Error de conexión BD: " . $e->getMessage());
                http_response_code(500);
                exit("Error interno al conectar con la base de datos.");
            }
        }

        return self::$cnn;
    }
}
