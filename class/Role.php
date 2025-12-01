<?php
require_once __DIR__ . '/../koneksi.php';
class Role {
    private int $idrole;
    private string $nama_role;

    public function __construct(int $idrole, string $nama_role) {
        $this->idrole = $idrole;
        $this->nama_role = $nama_role;
    }

    public function get_id(): int {
        return $this->idrole;
    }

    public function get_nama(): string {
        return $this->nama_role;
    }
}
?>