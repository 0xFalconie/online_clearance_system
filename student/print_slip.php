<?php
include '../includes/auth_student.php';
include '../config/db.php';
include '../includes/functions.php';

$request_id = intval($_GET['id'] ?? 0);
$student_id = $_SESSION['user_id'];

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
    WHERE cr.id = '$request_id' AND cr.student_id = '$student_id'
    LIMIT 1
");

if (!$request_query || mysqli_num_rows($request_query) === 0) {
    die("Clearance request not found.");
}

$request = mysqli_fetch_assoc($request_query);

if ($request['overall_status'] !== 'cleared') {
    die("You are not yet eligible to print the final clearance slip.");
}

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Final Clearance Slip</title>
    <link href="/online_clearance_system/assets/css/style.css" rel="stylesheet">
    <style>
        body {
            background: #fff;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            padding: 30px;
        }

        .print-container {
            max-width: 900px;
            margin: 0 auto;
            border: 2px solid #000;
            padding: 30px;
        }

        .text-center {
            text-align: center;
        }

        .slip-title {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .sub-title {
            font-size: 16px;
            margin-bottom: 25px;
        }

        .info-table,
        .status-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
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

        .signature-box {
            margin-top: 50px;
            display: flex;
            justify-content: space-between;
        }

        .signature-item {
            width: 30%;
            text-align: center;
        }

        .signature-line {
            border-top: 1px solid #000;
            margin-top: 50px;
            padding-top: 8px;
        }

        .print-btn {
            margin-bottom: 20px;
        }

        @media print {
            .print-btn {
                display: none;
            }

            body {
                padding: 0;
            }

            .print-container {
                border: none;
                padding: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="print-btn text-center">
        <button onclick="window.print()" class="btn btn-dark">Print Slip</button>
    </div>

    <div class="print-container">
        <div class="text-center">
            <div class="slip-title">PLATEAU STATE UNIVERSITY BOKKOS</div>
            <div class="sub-title">FINAL ONLINE CLEARANCE SLIP FOR GRADUATING STUDENT</div>
        </div>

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

        <table class="status-table">
            <thead>
                <tr>
                    <th>S/N</th>
                    <th>Unit</th>
                    <th>Status</th>
                    <th>Officer</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?php $sn = 1; ?>
                <?php while ($row = mysqli_fetch_assoc($approvals)): ?>
                    <tr>
                        <td><?php echo $sn++; ?></td>
                        <td><?php echo htmlspecialchars($row['unit_name']); ?></td>
                        <td><?php echo strtoupper(htmlspecialchars($row['status'])); ?></td>
                        <td><?php echo !empty($row['officer_name']) ? htmlspecialchars($row['officer_name']) : 'N/A'; ?></td>
                        <td><?php echo !empty($row['remarks']) ? htmlspecialchars($row['remarks']) : 'No remarks'; ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="signature-box">
            <div class="signature-item">
                <div class="signature-line">Student Signature</div>
            </div>
            <div class="signature-item">
                <div class="signature-line">Admin Signature</div>
            </div>
            <div class="signature-item">
                <div class="signature-line">Date</div>
            </div>
        </div>
    </div>
</body>
</html>