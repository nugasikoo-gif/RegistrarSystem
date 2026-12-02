<?php
/**
 * Staff - Printable Request Reports (staff/reports.php)
 *
 * Allows Registrar Staff to filter, view, and print student document request reports
 * by date range, document type, status, student name, student ID, and year level.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/academic_programs.php';

requireRole('staff');

$start_date        = trim($_GET['start_date'] ?? date('Y-m-01'));
$end_date          = trim($_GET['end_date'] ?? date('Y-m-d'));
$req_status_filter = trim($_GET['req_status'] ?? '');
$req_doc_filter    = (int)($_GET['doc_type_id'] ?? 0);
$req_name_filter   = trim($_GET['student_name'] ?? '');
$req_sid_filter    = trim($_GET['student_id'] ?? '');
$req_year_filter   = trim($_GET['year_level'] ?? '');

$doc_types_list = $conn->query("SELECT id, document_name FROM document_types ORDER BY document_name ASC");

$req_sql = "
    SELECT dr.id, dr.tracking_number, dr.purpose, dr.status, dr.is_cancelled, dr.requested_at,
           u.full_name, u.student_id, u.program, u.year_level, dt.document_name
    FROM document_requests dr
    JOIN users u ON dr.user_id = u.id
    JOIN document_types dt ON dr.document_type_id = dt.id
    WHERE DATE(dr.requested_at) BETWEEN ? AND ?
";
$req_params = [$start_date, $end_date];
$req_types  = "ss";

if ($req_status_filter === 'Cancelled') {
    $req_sql .= " AND dr.is_cancelled = 1";
} elseif ($req_status_filter !== '') {
    $req_sql .= " AND dr.status = ? AND dr.is_cancelled = 0";
    $req_params[] = $req_status_filter;
    $req_types .= "s";
}
if ($req_doc_filter > 0) {
    $req_sql .= " AND dr.document_type_id = ?";
    $req_params[] = $req_doc_filter;
    $req_types .= "i";
}
if ($req_name_filter !== '') {
    $req_sql .= " AND u.full_name LIKE ?";
    $req_params[] = '%' . $req_name_filter . '%';
    $req_types .= "s";
}
if ($req_sid_filter !== '') {
    $req_sql .= " AND u.student_id LIKE ?";
    $req_params[] = '%' . $req_sid_filter . '%';
    $req_types .= "s";
}
if ($req_year_filter !== '') {
    $req_sql .= " AND u.year_level = ?";
    $req_params[] = $req_year_filter;
    $req_types .= "s";
}
$req_sql .= " ORDER BY dr.requested_at DESC";

$stmt = $conn->prepare($req_sql);
$stmt->bind_param($req_types, ...$req_params);
$stmt->execute();
$requests_report = $stmt->get_result();
$stmt->close();

$page_title = "Request Reports";
include __DIR__ . '/../includes/header.php';
?>

<style>
@media print {
    .sidebar, .navbar, .no-print, .btn, form {
        display: none !important;
    }
    .main-content, .content-wrapper, .container-fluid {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    .print-header {
        display: block !important;
    }
}
.print-header {
    display: none;
}
</style>

<div class="container-fluid py-3">
    <div class="print-header text-center mb-4">
        <h5 class="mb-0 fw-bold">Cebu Technological University – Daanbantayan Campus</h5>
        <p class="mb-0 text-muted">Office of the Registrar — Document Requests Report</p>
        <small class="text-muted">Period: <?php echo htmlspecialchars($start_date); ?> to <?php echo htmlspecialchars($end_date); ?></small>
        <hr>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-printer me-2"></i>Document Request Reports</h4>
            <p class="text-muted small mb-0">Filter and print student document request records</p>
        </div>
        <button onclick="window.print();" class="btn btn-outline-secondary btn-sm px-3">
            <i class="bi bi-printer me-1"></i>Print Report
        </button>
    </div>

    <div class="card shadow-sm mb-4 no-print">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Start Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($start_date); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">End Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($end_date); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Document Type</label>
                    <select name="doc_type_id" class="form-select form-select-sm">
                        <option value="0">All Documents</option>
                        <?php if ($doc_types_list): while ($dt = $doc_types_list->fetch_assoc()): ?>
                            <option value="<?php echo (int)$dt['id']; ?>" <?php echo $req_doc_filter === (int)$dt['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dt['document_name']); ?>
                            </option>
                        <?php endwhile; endif; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Status</label>
                    <select name="req_status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <?php foreach (['Pending', 'Processing', 'Approved', 'Ready for Pickup', 'Completed', 'Rejected', 'Cancelled'] as $st): ?>
                            <option value="<?php echo $st; ?>" <?php echo $req_status_filter === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Year Level</label>
                    <select name="year_level" class="form-select form-select-sm">
                        <option value="">All Year Levels</option>
                        <?php foreach (['1st Year', '2nd Year', '3rd Year', '4th Year', '5th Year', 'Graduate', 'Irregular'] as $yl): ?>
                            <option value="<?php echo $yl; ?>" <?php echo $req_year_filter === $yl ? 'selected' : ''; ?>><?php echo $yl; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Student Name</label>
                    <input type="text" name="student_name" class="form-control form-control-sm" placeholder="Search name..." value="<?php echo htmlspecialchars($req_name_filter); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Student ID</label>
                    <input type="text" name="student_id" class="form-control form-control-sm" placeholder="7-digit ID..." value="<?php echo htmlspecialchars($req_sid_filter); ?>">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="reports.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Tracking #</th>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Program</th>
                        <th>Year Level</th>
                        <th>Document</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th>Requested At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($requests_report && $requests_report->num_rows > 0): ?>
                        <?php while ($row = $requests_report->fetch_assoc()): ?>
                            <tr>
                                <td class="fw-semibold"><?php echo htmlspecialchars($row['tracking_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['student_id'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['program'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['year_level'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['document_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['purpose']); ?></td>
                                <td>
                                    <?php if ((int)$row['is_cancelled'] === 1): ?>
                                        <span class="badge bg-secondary">Cancelled</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary"><?php echo htmlspecialchars($row['status']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y h:i A', strtotime($row['requested_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">No document requests found for the selected filters.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
