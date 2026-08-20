<?php
include '../includes/auth_admin.php';
include '../config/db.php';
include '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['post_announcement'])) {
    $title = clean_input($_POST['title']);
    $content = trim($_POST['content']);
    $graduation_session = clean_input($_POST['graduation_session']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $admin_id = $_SESSION['user_id'];

    if (empty($title) || empty($content) || empty($graduation_session)) {
        set_message('danger', 'Title, content and graduation session are required.');
        redirect('announcements.php');
    }

    $title_safe = mysqli_real_escape_string($conn, $title);
    $content_safe = mysqli_real_escape_string($conn, $content);
    $session_safe = mysqli_real_escape_string($conn, $graduation_session);

    $insert = mysqli_query($conn, "
        INSERT INTO announcements (title, content, graduation_session, is_active, created_by)
        VALUES ('$title_safe', '$content_safe', '$session_safe', '$is_active', '$admin_id')
    ");

    if ($insert) {
        log_activity($conn, $admin_id, "Posted announcement for session $graduation_session");
        set_message('success', 'Announcement posted successfully.');
    } else {
        set_message('danger', 'Unable to post announcement.');
    }

    redirect('announcements.php');
}

if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    mysqli_query($conn, "UPDATE announcements SET is_active = IF(is_active = 1, 0, 1) WHERE id = '$id'");
    set_message('success', 'Announcement status updated.');
    redirect('announcements.php');
}

$announcements = mysqli_query($conn, "
    SELECT a.*, u.full_name AS admin_name
    FROM announcements a
    LEFT JOIN users u ON a.created_by = u.id
    ORDER BY a.created_at DESC
");

include '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Announcements</h2>
        <p class="text-muted mb-0">Post clearance notices to the landing page</p>
    </div>
</div>

<?php display_message(); ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Post Announcement</h5>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Graduation Session</label>
                        <input type="text" name="graduation_session" class="form-control" placeholder="e.g. 2025/2026" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Content</label>
                        <textarea name="content" class="form-control" rows="8" placeholder="You can type paragraphs or HTML like <ul><li>...</li></ul> for clean list display." required></textarea>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" checked>
                        <label class="form-check-label" for="is_active">Publish immediately</label>
                    </div>

                    <button type="submit" name="post_announcement" class="btn btn-primary w-100">Post Announcement</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Announcement History</h5>

                <?php if ($announcements && mysqli_num_rows($announcements) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($announcements)): ?>
                        <div class="border rounded-4 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($row['title']); ?></h6>
                                    <small class="text-muted">
                                        Session: <?php echo htmlspecialchars($row['graduation_session']); ?> |
                                        By: <?php echo htmlspecialchars($row['admin_name'] ?? 'Admin'); ?> |
                                        <?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?>
                                    </small>
                                </div>
                                <a href="?toggle=<?php echo $row['id']; ?>" class="btn btn-sm <?php echo $row['is_active'] ? 'btn-success' : 'btn-outline-secondary'; ?>">
                                    <?php echo $row['is_active'] ? 'Active' : 'Inactive'; ?>
                                </a>
                            </div>
                            <div class="announcement-content">
                                <?php echo $row['content']; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted mb-0">No announcements posted yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>