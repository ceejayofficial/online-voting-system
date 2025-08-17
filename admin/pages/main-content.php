<?php
require_once __DIR__ . '/../admin-session-auth.php';
require_once __DIR__ . '/../../db_connect_file.php';

try {
    // Total Voters & Total Votes
    $totalVoters = (int)$pdo->query("SELECT COUNT(*) FROM voters")->fetchColumn();
    $totalVotes = (int)$pdo->query("SELECT COUNT(*) FROM votes")->fetchColumn();

    // Fetch all votes to count per candidate
    $stmt = $pdo->query("SELECT voter_id, candidate_id, position FROM votes");
    $votesData = [];
    $positionsData = [];

    while ($vote = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $table = preg_replace('/[^a-zA-Z0-9_]/','',$vote['position']); // sanitize table name
        $candId = (int)$vote['candidate_id'];

        // Count candidates per table (position)
        if (!isset($positionsData[$table])) {
            $candStmt = $pdo->query("SELECT COUNT(*) FROM `$table`");
            $positionsData[$table] = (int)$candStmt->fetchColumn();
        }

        // Count votes per candidate
        $candStmt = $pdo->prepare("SELECT full_name FROM `$table` WHERE id = ? LIMIT 1");
        $candStmt->execute([$candId]);
        $cand = $candStmt->fetch(PDO::FETCH_ASSOC);
        if ($cand) {
            $name = $cand['full_name'];
            $votesData[$name] = ($votesData[$name] ?? 0) + 1;
        }
    }

    $candidateLabels = array_keys($votesData);
    $candidateVotes = array_values($votesData);

} catch (PDOException $e) {
    die("Error fetching analytics data: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Voting Dashboard - Analytics</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50 min-h-screen">

<main class="pt-20 px-6 pb-6">

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-6">
        <div class="bg-white border border-gray-200 shadow rounded-lg p-8 flex flex-col items-center justify-center min-h-[160px]">
            <h3 class="text-lg font-semibold"> Voters</h3>
            <p class="text-3xl md:text-4xl font-bold text-blue-500 mt-3"><?= $totalVoters ?></p>
        </div>
        <div class="bg-white border border-gray-200 shadow rounded-lg p-8 flex flex-col items-center justify-center min-h-[160px]">
            <h3 class="text-lg font-semibold"> Votes</h3>
            <p class="text-3xl md:text-4xl font-bold text-yellow-500 mt-3"><?= $totalVotes ?></p>
        </div>
        <div class="bg-white border border-gray-200 shadow rounded-lg p-8 flex flex-col items-center justify-center min-h-[160px]">
            <h3 class="text-lg font-semibold">Voted For</h3>
            <p class="text-3xl md:text-4xl font-bold text-indigo-500 mt-3"><?= count($candidateLabels) ?></p>
        </div>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div class="bg-white border border-gray-200 shadow rounded-lg p-4 flex flex-col items-center justify-center">
            <h3 class="text-base font-medium mb-2 text-center">Votes per Candidate</h3>
            <canvas id="votesCandidateChart" class="w-full" style="max-height:200px;"></canvas>
        </div>

        <div class="bg-white border border-gray-200 shadow rounded-lg p-4 flex flex-col items-center justify-center">
            <h3 class="text-base font-medium mb-2 text-center">Total Votes Distribution</h3>
            <canvas id="totalVotesChart" class="w-full" style="max-height:200px;"></canvas>
        </div>
    </div>

<!-- Positions / Candidates per Table Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-6">
    <?php foreach($positionsData as $position => $count): ?>
    <div class="bg-white border border-gray-200 shadow rounded-lg p-8 flex flex-col items-center justify-center min-h-[160px]">
        <h3 class="text-lg font-semibold"><?= ucfirst($position) ?></h3>
        <p class="text-3xl md:text-4xl font-bold text-purple-500 mt-3"><?= $count ?></p>
    </div>
    <?php endforeach; ?>
</div>


</main>

<script>
// Votes per Candidate Chart
new Chart(document.getElementById('votesCandidateChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($candidateLabels) ?>,
        datasets: [{
            label: 'Votes',
            data: <?= json_encode($candidateVotes) ?>,
            backgroundColor: [
                '#3B82F6','#F97316','#10B981','#F59E0B','#8B5CF6','#EF4444','#0EA5E9'
            ]
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 10 } } }
    }
});

// Total Votes vs Remaining
new Chart(document.getElementById('totalVotesChart'), {
    type: 'doughnut',
    data: {
        labels: ['Votes Cast', 'Remaining Votes'],
        datasets: [{
            data: [<?= $totalVotes ?>, <?= max(0,$totalVoters-$totalVotes) ?>],
            backgroundColor: ['#FBBF24','#E5E7EB']
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 10 } } }
    }
});
</script>

</body>
</html>
