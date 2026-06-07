<?php
session_start();
include('dbconnect.php');

$type = $_GET['type'] ?? '';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$pdf = $_GET['pdf'] ?? 0;

// Return JSON if not PDF request
if (!$pdf) {
    header('Content-Type: application/json');
}

$where = "";
$params = [];
$types = "";

if ($from && $to) {
    $where = "WHERE a.date BETWEEN ? AND ?";
    $params = [$from, $to];
    $types = "ss";
} elseif ($from) {
    $where = "WHERE a.date >= ?";
    $params = [$from];
    $types = "s";
} elseif ($to) {
    $where = "WHERE a.date <= ?";
    $params = [$to];
    $types = "s";
}

$data = [];

switch ($type) {
    case 'daily_patients':
        $sql = "SELECT DATE(a.date) as Date, COUNT(*) as 'Total Appointments',
                       SUM(CASE WHEN a.status='completed' THEN 1 ELSE 0 END) as Completed,
                       SUM(CASE WHEN a.status='no-show' THEN 1 ELSE 0 END) as 'No Show'
                FROM appointment a $where GROUP BY DATE(a.date) ORDER BY Date DESC";
        break;

    case 'monthly_revenue':
        $sql = "SELECT DATE_FORMAT(a.date, '%Y-%m') as Month, COUNT(*) as Appointments,
                       COALESCE(SUM(p.paid_amount),0) as Revenue
                FROM appointment a 
                LEFT JOIN payments p ON a.id = p.id $where
                GROUP BY Month ORDER BY Month DESC";
        break;

    case 'doctor_load':
        $sql = "SELECT d.doc_name as Doctor, d.specialization as Specialty,
                       COUNT(*) as 'Total Patients'
                FROM appointment a 
                JOIN doctors d ON a.doctor_id = d.id $where
                GROUP BY d.id ORDER BY `Total Patients` DESC";
        break;

    case 'popular_services':
        $sql = "SELECT s.name as Service, COUNT(*) as Bookings
                FROM appointment a 
                JOIN services s ON a.brief_concern LIKE CONCAT('%', s.name, '%') $where
                GROUP BY s.serviceId ORDER BY Bookings DESC LIMIT 10";
        break;

    case 'pending_payments':
        $sql = "SELECT a.id, p.fullname as Patient, d.doc_name as Doctor,
                       a.date, a.fees as Fee, COALESCE(pay.paid_amount,0) as Paid,
                       (a.fees - COALESCE(pay.paid_amount,0)) as Pending
                FROM appointment a
                JOIN patients p ON a.patient_id = p.patientId
                JOIN doctors d ON a.doctor_id = d.id
                LEFT JOIN payments pay ON a.id = pay.id
                WHERE (a.fees - COALESCE(pay.paid_amount,0)) > 0 
                ORDER BY Pending DESC";
        if ($where) {
            $sql = str_replace('WHERE', $where . ' AND', $sql);
        }
        break;

    case 'patient_demographics':
        $sql = "SELECT 
                   CASE 
                     WHEN TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE()) < 18 THEN 'Child'
                     WHEN TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE()) < 40 THEN 'Young Adult'
                     WHEN TIMESTAMPDIFF(YEAR, p.date_of_birth, CURDATE()) < 60 THEN 'Adult'
                     ELSE 'Senior'
                   END as 'Age Group',
                   p.gender as Gender, COUNT(*) as Patients
                FROM patients p 
                JOIN appointment a ON p.patientId = a.patient_id $where
                GROUP BY `Age Group`, Gender";
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Invalid report']);
        exit;
}

$stmt = $conn->prepare($sql);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) $data[] = $row;

// If PDF requested, generate printable HTML
if ($pdf && !empty($data)) {
    $reportTitle = ucwords(str_replace('_', ' ', $type));
    $dateRange = '';
    if ($from && $to) {
        $dateRange = "From: $from To: $to";
    } elseif ($from) {
        $dateRange = "From: $from";
    } elseif ($to) {
        $dateRange = "Up to: $to";
    }
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Medicare Plus - <?php echo $reportTitle; ?></title>
        <style>
            @media print {
                body { margin: 0; }
                .no-print { display: none; }
            }
            body {
                font-family: 'Helvetica', 'Arial', sans-serif;
                margin: 20px;
                color: #333;
            }
            .header {
                text-align: center;
                margin-bottom: 30px;
                border-bottom: 3px solid #0076ba;
                padding-bottom: 20px;
            }
            .header h1 {
                color: #0076ba;
                margin: 0;
                font-size: 28px;
            }
            .header h2 {
                color: #666;
                margin: 10px 0 0 0;
                font-size: 18px;
                font-weight: normal;
            }
            .date-info {
                text-align: center;
                color: #666;
                margin-bottom: 20px;
                font-size: 14px;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 20px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            th {
                background: #0076ba;
                color: white;
                padding: 12px;
                text-align: left;
                font-weight: 600;
                font-size: 14px;
            }
            td {
                padding: 10px 12px;
                border-bottom: 1px solid #e0e0e0;
                font-size: 13px;
            }
            tr:nth-child(even) {
                background: #f8f9fa;
            }
            tr:hover {
                background: #e3f2fd;
            }
            .footer {
                margin-top: 40px;
                text-align: center;
                color: #999;
                font-size: 12px;
                padding-top: 20px;
                border-top: 1px solid #ddd;
            }
            .print-btn {
                background: #0076ba;
                color: white;
                padding: 12px 30px;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-size: 16px;
                margin: 20px auto;
                display: block;
            }
            .print-btn:hover {
                background: #005a8c;
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Medicare Plus Health Care Provider</h1>
            <h2><?php echo $reportTitle; ?> Report</h2>
        </div>
        
        <div class="date-info">
            <?php if ($dateRange): ?>
                <strong>Report Period:</strong> <?php echo $dateRange; ?><br>
            <?php endif; ?>
            <strong>Generated:</strong> <?php echo date('F d, Y - h:i A'); ?>
        </div>

        <button class="print-btn no-print" onclick="window.print()">
            Print / Save as PDF
        </button>

        <table>
            <thead>
                <tr>
                    <?php foreach (array_keys($data[0]) as $header): ?>
                        <th><?php echo htmlspecialchars($header); ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $row): ?>
                    <tr>
                        <?php foreach ($row as $value): ?>
                            <td><?php echo htmlspecialchars($value ?? '-'); ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="footer">
            <p>© <?php echo date('Y'); ?> Medicare Plus Health Care Provider. All Rights Reserved.</p>
            <p>This is a system-generated report. For inquiries, contact: MedicarePlus@gmail.com</p>
        </div>

        <script>
            // Auto-open print dialog
            // window.onload = function() { window.print(); }
        </script>
    </body>
    </html>
    <?php
    exit;
}

// Return JSON for normal requests
echo json_encode(['success' => true, 'data' => $data]);
?>