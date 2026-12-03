<?php
session_start();
require 'db.php';
require_once 'csrf.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Unauthorized']);
        exit();
    }
    header("Location: login.php");
    exit();
}

// ==========================================
// GET: AJAX FETCH USER REQUESTS & REASONS
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'user_requests') {
    header('Content-Type: application/json');
    $targetUserId = $_GET['user_id'] ?? '';

    if (empty($targetUserId)) {
        echo json_encode(['status' => 'error', 'message' => 'ID pengguna tidak sah.']);
        exit();
    }

    $stmt = $pdo->prepare("
        SELECT r.id, r.batch_id, r.quantity_requested, r.status, r.reason, r.request_date,
               c.colour, m.brand, m.model_name
        FROM requests r
        JOIN ink_colours c ON r.colour_id = c.colour_id
        JOIN ink_models m ON c.model_id = m.model_id
        WHERE r.user_id = ?
        ORDER BY r.request_date DESC
    ");
    $stmt->execute([$targetUserId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $grouped = [];
    foreach ($rows as $row) {
        $bId = !empty($row['batch_id']) ? $row['batch_id'] : $row['id'];
        if (!isset($grouped[$bId])) {
            $grouped[$bId] = [
                'batch_id' => $bId,
                'formatted_date' => date('d M Y, h:i A', strtotime($row['request_date'])),
                'status' => $row['status'],
                'reason' => !empty($row['reason']) ? $row['reason'] : 'Tiada sebab dinyatakan.',
                'items' => []
            ];
        }
        $grouped[$bId]['items'][] = [
            'brand' => $row['brand'],
            'model_name' => $row['model_name'],
            'colour' => $row['colour'],
            'quantity_requested' => $row['quantity_requested']
        ];
    }

    echo json_encode([
        'status' => 'success',
        'count' => count($grouped),
        'groups' => array_values($grouped)
    ]);
    exit();
}

// ==========================================
// POST: CRUD & PASSWORD RESET
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $_SESSION['swal_msg'] = ['icon' => 'error', 'title' => 'Sesi Tidak Sah', 'text' => 'Token keselamatan tidak sah. Sila muat semula halaman dan cuba lagi.'];
        header("Location: admin_users.php");
        exit();
    }
    $action = $_POST['action'] ?? '';
    $currentAdminId = $_SESSION['user_id'];

    try {
        if ($action === 'add') {
            $id = str_replace('-', '', trim($_POST['id'] ?? ''));
            $name = mb_strtoupper(trim($_POST['name'] ?? ''), 'UTF-8');
            $position = mb_strtoupper(trim($_POST['position'] ?? ''), 'UTF-8');
            $department = mb_strtoupper(trim($_POST['department'] ?? ''), 'UTF-8');
            $email = trim($_POST['email'] ?? '');
            $role = ($_POST['role'] ?? 'staff') === 'admin' ? 'admin' : 'staff';
            $password = $_POST['password'] ?? '';

            if (empty($id) || empty($name) || empty($password)) {
                $_SESSION['swal_msg'] = ['icon' => 'error', 'title' => 'Maklumat Tidak Lengkap', 'text' => 'Sila isi No IC, Nama Penuh, dan Kata Laluan.'];
                header("Location: admin_users.php");
                exit();
            }

            $check = $pdo->prepare("SELECT id FROM users WHERE id = ?");
            $check->execute([$id]);
            if ($check->rowCount() > 0) {
                $_SESSION['swal_msg'] = ['icon' => 'error', 'title' => 'Gagal', 'text' => 'No IC telah wujud dalam sistem.'];
                header("Location: admin_users.php");
                exit();
            }

            $hashedPwd = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (id, password, role, name, position, department, email) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$id, $hashedPwd, $role, $name, $position, $department, $email]);

            $_SESSION['swal_msg'] = ['icon' => 'success', 'title' => 'Berjaya!', 'text' => 'Pengguna baharu berjaya ditambah.'];
        }
        elseif ($action === 'edit') {
            $id = trim($_POST['id'] ?? '');
            $name = mb_strtoupper(trim($_POST['name'] ?? ''), 'UTF-8');
            $position = mb_strtoupper(trim($_POST['position'] ?? ''), 'UTF-8');
            $department = mb_strtoupper(trim($_POST['department'] ?? ''), 'UTF-8');
            $email = trim($_POST['email'] ?? '');
            $role = ($_POST['role'] ?? 'staff') === 'admin' ? 'admin' : 'staff';

            // Halang admin daripada menurunkan peranan dirinya sendiri
            if ($id === $currentAdminId && $role !== 'admin') {
                $_SESSION['swal_msg'] = ['icon' => 'error', 'title' => 'Tindakan Ditolak', 'text' => 'Anda tidak boleh menukar peranan akaun anda sendiri kepada Staf.'];
                header("Location: admin_users.php");
                exit();
            }

            $stmt = $pdo->prepare("UPDATE users SET name = ?, position = ?, department = ?, email = ?, role = ? WHERE id = ?");
            $stmt->execute([$name, $position, $department, $email, $role, $id]);

            if ($id === $currentAdminId && !empty($name)) {
                $_SESSION['name'] = $name;
            }

            $_SESSION['swal_msg'] = ['icon' => 'success', 'title' => 'Dikemaskini!', 'text' => 'Maklumat pengguna berjaya dikemaskini.'];
        }
        elseif ($action === 'reset_password') {
            $id = trim($_POST['id'] ?? '');
            $newPassword = $_POST['new_password'] ?? '';

            if (empty($newPassword) || strlen($newPassword) < 4) {
                $_SESSION['swal_msg'] = ['icon' => 'error', 'title' => 'Kata Laluan Terlalu Pendek', 'text' => 'Kata laluan baharu mestilah sekurang-kurangnya 4 aksara.'];
                header("Location: admin_users.php");
                exit();
            }

            // Semak peranan pengguna sasaran (hanya benarkan untuk bukan admin)
            $roleStmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
            $roleStmt->execute([$id]);
            $targetRole = $roleStmt->fetchColumn();

            if (!$targetRole) {
                $_SESSION['swal_msg'] = ['icon' => 'error', 'title' => 'Tidak Dijumpai', 'text' => 'Pengguna tidak wujud.'];
                header("Location: admin_users.php");
                exit();
            }

            if ($targetRole === 'admin') {
                $_SESSION['swal_msg'] = ['icon' => 'error', 'title' => 'Tindakan Ditolak', 'text' => 'Anda tidak dibenarkan menukar kata laluan akaun Admin.'];
                header("Location: admin_users.php");
                exit();
            }

            $hashedPwd = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ? AND role != 'admin'");
            $stmt->execute([$hashedPwd, $id]);

            $_SESSION['swal_msg'] = ['icon' => 'success', 'title' => 'Berjaya!', 'text' => 'Kata laluan pengguna berjaya ditukar.'];
        }
        elseif ($action === 'delete') {
            $id = trim($_POST['id'] ?? '');

            if ($id === $currentAdminId) {
                $_SESSION['swal_msg'] = ['icon' => 'error', 'title' => 'Tindakan Ditolak', 'text' => 'Anda tidak boleh memadam akaun anda sendiri.'];
                header("Location: admin_users.php");
                exit();
            }

            // Semak sama ada pengguna mempunyai rekod permohonan
            $reqCheck = $pdo->prepare("SELECT COUNT(*) FROM requests WHERE user_id = ?");
            $reqCheck->execute([$id]);
            if ((int)$reqCheck->fetchColumn() > 0) {
                $_SESSION['swal_msg'] = ['icon' => 'error', 'title' => 'Tidak Boleh Dipadam', 'text' => 'Pengguna ini mempunyai rekod permohonan dakwat dalam sistem.'];
                header("Location: admin_users.php");
                exit();
            }

            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);

            $_SESSION['swal_msg'] = ['icon' => 'success', 'title' => 'Dipadam!', 'text' => 'Akaun pengguna berjaya dipadam.'];
        }
    } catch (PDOException $e) {
        $_SESSION['swal_msg'] = ['icon' => 'error', 'title' => 'Ralat Pangkalan Data', 'text' => 'Operasi gagal dijalankan. Sila cuba lagi.'];
    }

    header("Location: admin_users.php");
    exit();
}
?>
