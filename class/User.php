<?php
require_once __DIR__ . '/../koneksi.php';
require_once 'Role.php';  // User butuh Role

class User {
    private int $iduser;
    private string $nama;
    private string $email;
    private Role $role;

    public function __construct(int $iduser, string $nama, string $email, Role $role) {
        $this->iduser = $iduser;
        $this->nama   = $nama;
        $this->email  = $email;
        $this->role   = $role;
    }

    public function get_id(): int {
        return $this->iduser;
    }

    public function get_nama(): string {
        return $this->nama;
    }

    public function get_email(): string {
        return $this->email;
    }

    public function get_role(): Role {
        return $this->role;
    }
}
?>