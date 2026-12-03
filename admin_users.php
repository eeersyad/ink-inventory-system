<?php
session_start();
require 'db.php';
require_once 'csrf.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$currentAdminId = $_SESSION['user_id'];

$stmt = $pdo->query("
    SELECT u.id, u.role, u.name, u.position, u.department, u.email,
           COUNT(DISTINCT COALESCE(r.batch_id, r.id)) AS total_requests
    FROM users u
    LEFT JOIN requests r ON u.id = r.user_id
    GROUP BY u.id
    ORDER BY (u.role = 'admin') DESC, u.name ASC
");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$departments = [
    "JABATAN KHIDMAT PENGURUSAN",
    "JABATAN PERBENDAHARAAN",
    "JABATAN PERANCANGAN BANDAR",
    "JABATAN KEJURUTERAAN",
    "JABATAN PERKHIDMATAN PERBANDARAN",
    "JABATAN PENILAIAN",
    "JABATAN KORPORAT DAN PERHUBUNGAN AWAM",
    "BAHAGIAN PUSAT SETEMPAT (OSC)",
    "BAHAGIAN UNDANG-UNDANG",
    "BAHAGIAN AUDIT DALAM",
    "BAHAGIAN LANDSKAP DAN REKREASI",
    "BAHAGIAN PENGURUSAN HARTA",
    "BAHAGIAN TEKNOLOGI MAKLUMAT",
    "BAHAGIAN PENGUATKUASA"
];

$swal_msg = '';
if (isset($_SESSION['swal_msg'])) {
    $swal_msg = $_SESSION['swal_msg'];
    unset($_SESSION['swal_msg']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengurusan Pengguna - Admin</title>
    <link rel="icon" type="image/png" href="images/logo-mdm.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        ::-webkit-scrollbar { display: none; }
        html, body { -ms-overflow-style: none; scrollbar-width: none; }

        .nav-link { display: flex; align-items: center; }
        .nav-link i { font-size: 1.2rem; width: 24px; text-align: center; }
        .nav-text {
            max-width: 0;
            opacity: 0;
            overflow: hidden;
            white-space: nowrap;
            transition: max-width 0.4s ease, opacity 0.3s ease, margin-left 0.3s ease;
        }
        .nav-link:hover .nav-text,
        .nav-link.active .nav-text {
            max-width: 150px;
            opacity: 1;
            margin-left: 8px;
        }

        @media (max-width: 991px) {
            .offcanvas-end { width: 280px !important; }
            .nav-link .nav-text {
                max-width: 100% !important;
                opacity: 1 !important;
                margin-left: 10px !important;
                white-space: normal;
            }
            .nav-item { padding: 10px 0; border-bottom: 1px solid #f1f1f1; }
        }

        @media (max-width: 767px) {
            body { font-size: 0.9rem; }
            h3 { font-size: 1.5rem; }
            h4 { font-size: 1.25rem; }
            .navbar-brand img { height: 45px !important; }
            .navbar-brand { min-height: 70px; }
            .navbar-brand .fs-6 { font-size: 0.9rem !important; }
        }
    </style>
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-light bg-light sticky-top mb-4 shadow-sm py-1">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary d-flex align-items-center" href="admin_dashboard.php">
                <img src="images/logo-semua.png" alt="Logo" height="70" class="d-inline-block align-text-top me-2">
                <div class="d-flex flex-column fs-6 fw-bold lh-sm text-dark">
                    <span>Sistem Inventori</span>
                    <span class="text-primary">Dakwat Printer</span>
                </div>
            </a>

            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminNav" aria-controls="adminNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="offcanvas offcanvas-end" tabindex="-1" id="adminNav" aria-labelledby="adminNavLabel">
                <div class="offcanvas-header border-bottom px-4">
                    <h5 class="offcanvas-title fw-bold text-dark" id="adminNavLabel">Menu Sistem</h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                </div>

                <div class="offcanvas-body px-4 px-lg-0">
                    <ul class="navbar-nav ms-auto me-lg-3 gap-2 align-items-lg-center flex-grow-1 flex-lg-grow-0">
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php' ? 'active text-primary fw-bold' : '' ?>" href="admin_dashboard.php">
                                <i class="fa-solid fa-chart-pie"></i>
                                <span class="nav-text">Laman Utama</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'admin_inventory.php' ? 'active text-primary fw-bold' : '' ?>" href="admin_inventory.php">
                                <i class="fa-solid fa-boxes-stacked"></i>
                                <span class="nav-text">Kemaskini</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'admin_requests.php' ? 'active text-primary fw-bold' : '' ?>" href="admin_requests.php">
                                <i class="fa-solid fa-bell"></i>
                                <span class="nav-text">Belum Diproses</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'admin_request_history.php' ? 'active text-primary fw-bold' : '' ?>" href="admin_request_history.php">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                                <span class="nav-text">Rekod</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'admin_transactions.php' ? 'active text-primary fw-bold' : '' ?>" href="admin_transactions.php">
                                <i class="fa-solid fa-right-left"></i>
                                <span class="nav-text">Log Transaksi</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'admin_users.php' ? 'active text-primary fw-bold' : '' ?>" href="admin_users.php">
                                <i class="fa-solid fa-users"></i>
                                <span class="nav-text">Pengguna</span>
                            </a>
                        </li>
                    </ul>

                    <div class="d-flex align-items-center ms-lg-3 mt-4 mt-lg-0 pb-4 pb-lg-0">
                        <a href="logout.php" class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-right-from-bracket me-1"></i> Keluar</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0 fw-bold"><i class="fa-solid fa-users text-black me-2"></i>Pengurusan Pengguna</h4>
            <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fa-solid fa-user-plus"></i>
                <span class="d-none d-sm-inline ms-1">Tambah Pengguna</span>
            </button>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-bold mb-0 text-dark">Senarai Akaun</h6>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= count($users) ?> Pengguna</span>
                </div>
                <div class="input-group input-group-sm" style="max-width: 320px;">
                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" id="userSearch" class="form-control bg-light border-start-0" placeholder="Cari nama, No IC, jabatan...">
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="usersTable">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Nama & No IC</th>
                                <th>Jawatan & Jabatan</th>
                                <th>Emel</th>
                                <th class="text-center">Peranan</th>
                                <th class="text-center">Permohonan</th>
                                <th class="text-end pe-4">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                            <tr class="user-row">
                                <td class="ps-4">
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($u['name'] ?: '-') ?></div>
                                    <small class="text-muted"><i class="fa-solid fa-id-card me-1"></i><?= htmlspecialchars($u['id']) ?></small>
                                </td>
                                <td>
                                    <div class="small fw-semibold text-dark"><?= htmlspecialchars($u['position'] ?: '-') ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($u['department'] ?: '-') ?></small>
                                </td>
                                <td>
                                    <small class="text-muted"><?= htmlspecialchars($u['email'] ?: '-') ?></small>
                                </td>
                                <td class="text-center">
                                    <?php if ($u['role'] === 'admin'): ?>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-2">Staf</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-info fw-semibold"
                                            onclick='viewUserRequests(<?= json_encode($u["id"]) ?>, <?= json_encode($u["name"] ?: $u["id"]) ?>)'>
                                        <i class="fa-solid fa-clipboard-list me-1"></i><?= (int)$u['total_requests'] ?>
                                    </button>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary" title="Kemaskini"
                                                onclick='openEditModal(<?= json_encode($u) ?>)'>
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <?php if ($u['role'] !== 'admin'): ?>
                                        <button type="button" class="btn btn-outline-warning text-dark" title="Tukar Kata Laluan"
                                                onclick='openResetModal(<?= json_encode($u["id"]) ?>, <?= json_encode($u["name"] ?: $u["id"]) ?>)'>
                                            <i class="fa-solid fa-key"></i>
                                        </button>
                                        <?php endif; ?>
                                        <?php if ($u['id'] !== $currentAdminId): ?>
                                        <button type="button" class="btn btn-outline-danger" title="Padam"
                                                onclick='confirmDeleteUser(<?= json_encode($u["id"]) ?>, <?= json_encode($u["name"] ?: $u["id"]) ?>)'>
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                    <form id="delete-user-<?= htmlspecialchars($u['id']) ?>" action="manage_users.php" method="POST" class="d-none">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= htmlspecialchars($u['id']) ?>">
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL: TAMBAH PENGGUNA -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <form action="manage_users.php" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <div class="modal-header border-bottom-0 pt-4 px-4">
                        <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-plus text-primary me-2"></i>Tambah Pengguna</h5>
                        <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body px-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small text-uppercase">Nama Penuh</label>
                            <input type="text" name="name" class="form-control" style="text-transform: uppercase;" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small text-uppercase">No IC</label>
                                <input type="text" name="id" class="form-control" required oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 12);" maxlength="12">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small text-uppercase">Peranan</label>
                                <select name="role" class="form-select" required>
                                    <option value="staff" selected>Staf</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small text-uppercase">Jawatan</label>
                                <input type="text" name="position" class="form-control" style="text-transform: uppercase;" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small text-uppercase">Emel Rasmi</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small text-uppercase">Jabatan</label>
                            <select name="department" class="form-select" required>
                                <option value="" selected disabled>Pilih Jabatan...</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= htmlspecialchars($dept) ?>"><?= htmlspecialchars($dept) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold text-muted small text-uppercase">Kata Laluan</label>
                            <div class="input-group">
                                <input type="password" id="add_password" name="password" class="form-control border-end-0" required>
                                <button type="button" class="input-group-text bg-white text-muted border-start-0" onclick="togglePassword('add_password', this)">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 px-4 pb-4">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: KEMASKINI PENGGUNA -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <form action="manage_users.php" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="modal-header border-bottom-0 pt-4 px-4">
                        <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Kemaskini Pengguna</h5>
                        <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body px-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small text-uppercase">No IC</label>
                            <input type="text" id="edit_id_display" class="form-control bg-light" disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small text-uppercase">Nama Penuh</label>
                            <input type="text" name="name" id="edit_name" class="form-control" style="text-transform: uppercase;" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small text-uppercase">Jawatan</label>
                                <input type="text" name="position" id="edit_position" class="form-control" style="text-transform: uppercase;" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small text-uppercase">Peranan</label>
                                <select name="role" id="edit_role" class="form-select" required>
                                    <option value="staff">Staf</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small text-uppercase">Emel Rasmi</label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold text-muted small text-uppercase">Jabatan</label>
                            <select name="department" id="edit_department" class="form-select" required>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= htmlspecialchars($dept) ?>"><?= htmlspecialchars($dept) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 px-4 pb-4">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-bold px-4">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: TUKAR KATA LALUAN (BUKAN ADMIN) -->
    <div class="modal fade" id="resetPasswordModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <form action="manage_users.php" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="id" id="reset_id">
                    <div class="modal-header border-bottom-0 pt-4 px-4">
                        <h5 class="modal-title fw-bold"><i class="fa-solid fa-key text-warning me-2"></i>Tukar Kata Laluan</h5>
                        <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body px-4">
                        <p class="text-muted small mb-3">Tetapkan kata laluan baharu untuk <strong id="reset_user_name" class="text-dark"></strong>.</p>
                        <div class="mb-2">
                            <label class="form-label fw-bold text-muted small text-uppercase">Kata Laluan Baharu</label>
                            <div class="input-group">
                                <input type="password" id="reset_new_password" name="new_password" class="form-control border-end-0" minlength="4" required>
                                <button type="button" class="input-group-text bg-white text-muted border-start-0" onclick="togglePassword('reset_new_password', this)">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 px-4 pb-4">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning fw-bold px-4">Tukar Kata Laluan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: SEJARAH PERMOHONAN PENGGUNA -->
    <div class="modal fade" id="userRequestsModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom pt-4 px-4">
                    <div>
                        <h5 class="modal-title fw-bold"><i class="fa-solid fa-clipboard-list text-primary me-2"></i>Rekod Permohonan Pengguna</h5>
                        <small class="text-muted" id="reqModalUserName"></small>
                    </div>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4" id="userRequestsBody">
                    <div class="text-center text-muted py-4">
                        <i class="fa-solid fa-spinner fa-spin fa-2x mb-2"></i>
                        <p class="mb-0">Memuatkan rekod...</p>
                    </div>
                </div>
                <div class="modal-footer border-top-0 px-4 pb-4">
                    <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        <?php if ($swal_msg): ?>
        Swal.fire({
            icon: <?= json_encode($swal_msg['icon']) ?>,
            title: <?= json_encode($swal_msg['title']) ?>,
            text: <?= json_encode($swal_msg['text']) ?>,
            confirmButtonColor: '#0d6efd'
        });
        <?php endif; ?>

        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        // Carian pantas jadual pengguna
        document.getElementById('userSearch').addEventListener('input', function() {
            const term = this.value.toLowerCase();
            document.querySelectorAll('#usersTable tbody tr.user-row').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        });

        function openEditModal(user) {
            document.getElementById('edit_id').value = user.id;
            document.getElementById('edit_id_display').value = user.id;
            document.getElementById('edit_name').value = user.name || '';
            document.getElementById('edit_position').value = user.position || '';
            document.getElementById('edit_email').value = user.email || '';
            document.getElementById('edit_role').value = user.role || 'staff';

            const deptSelect = document.getElementById('edit_department');
            if (user.department && ![...deptSelect.options].some(o => o.value === user.department)) {
                const opt = document.createElement('option');
                opt.value = user.department;
                opt.textContent = user.department;
                deptSelect.appendChild(opt);
            }
            deptSelect.value = user.department || '';

            new bootstrap.Modal(document.getElementById('editUserModal')).show();
        }

        function openResetModal(userId, userName) {
            document.getElementById('reset_id').value = userId;
            document.getElementById('reset_user_name').textContent = userName + ' (' + userId + ')';
            document.getElementById('reset_new_password').value = '';
            new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
        }

        function confirmDeleteUser(userId, userName) {
            Swal.fire({
                title: 'Padam Pengguna?',
                text: `Anda pasti mahu memadam akaun ${userName} (${userId})?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Padam',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-user-' + userId).submit();
                }
            });
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text ?? '';
            return div.innerHTML;
        }

        function viewUserRequests(userId, userName) {
            document.getElementById('reqModalUserName').textContent = userName + ' (' + userId + ')';
            const body = document.getElementById('userRequestsBody');
            body.innerHTML = '<div class="text-center text-muted py-4"><i class="fa-solid fa-spinner fa-spin fa-2x mb-2"></i><p class="mb-0">Memuatkan rekod...</p></div>';
            new bootstrap.Modal(document.getElementById('userRequestsModal')).show();

            fetch('manage_users.php?action=user_requests&user_id=' + encodeURIComponent(userId))
                .then(res => res.json())
                .then(data => {
                    if (data.status !== 'success' || data.count === 0) {
                        body.innerHTML = '<div class="text-center text-muted py-4"><i class="fa-regular fa-clipboard fa-3x mb-2 opacity-50"></i><p class="mb-0">Tiada rekod permohonan untuk pengguna ini.</p></div>';
                        return;
                    }

                    let html = '<div class="d-flex flex-column gap-3">';
                    data.groups.forEach(group => {
                        let badge = '<span class="badge bg-warning text-dark">Pending</span>';
                        if (group.status === 'accepted') badge = '<span class="badge bg-success-subtle text-success border border-success-subtle">Diterima</span>';
                        else if (group.status === 'rejected') badge = '<span class="badge bg-danger-subtle text-danger border border-danger-subtle">Ditolak</span>';

                        let itemsHtml = group.items.map(it =>
                            `<div class="mb-1"><span class="fw-bold text-dark">${escapeHtml(it.brand)} ${escapeHtml(it.model_name)}</span> - <span class="badge bg-secondary">${escapeHtml(it.colour)}</span> <span class="fw-bold ms-1">x${escapeHtml(it.quantity_requested)}</span></div>`
                        ).join('');

                        html += `
                            <div class="card border shadow-none">
                                <div class="card-body p-3">
                                    <div class="d-flex justify-content-between align-items-start border-bottom pb-2 mb-2">
                                        <div>
                                            <div class="fw-bold">Rujukan: <span class="text-primary">${escapeHtml(group.batch_id)}</span></div>
                                            <small class="text-muted"><i class="fa-regular fa-clock me-1"></i>${escapeHtml(group.formatted_date)}</small>
                                        </div>
                                        <div>${badge}</div>
                                    </div>
                                    <div class="mb-2">${itemsHtml}</div>
                                    <div class="bg-light rounded p-2 small">
                                        <span class="fw-bold text-muted text-uppercase">Sebab:</span> ${escapeHtml(group.reason)}
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                    html += '</div>';
                    body.innerHTML = html;
                })
                .catch(() => {
                    body.innerHTML = '<div class="text-center text-danger py-4">Gagal memuatkan rekod permohonan.</div>';
                });
        }
    </script>
</body>
</html>
