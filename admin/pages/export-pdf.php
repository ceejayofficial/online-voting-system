<?php
require_once __DIR__ . '/../admin-session-auth.php';
require_once __DIR__ . '/../../db_connect_file.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Dompdf\Dompdf;

// 🔹 Fetch results using your function
require_once __DIR__ . '/final-results-function.php'; // put your getFinalResults() here
$data = getFinalResults($pdo);

$currentYear   = date("Y");
$prevYear      = $currentYear - 1;
$electionPeriod = $prevYear . "/" . $currentYear;

// 🔹 Start output buffering (capture HTML)
ob_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Final Election Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; padding: 20px; }
        h1, h2, h3 { margin-bottom: 10px; }
        .header { display: flex; justify-content: space-between; align-items: center; }
        .logo { width: 80px; height: 80px; object-fit: contain; }
        .candidate { border: 1px solid #ccc; padding: 10px; margin-bottom: 8px; border-radius: 6px; }
        .progress { background: #eee; height: 8px; border-radius: 5px; margin-top: 5px; }
        .bar { background: #4f46e5; height: 8px; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <?php if (!empty($data['branding']['logo'])): ?>
                <img src="data:image/jpeg;base64,<?php echo $data['branding']['logo']; ?>" class="logo" />
            <?php endif; ?>
            <h1><?php echo htmlspecialchars($data['branding']['org_name'] ?? "Election Commission"); ?></h1>
        </div>
        <div>
            <h2><?php echo $electionPeriod; ?> Final Election Report</h2>
            <p><strong>Total Votes Cast:</strong> <?php echo $data['total_votes']; ?></p>
        </div>
    </div>

    <?php if (!empty($data['results'])): ?>
        <?php foreach ($data['results'] as $position => $candidates): ?>
            <h3><?php echo htmlspecialchars($position); ?></h3>
            <?php foreach ($candidates as $candidate): ?>
                <div class="candidate">
                    <p><strong><?php echo htmlspecialchars($candidate['full_name']); ?></strong></p>
                    <p><?php echo $candidate['votes']; ?> votes (<?php echo $candidate['percentage']; ?>%)</p>
                    <div class="progress">
                        <div class="bar" style="width:<?php echo $candidate['percentage']; ?>%"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No votes recorded for this election.</p>
    <?php endif; ?>
</body>
</html>

<?php
$html = ob_get_clean();

// 🔹 Create PDF
$dompdf = new Dompdf();
$dompdf->loadHtml($html);

// (Optional) Set paper size + orientation
$dompdf->setPaper('A4', 'portrait');

// Render and stream (download or inline)
$dompdf->render();
$dompdf->stream("Final-Election-Report.pdf", ["Attachment" => true]);
