<?php
// test_login.php - DELETE THIS FILE AFTER FIXING LOGIN
// Place in your pos-system root and visit: http://localhost/pos-system/test_login.php

require_once __DIR__ . '/config/app.php';

echo "<h2>Login Debug Tool</h2>";
echo "<style>body{font-family:sans-serif;padding:20px;} .ok{color:green} .err{color:red} .warn{color:orange} pre{background:#f5f5f5;padding:10px;border-radius:5px;}</style>";

// 1. Test DB Connection
echo "<h3>1. Database Connection</h3>";
try {
    $db = Database::getInstance();
    echo "<p class='ok'>✅ Connected to database: <strong>" . DB_NAME . "</strong></p>";
} catch (Exception $e) {
    echo "<p class='err'>❌ Connection failed: " . $e->getMessage() . "</p>";
    exit;
}

// 2. Check if staff table exists
echo "<h3>2. Staff Table</h3>";
try {
    $tables = $db->query("SHOW TABLES LIKE 'staff'")->fetchAll();
    if ($tables) {
        echo "<p class='ok'>✅ staff table exists</p>";
    } else {
        echo "<p class='err'>❌ staff table does NOT exist — please import database.sql</p>";
        exit;
    }
} catch (Exception $e) {
    echo "<p class='err'>❌ Error: " . $e->getMessage() . "</p>";
}

// 3. Show staff table columns
echo "<h3>3. Staff Table Columns</h3>";
try {
    $cols = $db->query("DESCRIBE staff")->fetchAll();
    echo "<pre>";
    foreach ($cols as $col) {
        echo $col['Field'] . " — " . $col['Type'] . "\n";
    }
    echo "</pre>";
} catch (Exception $e) {
    echo "<p class='err'>❌ " . $e->getMessage() . "</p>";
}

// 4. Show all staff records (no passwords)
echo "<h3>4. Staff Records</h3>";
try {
    $staff = $db->query("SELECT staff_id, SFN, SLN, username, role FROM staff")->fetchAll();
    if (empty($staff)) {
        echo "<p class='err'>❌ No staff records found — please import seed data from database.sql</p>";
    } else {
        echo "<pre>";
        foreach ($staff as $s) {
            echo "ID:{$s['staff_id']} | Username:{$s['username']} | Name:{$s['SFN']} {$s['SLN']} | Role:{$s['role']}\n";
        }
        echo "</pre>";
    }
} catch (Exception $e) {
    echo "<p class='err'>❌ Column error: " . $e->getMessage() . "</p>";
    echo "<p class='warn'>⚠️ Your staff table likely still has the old 'email' column. Run this SQL fix:</p>";
    echo "<pre>ALTER TABLE staff CHANGE email username VARCHAR(50) NOT NULL UNIQUE;</pre>";
}

// 5. Test password verification
echo "<h3>5. Password Test</h3>";
try {
    $stmt = $db->prepare("SELECT password FROM staff WHERE username = 'admin' LIMIT 1");
    $stmt->execute();
    $row = $stmt->fetch();
    if ($row) {
        $hash = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        if (password_verify('password', $row['password'])) {
            echo "<p class='ok'>✅ Password 'password' works for admin</p>";
        } else {
            echo "<p class='err'>❌ Password verification failed for admin</p>";
            echo "<p>Stored hash: <code>" . substr($row['password'], 0, 20) . "...</code></p>";
            echo "<p class='warn'>Fix: Run this SQL to reset admin password:</p>";
            echo "<pre>UPDATE staff SET password = '" . password_hash('password', PASSWORD_BCRYPT) . "' WHERE username = 'admin';</pre>";
        }
    } else {
        echo "<p class='err'>❌ No admin user found with username 'admin'</p>";
        echo "<p class='warn'>Fix: Insert admin user:</p>";
        $hash = password_hash('password', PASSWORD_BCRYPT);
        echo "<pre>INSERT INTO staff (SFN, SLN, username, password, role) VALUES ('Admin', 'User', 'admin', '{$hash}', 'admin');</pre>";
    }
} catch (Exception $e) {
    echo "<p class='err'>❌ " . $e->getMessage() . "</p>";
}

// 6. Check session
echo "<h3>6. Session</h3>";
echo "<p>Session status: " . (session_status() === PHP_SESSION_ACTIVE ? "<span class='ok'>✅ Active</span>" : "<span class='err'>❌ Not active</span>") . "</p>";
echo "<p>Session ID: " . session_id() . "</p>";

echo "<hr><p><strong>⚠️ DELETE test_login.php after you fix the issue!</strong></p>";
