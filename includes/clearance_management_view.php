<?php
/**
 * Shared Registrar Clearance Log & Management View (includes/clearance_management_view.php)
 * Included by staff/clearance_management.php and admin/clearance_management.php.
 */

if (!defined('CLEARANCE_MGMT_ROLE')) {
    exit('Direct access denied.');
}

require_once __DIR__ . '/academic_programs.php';
$all_programs    = getAllSystemPrograms($conn);
$all_departments = getAllSystemDepartments($conn);

$is_staff = (CLEARANCE_MGMT_ROLE === 'staff');
$current_user_id = (int)$_SESSION['user_id'];
$success_msg = '';
$error_msg   = '';

// Handle status update (Staff only)
if ($is_staff && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_clearance') {
    $req_id     = (int)($_POST['request_id'] ?? 0);
    $new_status = trim($_POST['status'] ?? '');
    $remarks    = trim($_POST['remarks'] ?? '');
    $valid_statuses = ['Pending', 'Processing', 'Approved', 'Completed', 'Rejected'];

    if ($req_id <= 0 || !in_array($new_status, $valid_statuses, true)) {
        $error_msg = 'Invalid clearance request or status.';
    } else {
        $conn->begin_transaction();
        try {
            $chk = $conn->prepare("SELECT status, is_cancelled FROM clearance_requests WHERE id = ? FOR UPDATE");
            $chk->bind_param("i", $req_id);
            $chk->execute();
            $existing = $chk->get_result()->fetch_assoc();
            $chk->close();

            if (!$existing) {
                throw new Exception('Clearance request not found.');
            }
            if ((int)$existing['is_cancelled'] === 1) {
                throw new Exception('Cannot process a cancelled clearance request.');
            }

            $prev_status = $existing['status'];
            $upd = $conn->prepare("
                UPDATE clearance_requests
                SET status = ?, remarks = ?, processed_by = ?, updated_at = NOW()
                WHERE id = ? AND is_cancelled = 0
            ");
            $upd->bind_param("ssii", $new_status, $remarks, $current_user_id, $req_id);
            $upd->execute();
            $upd->close();

            $log = $conn->prepare("
                INSERT INTO clearance_logs (clearance_request_id, action, previous_status, new_status, remarks, performed_by)
                VALUES (?, 'Status Updated', ?, ?, ?, ?)
            ");
            $log->bind_param("isssi", $req_id, $prev_status, $new_status, $remarks, $current_user_id);
            $log->execute();
            $log->close();

            $conn->commit();
            $success_msg = "Clearance request #$req_id updated to $new_status.";
        } catch (Exception $e) {
            $conn->rollback();
            $error_msg = $e->getMessage();
        }
    }
}

// Filters
$search      = trim($_GET['search'] ?? '');
$ay_filter   = trim($_GET['academic_year'] ?? '');
$sem_filter  = trim($_GET['semester'] ?? '');
$prog_filter = trim($_GET['program'] ?? '');
$dept_filter = trim($_GET['department'] ?? '');
$stat_filter = trim($_GET['status'] ?? '');

$sql = "
    SELECT cr.*, u.full_name AS student_name, u.student_id, u.year_level,
           COALESCE(p.full_name, '—') AS processed_by_name
    FROM clearance_requests cr
    JOIN users u ON cr.user_id = u.id
    LEFT JOIN users p ON cr.processed_by = p.id
    WHERE 1=1
";
$params = [];
$types  = "";

if ($search !== '') {
    $sql .= " AND (u.full_name LIKE ? OR u.student_id LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}
if ($ay_filter !== '') {
    $sql .= " AND cr.academic_year = ?";
    $params[] = $ay_filter;
    $types .= "s";
}
if ($sem_filter !== '') {
    $sql .= " AND cr.semester = ?";
    $params[] = $sem_filter;
    $types .= "s";
}
if ($prog_filter !== '') {
    $sql .= " AND cr.degree_program LIKE ?";
    $params[] = '%' . $prog_filter . '%';
    $types .= "s";
}
if ($dept_filter !== '') {
    $sql .= " AND cr.college_department LIKE ?";
    $params[] = '%' . $dept_filter . '%';
    $types .= "s";
}
if ($stat_filter === 'Cancelled') {
    $sql .= " AND cr.is_cancelled = 1";
} elseif ($stat_filter !== '') {
    $sql .= " AND cr.status = ? AND cr.is_cancelled = 0";
    $params[] = $stat_filter;
    $types .= "s";
}
$sql .= " ORDER BY cr.created_at DESC";

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$clearances = $stmt->get_result();
$stmt->close();
?>

<style>
@media print {
    @page { size: A4 landscape; margin: 12mm; }
    .sidebar, .navbar, .no-print, .btn, form { display: none !important; }
    .main-content, .content-wrapper, .container-fluid { margin: 0 !important; padding: 0 !important; width: 100% !important; }
    .card { border: none !important; box-shadow: none !important; }
    .print-header { display: block !important; }
    table { font-size: 11px !important; }
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
}
.print-header { display: none; }
</style>

<div class="container-fluid py-3">
    <div class="print-header text-center mb-3">
        <h5 class="mb-0 fw-bold">Cebu Technological University – Daanbantayan Campus</h5>
        <p class="mb-0">Office of the Registrar — <strong>Registrar Clearance Log</strong></p>
        <small class="text-muted">Generated: <?php echo date('M d, Y h:i A'); ?></small>
        <hr class="my-2">
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-patch-check me-2"></i>Registrar Clearance Log &amp; Management</h4>
            <p class="text-muted small mb-0">
                <?php echo $is_staff ? 'Process and track student clearance requests' : 'Monitor clearance transactions and processing history'; ?>
            </p>
        </div>
        <button onclick="window.print();" class="btn btn-outline-secondary btn-sm px-3">
            <i class="bi bi-printer me-1"></i>Print Report
        </button>
    </div>

    <?php if ($success_msg !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($success_msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($error_msg !== ''): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($error_msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4 no-print">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Student Name / ID</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Name or 7-digit ID" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Academic Year</label>
                    <select name="academic_year" class="form-select form-select-sm">
                        <option value="">All</option>
                        <?php foreach (['2024-2025', '2025-2026', '2026-2027'] as $ay): ?>
                            <option value="<?php echo $ay; ?>" <?php echo $ay_filter === $ay ? 'selected' : ''; ?>><?php echo $ay; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Semester</label>
                    <select name="semester" class="form-select form-select-sm">
                        <option value="">All</option>
                        <?php foreach (['1st Semester', '2nd Semester', 'Summer'] as $sem): ?>
                            <option value="<?php echo $sem; ?>" <?php echo $sem_filter === $sem ? 'selected' : ''; ?>><?php echo $sem; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        <?php foreach (['Pending', 'Processing', 'Approved', 'Completed', 'Rejected', 'Cancelled'] as $st): ?>
                            <option value="<?php echo $st; ?>" <?php echo $stat_filter === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Program</label>
                    <select name="program" class="form-select form-select-sm">
                        <option value="">All Programs</option>
                        <?php foreach ($all_programs as $prog_name): ?>
                            <option value="<?php echo htmlspecialchars($prog_name); ?>" <?php echo $prog_filter === $prog_name ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($prog_name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Department</label>
                    <select name="department" class="form-select form-select-sm">
                        <option value="">All Departments</option>
                        <?php foreach ($all_departments as $dept_name): ?>
                            <option value="<?php echo htmlspecialchars($dept_name); ?>" <?php echo $dept_filter === $dept_name ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dept_name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="<?php echo htmlspecialchars(basename($_SERVER['PHP_SELF'])); ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Student</th>
                        <th>A.Y. / Sem</th>
                        <th>Program &amp; Dept</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th>Processed By</th>
                        <th>Remarks</th>
                        <th>Submitted</th>
                        <?php if ($is_staff): ?><th>Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($clearances && $clearances->num_rows > 0): ?>
                        <?php while ($row = $clearances->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo (int)$row['id']; ?></td>
                                <td>
                                    <div class="fw-semibold"><?php echo htmlspecialchars($row['student_name']); ?></div>
                                    <div class="text-muted"><?php echo htmlspecialchars($row['student_id'] ?? 'N/A'); ?></div>
                                </td>
                                <td>
                                    <div><?php echo htmlspecialchars($row['academic_year']); ?></div>
                                    <div class="text-muted"><?php echo htmlspecialchars($row['semester']); ?></div>
                                </td>
                                <td>
                                    <div><?php echo htmlspecialchars($row['degree_program']); ?></div>
                                    <div class="text-muted"><?php echo htmlspecialchars($row['college_department']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($row['purpose']); ?></td>
                                <td>
                                    <?php if ((int)$row['is_cancelled'] === 1): ?>
                                        <span class="badge bg-secondary">Cancelled</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary"><?php echo htmlspecialchars($row['status']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['processed_by_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['remarks'] ?? '—'); ?></td>
                                <td><?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?></td>
                                <?php if ($is_staff): ?>
                                    <td>
                                        <?php if ((int)$row['is_cancelled'] === 1): ?>
                                            <span class="text-muted">Locked (Cancelled)</span>
                                        <?php else: ?>
                                            <form method="POST" class="d-flex flex-column gap-1" style="min-width:160px;">
                                                <input type="hidden" name="action" value="update_clearance">
                                                <input type="hidden" name="request_id" value="<?php echo (int)$row['id']; ?>">
                                                <select name="status" class="form-select form-select-sm">
                                                    <?php foreach (['Pending', 'Processing', 'Approved', 'Completed', 'Rejected'] as $st): ?>
                                                        <option value="<?php echo $st; ?>" <?php echo $row['status'] === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Remarks..." value="<?php echo htmlspecialchars($row['remarks'] ?? ''); ?>">
                                                <button type="submit" class="btn btn-primary btn-sm">Update</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?php echo $is_staff ? 10 : 9; ?>" class="text-center text-muted py-4">No clearance requests found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
