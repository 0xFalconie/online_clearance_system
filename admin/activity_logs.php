<?php
include '../includes/auth_admin.php';
include '../config/db.php';
include '../includes/functions.php';
include '../includes/header.php';

$logs = mysqli_query($conn, "
    SELECT al.*, u.full_name, u.role
    FROM activity_logs al
    LEFT JOIN users u ON al.user_id = u.id
    ORDER BY al.created_at DESC
    LIMIT 200
");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Activity Logs</h2>
        <p class="text-muted mb-0">Track system activities and user actions</p>
    </div>
</div>

<?php display_message(); ?>

<div class="card shadow-sm border-0 rounded-4">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>S/N</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Action</th>
                        <th>Date/Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($logs && mysqli_num_rows($logs) > 0): ?>
                        <?php $sn = 1; ?>
                        <?php while ($row = mysqli_fetch_assoc($logs)): ?>
                            <tr>
                                <td><?php echo $sn++; ?></td>
                                <td>
                                    <?php echo !empty($row['full_name']) ? htmlspecialchars($row['full_name']) : 'System/Deleted User'; ?>
                                </td>
                                <td class="text-capitalize">
                                    <?php echo !empty($row['role']) ? htmlspecialchars($row['role']) : '-'; ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['action']); ?></td>
                                <td><?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">No activity logs found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>