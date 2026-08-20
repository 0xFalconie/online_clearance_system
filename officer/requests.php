<?php
include '../includes/auth_officer.php';
include '../config/db.php';
include '../includes/functions.php';
include '../includes/header.php';

$unit_name = mysqli_real_escape_string($conn, $_SESSION['department_unit']);

$unit_query = mysqli_query($conn, "SELECT id FROM clearance_units WHERE unit_name = '$unit_name' LIMIT 1");
$unit = mysqli_fetch_assoc($unit_query);
$unit_id = $unit['id'] ?? 0;

$filter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

$where_clauses = [];
$where_clauses[] = "ca.unit_id = '$unit_id'";

if (in_array($filter, ['pending', 'approved', 'rejected'])) {
    $filter_safe = mysqli_real_escape_string($conn, $filter);
    $where_clauses[] = "ca.status = '$filter_safe'";
}

if (!empty($search)) {
    $search_safe = mysqli_real_escape_string($conn, $search);
    $where_clauses[] = "(
        u.full_name LIKE '%$search_safe%' OR
        u.matric_no LIKE '%$search_safe%' OR
        u.department LIKE '%$search_safe%' OR
        u.programme LIKE '%$search_safe%'
    )";
}

$where_sql = implode(" AND ", $where_clauses);

$requests = mysqli_query($conn, "
    SELECT
        ca.id AS approval_id,
        ca.status,
        ca.remarks,
        ca.updated_at,
        cr.id AS request_id,
        cr.graduation_session,
        cr.overall_status,
        u.full_name,
        u.email,
        u.matric_no,
        u.faculty,
        u.department,
        u.programme,
        u.graduating_level
    FROM clearance_approvals ca
    JOIN clearance_requests cr ON ca.clearance_request_id = cr.id
    JOIN users u ON cr.student_id = u.id
    WHERE $where_sql
    ORDER BY ca.updated_at DESC
");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Clearance Requests</h2>
        <p class="text-muted mb-0"><?php echo htmlspecialchars($_SESSION['department_unit']); ?> Unit</p>
    </div>
</div>

<?php display_message(); ?>

<div class="card shadow-sm border-0 rounded-4 mb-4">
    <div class="card-body p-3">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control"
                       placeholder="Search by name, matric no, department..."
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="pending" <?php echo $filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="rejected" <?php echo $filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                </select>
            </div>

            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Apply Filter</button>
                <a href="requests.php" class="btn btn-outline-dark">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0 rounded-4">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>S/N</th>
                        <th>Student</th>
                        <th>Matric No</th>
                        <th>Department</th>
                        <th>Programme</th>
                        <th>Grad. Level</th>
                        <th>Unit Status</th>
                        <th>Overall</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($requests && mysqli_num_rows($requests) > 0): ?>
                        <?php $sn = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($requests)): ?>
                            <tr>
                                <td><?php echo $sn++; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($row['full_name']); ?></strong><br>
                                    <small class="text-muted"><?php echo htmlspecialchars($row['email']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($row['matric_no']); ?></td>
                                <td><?php echo htmlspecialchars($row['department']); ?></td>
                                <td><?php echo htmlspecialchars($row['programme']); ?></td>
                                <td><?php echo htmlspecialchars($row['graduating_level']); ?></td>
                                <td>
                                    <?php
                                    $badge = 'secondary';
                                    if ($row['status'] == 'approved') $badge = 'success';
                                    elseif ($row['status'] == 'rejected') $badge = 'danger';
                                    elseif ($row['status'] == 'pending') $badge = 'warning';
                                    ?>
                                    <span class="badge bg-<?php echo $badge; ?>">
                                        <?php echo strtoupper($row['status']); ?>
                                    </span>
                                </td>
                                <td class="text-capitalize">
                                    <?php echo str_replace('_', ' ', htmlspecialchars($row['overall_status'])); ?>
                                </td>
                                <td>
                                <a href="verify_requirements.php?id=<?php echo $row['approval_id']; ?>" class="btn btn-sm btn-primary">
                                    Review
                                </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted">No matching clearance requests found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>