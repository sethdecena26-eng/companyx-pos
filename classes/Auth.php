<?php
// classes/Auth.php

class Auth {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function login(string $username, string $password): bool {
        $stmt = $this->db->prepare(
            'SELECT staff_id, SFN, SLN, username, password, role
             FROM staff WHERE username = ? LIMIT 1'
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['staff_id'];
            $_SESSION['SFN']      = $user['SFN'];
            $_SESSION['SLN']      = $user['SLN'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];
            session_regenerate_id(true);
            return true;
        }
        return false;
    }

    public function logout(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
