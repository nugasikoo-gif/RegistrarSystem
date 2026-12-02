<?php
/**
 * Shared Released Documents Log View (includes/released_documents_view.php)
 * Included by staff/released_documents.php and admin/released_documents.php.
 */

if (!defined('RELEASED_DOCS_ACCESS')) {
    exit('Direct access denied.');
}

require_once __DIR__ . '/academic_programs.php';

$start_date  = trim($_GET['start_date'] ?? date('Y-m-01'));
$end_date    = trim($_GET['end_date'] ?? date('Y-m-d'));
$doc_filter  = (int)($_GET['doc_type_id'] ?? 0);
$prog_filter = trim($_GET['program'] ?? '');
$dept_filter = trim($_GET['department'] ?? '');
$search      = trim($_GET['search'] ?? '');

$doc_types_list = $conn->query("SELECT id, document_name FROM document_types ORDER BY document_name ASC");
$all_programs    = getAllSystemPrograms($conn);
$all_departments = getAllSystemDepartments($conn);

$sql = "
    SELECT dr.id, dr.tracking_number, dr.requested_at, dr.released_at, dr.updated_at,
           u.full_name AS student_name, u.student_id, u.department, u.program, u.year_level,
           dt.document_name,
           COALESCE(rel.full_name, '—') AS released_by_name
    FROM document_requests dr
    JOIN users u ON dr.user_id = u.id
    JOIN document_types dt ON dr.document_type_id = dt.id
    LEFT JOIN users rel ON dr.released_by = rel.id
    WHERE dr.status = 'Completed'
      AND dr.is_cancelled = 0
      AND DATE(COALESCE(dr.released_at, dr.updated_at)) BETWEEN ? AND ?
";
$params = [$start_date, $end_date];
$types  = "ss";

if ($doc_filter > 0) {
    $sql .= " AND dr.document_type_id = ?";
    $params[] = $doc_filter;
    $types .= "i";
}
if ($prog_filter !== '') {
    $sql .= " AND u.program = ?";
    $params[] = $prog_filter;
    $types .= "s";
}
if ($dept_filter !== '') {
    $sql .= " AND u.department = ?";
    $params[] = $dept_filter;
    $types .= "s";
}
if ($search !== '') {
    $sql .= " AND (u.full_name LIKE ? OR u.student_id LIKE ? OR dr.tracking_number LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}
$sql .= " ORDER BY COALESCE(dr.released_at, dr.updated_at) DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$released_docs = $stmt->get_result();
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
        <p class="mb-0">Office of the Registrar — <strong>Released Documents Log</strong></p>
        <small class="text-muted">Period: <?php echo htmlspecialchars($start_date); ?> to <?php echo htmlspecialchars($end_date); ?> | Generated: <?php echo date('M d, Y h:i A'); ?></small>
        <hr class="my-2">
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-box-seam me-2"></i>Released Documents Log</h4>
            <p class="text-muted small mb-0">Audit log of physically claimed and completed document requests</p>
        </div>
        <button onclick="window.print();" class="btn btn-outline-secondary btn-sm px-3">
            <i class="bi bi-printer me-1"></i>Print Report
        </button>
    </div>

    <div class="card shadow-sm mb-4 no-print">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">From Date</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($start_date); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">To Date</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($end_date); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Document Type</label>
                    <select name="doc_type_id" class="form-select form-select-sm">
                        <option value="0">All Documents</option>
                        <?php if ($doc_types_list): while ($dt = $doc_types_list->fetch_assoc()): ?>
                            <option value="<?php echo (int)$dt['id']; ?>" <?php echo $doc_filter === (int)$dt['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dt['document_name']); ?>
                            </option>
                        <?php endwhile; endif; ?>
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
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Name, ID, Tracking #" value="<?php echo htmlspecialchars($search); ?>">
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
                        <th>Tracking #</th>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Academic Program</th>
                        <th>Year Level</th>
                        <th>Document Type</th>
                        <th>Release Date &amp; Time</th>
                        <th>Released By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($released_docs && $released_docs->num_rows > 0): ?>
                        <?php while ($row = $released_docs->fetch_assoc()): ?>
                            <?php $rel_ts = $row['released_at'] ?? $row['updated_at']; ?>
                            <tr>
                                <td class="fw-semibold"><?php echo htmlspecialchars($row['tracking_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['student_id'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['program'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['year_level'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($row['document_name']); ?></td>
                                <td><?php echo $rel_ts ? date('M d, Y h:i A', strtotime($rel_ts)) : '—'; ?></td>
                                <td><?php echo htmlspecialchars($row['released_by_name']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No released documents found for the selected filters.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
