<?php
include '../includes/auth_admin.php';
include '../config/db.php';
include '../includes/functions.php';

$request_id = intval($_GET['id'] ?? 0);

if ($request_id <= 0) {
    die("Invalid clearance request.");
}

$request_query = mysqli_query($conn, "
    SELECT
        cr.*,
        u.full_name,
        u.email,
        u.matric_no,
        u.faculty,
        u.department,
        u.programme,
        u.graduating_level
    FROM clearance_requests cr
    JOIN users u ON cr.student_id = u.id
    WHERE cr.id = '$request_id'
    LIMIT 1
");

if (!$request_query || mysqli_num_rows($request_query) === 0) {
    die("Clearance request not found.");
}

$request = mysqli_fetch_assoc($request_query);

$approvals = mysqli_query($conn, "
    SELECT
        ca.*,
        cu.unit_name,
        officer.full_name AS officer_name
    FROM clearance_approvals ca
    JOIN clearance_units cu ON ca.unit_id = cu.id
    LEFT JOIN users officer ON ca.officer_id = officer.id
    WHERE ca.clearance_request_id = '$request_id'
    ORDER BY cu.unit_name ASC
");

$total_units = 0;
$approved_units = 0;
$pending_units = 0;
$rejected_units = 0;

$rows = [];
while ($row = mysqli_fetch_assoc($approvals)) {
    $rows[] = $row;
    $total_units++;

    if ($row['status'] === 'approved') {
        $approved_units++;
    } elseif ($row['status'] === 'rejected') {
        $rejected_units++;
    } else {
        $pending_units++;
    }
}

$progress = $total_units > 0 ? round(($approved_units / $total_units) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clearance Report</title>
    <style>
        body {
            background: #fff;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            padding: 30px;
        }

        .report-container {
            max-width: 1000px;
            margin: 0 auto;
            border: 2px solid #000;
            padding: 30px;
        }

        .text-center {
            text-align: center;
        }

        .title {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .subtitle {
            font-size: 16px;
            margin-bottom: 25px;
        }

        .section-title {
            font-size: 18px;
            font-weight: bold;
            margin: 25px 0 10px;
        }

        .info-table,
        .status-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .info-table td,
        .status-table th,
        .status-table td {
            border: 1px solid #000;
            padding: 10px;
        }

        .status-table th {
            background: #f2f2f2;
        }

        .summary-box {
            display: flex;
            gap: 20px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .summary-item {
            border: 1px solid #000;
            padding: 15px;
            min-width: 180px;
            flex: 1;
        }

        .print-btn {
            margin-bottom: 20px;
            text-align: center;
        }

        button {
            padding: 10px 18px;
            border: none;
            background: #111;
            color: #fff;
            cursor: pointer;
        }

        @media print {
            .print-btn {
                display: none;
            }

            body {
                padding: 0;
            }

            .report-container {
                border: none;
                padding: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="print-btn">
        <button onclick="window.print()">Print Report</button>
    </div>

    <div class="report-container">
        <div class="text-center">
            <div class="title">ONLINE CLEARANCE SYSTEM</div>
            <div class="subtitle">ADMIN CLEARANCE REPORT</div>
        </div>

        <div class="section-title">Student Information</div>
        <table class="info-table">
            <tr>
                <td><strong>Full Name</strong></td>
                <td><?php echo htmlspecialchars($request['full_name']); ?></td>
                <td><strong>Matric Number</strong></td>
                <td><?php echo htmlspecialchars($request['matric_no']); ?></td>
            </tr>
            <tr>
                <td><strong>Email</strong></td>
                <td><?php echo htmlspecialchars($request['email']); ?></td>
                <td><strong>Faculty</strong></td>
                <td><?php echo htmlspecialchars($request['faculty']); ?></td>
            </tr>
            <tr>
                <td><strong>Department</strong></td>
                <td><?php echo htmlspecialchars($request['department']); ?></td>
                <td><strong>Programme</strong></td>
                <td><?php echo htmlspecialchars($request['programme']); ?></td>
            </tr>
            <tr>
                <td><strong>Graduating Level</strong></td>
                <td><?php echo htmlspecialchars($request['graduating_level']); ?></td>
                <td><strong>Graduation Session</strong></td>
                <td><?php echo htmlspecialchars($request['graduation_session']); ?></td>
            </tr>
            <tr>
                <td><strong>Overall Status</strong></td>
                <td colspan="3"><?php echo strtoupper(htmlspecialchars($request['overall_status'])); ?></td>
            </tr>
        </table>

        <div class="summary-box">
            <div class="summary-item"><strong>Approved Units:</strong><br><?php echo $approved_units; ?></div>
            <div class="summary-item"><strong>Pending Units:</strong><br><?php echo $pending_units; ?></div>
            <div class="summary-item"><strong>Rejected Units:</strong><br><?php echo $rejected_units; ?></div>
            <div class="summary-item"><strong>Progress:</strong><br><?php echo $progress; ?>%</div>
        </div>

        <div class="section-title">Unit Clearance Breakdown</div>
        <table class="status-table">
            <thead>
                <tr>
                    <th>S/N</th>
                    <th>Unit</th>
                    <th>Status</th>
                    <th>Officer</th>
                    <th>Remarks</th>
                    <th>Updated At</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($rows)): ?>
                    <?php $sn = 1; ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?php echo $sn++; ?></td>
                            <td><?php echo htmlspecialchars($row['unit_name']); ?></td>
                            <td><?php echo strtoupper(htmlspecialchars($row['status'])); ?></td>
                            <td><?php echo !empty($row['officer_name']) ? htmlspecialchars($row['officer_name']) : 'N/A'; ?></td>
                            <td><?php echo !empty($row['remarks']) ? htmlspecialchars($row['remarks']) : 'No remarks'; ?></td>
                            <td><?php echo date('d M Y, h:i A', strtotime($row['updated_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">No unit approval data found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>