<?php
class Koneksi {
    private string $host = "localhost";
    private string $user = "root";
    private string $pass = "";
    private string $dbname  = "uts";
    private mysqli $dbconn;

    public function __construct() {
        $this->dbconn = new mysqli($this->host, $this->user, $this->pass, $this->dbname);
        if ($this->dbconn->connect_error) {
            die("Koneksi gagal: " . $this->dbconn->connect_error);
        }
    }

    public function getConnection(): mysqli {
        return $this->dbconn;
    }
    public function close_connection() {
        if ($this->dbconn) {
            $this->dbconn->close();
        }
    }
}
