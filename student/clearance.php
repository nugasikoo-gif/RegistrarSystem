<?php
/**
 * Student - Clearance Request & Cancellation (student/clearance.php)
 *
 * Allows students to submit registrar clearance requests, view their
 * clearance request history, and cancel Pending requests.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireRole('student');

$user_id = (int)$_SESSION['user_id'];
$success_msg = '';
$error_msg   = '';

// Fetch student's academic profile
$stmt = $conn->prepare("SELECT full_name, student_id, department, program FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student_profile = $stmt->get_result()->fetch_assoc();
$stmt->close();

$profile_program    = trim($student_profile['program'] ?? '');
$profile_department = trim($student_profile['department'] ?? '');

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'submit_clearance') {
        $academic_year      = trim($_POST['academic_year'] ?? '');
        $semester           = trim($_POST['semester'] ?? '');
        $degree_program     = $profile_program !== '' ? $profile_program : trim($_POST['degree_program'] ?? '');
        $college_department = $profile_department !== '' ? $profile_department : trim($_POST['college_department'] ?? '');
        $purpose            = trim($_POST['purpose'] ?? '');

        $valid_ays  = ['2024-2025', '2025-2026', '2026-2027'];
        $valid_sems = ['1st Semester', '2nd Semester', 'Summer'];

        if (!in_array($academic_year, $valid_ays, true)) {
            $error_msg = 'Please select a valid Academic Year.';
        } elseif (!in_array($semester, $valid_sems, true)) {
            $error_msg = 'Please select a valid Semester.';
        } elseif ($degree_program === '' || $college_department === '') {
            $error_msg = 'Degree Program and College/Department are required. Please update your student profile if missing.';
        } elseif (mb_strlen($purpose) < 5 || mb_strlen($purpose) > 500) {
            $error_msg = 'Purpose must be between 5 and 500 characters.';
        } else {
            $ins = $conn->prepare("
                INSERT INTO clearance_requests (user_id, academic_year, semester, degree_program, college_department, purpose, status)
                VALUES (?, ?, ?, ?, ?, ?, 'Pending')
            ");
            $ins->bind_param("isssss", $user_id, $academic_year, $semester, $degree_program, $college_department, $purpose);
            if ($ins->execute()) {
                $success_msg = 'Clearance request submitted successfully.';
            } else {
                $error_msg = 'Failed to submit clearance request. Please try again.';
            }
            $ins->close();
        }
    } elseif ($action === 'cancel_clearance') {
        $request_id = (int)($_POST['request_id'] ?? 0);
        if ($request_id > 0) {
            $upd = $conn->prepare("
                UPDATE clearance_requests
                SET is_cancelled = 1, cancelled_at = NOW()
                WHERE id = ? AND user_id = ? AND status = 'Pending' AND is_cancelled = 0
            ");
            $upd->bind_param("ii", $request_id, $user_id);
            $upd->execute();
            if ($upd->affected_rows > 0) {
                $success_msg = 'Clearance request has been cancelled.';
            } else {
                $error_msg = 'Unable to cancel request. Only Pending requests that are not yet cancelled can be cancelled.';
            }
            $upd->close();
        } else {
            $error_msg = 'Invalid clearance request.';
        }
    }
}

// Fetch student's clearance request history
$hist = $conn->prepare("
    SELECT id, academic_year, semester, degree_program, college_department, purpose,
           status, is_cancelled, cancelled_at, remarks, created_at
    FROM clearance_requests
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$hist->bind_param("i", $user_id);
$hist->execute();
$clearance_history = $hist->get_result();
$hist->close();

$page_title = "Clearance Requests";
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-patch-check me-2"></i>Clearance Requests</h4>
            <p class="text-muted small mb-0">Submit and track your registrar clearance requests</p>
        </div>
        <button type="button" class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#clearanceModal">
            <i class="bi bi-plus-circle me-1"></i>Request Clearance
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

    <div class="card shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-semibold">My Clearance Request Log</span>
            <a href="clearance.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</a>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Request Date</th>
                        <th>Academic Year</th>
                        <th>Semester</th>
                        <th>Degree Program</th>
                        <th>College/Department</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th>Remarks</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($clearance_history && $clearance_history->num_rows > 0): ?>
                        <?php while ($row = $clearance_history->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($row['academic_year']); ?></td>
                                <td><?php echo htmlspecialchars($row['semester']); ?></td>
                                <td><?php echo htmlspecialchars($row['degree_program']); ?></td>
                                <td><?php echo htmlspecialchars($row['college_department']); ?></td>
                                <td><?php echo htmlspecialchars($row['purpose']); ?></td>
                                <td>
                                    <?php if ((int)$row['is_cancelled'] === 1): ?>
                                        <span class="badge bg-secondary">Cancelled</span>
                                        <?php if (!empty($row['cancelled_at'])): ?>
                                            <div class="text-muted" style="font-size:0.75rem;"><?php echo date('M d, Y', strtotime($row['cancelled_at'])); ?></div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php
                                        $badge = match ($row['status']) {
                                            'Pending' => 'bg-warning text-dark',
                                            'Processing' => 'bg-info text-dark',
                                            'Approved' => 'bg-primary',
                                            'Completed' => 'bg-success',
                                            'Rejected' => 'bg-danger',
                                            default => 'bg-secondary',
                                        };
                                        ?>
                                        <span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($row['status']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['remarks'] ?? '—'); ?></td>
                                <td>
                                    <?php if ($row['status'] === 'Pending' && (int)$row['is_cancelled'] === 0): ?>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to cancel this clearance request?');">
                                            <input type="hidden" name="action" value="cancel_clearance">
                                            <input type="hidden" name="request_id" value="<?php echo (int)$row['id']; ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Cancel</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">No clearance requests submitted yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Clearance Request Modal -->
<div class="modal fade" id="clearanceModal" tabindex="-1" aria-labelledby="clearanceModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="action" value="submit_clearance">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="clearanceModalLabel">Request Registrar Clearance</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Academic Year <span class="text-danger">*</span></label>
                    <select name="academic_year" class="form-select" required>
                        <option value="">-- Select Academic Year --</option>
                        <option value="2024-2025">2024-2025</option>
                        <option value="2025-2026" selected>2025-2026</option>
                        <option value="2026-2027">2026-2027</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Semester <span class="text-danger">*</span></label>
                    <select name="semester" class="form-select" required>
                        <option value="">-- Select Semester --</option>
                        <option value="1st Semester">1st Semester</option>
                        <option value="2nd Semester">2nd Semester</option>
                        <option value="Summer">Summer</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Degree Program <span class="text-danger">*</span></label>
                    <input type="text" name="degree_program" class="form-control"
                           value="<?php echo htmlspecialchars($profile_program); ?>"
                           <?php echo $profile_program !== '' ? 'readonly' : 'required'; ?>>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">College / Department <span class="text-danger">*</span></label>
                    <input type="text" name="college_department" class="form-control"
                           value="<?php echo htmlspecialchars($profile_department); ?>"
                           <?php echo $profile_department !== '' ? 'readonly' : 'required'; ?>>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Purpose <span class="text-danger">*</span></label>
                    <textarea name="purpose" class="form-control" rows="3" minlength="5" maxlength="500"
                              placeholder="Explain the reason for requesting clearance..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary">Submit Request</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
