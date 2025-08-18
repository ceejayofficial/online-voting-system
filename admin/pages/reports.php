<?php
require_once __DIR__ . '/../admin-session-auth.php';
require_once __DIR__ . '/../../db_connect_file.php';

function getFinalResults($pdo)
{
    $data = [
        'branding' => [],
        'results'  => [],
        'total_votes' => 0
    ];

    try {
        // 🔹 Branding (latest)
        $brandingStmt = $pdo->query("SELECT org_name, logo FROM branding ORDER BY id DESC LIMIT 1");
        $branding = $brandingStmt->fetch(PDO::FETCH_ASSOC);

        if ($branding) {
            $data['branding'] = [
                'org_name' => $branding['org_name'],
                'logo'     => !empty($branding['logo']) ? base64_encode($branding['logo']) : null
            ];
        }

        // 🔹 Total voters (registered)
        $totalVoters = $pdo->query("SELECT COUNT(*) FROM voters")->fetchColumn();

        // 🔹 Total votes cast
        $totalVotes = $pdo->query("SELECT COUNT(*) FROM votes")->fetchColumn();
        $data['total_votes'] = (int)$totalVotes;

        // 🔹 Votes grouped by position & candidate
        $votesStmt = $pdo->query("
            SELECT candidate_id, position, COUNT(*) AS vote_count 
            FROM votes 
            GROUP BY position, candidate_id 
            ORDER BY position, vote_count DESC
        ");
        $votesData = $votesStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($votesData as $vote) {
            $table = $vote['position'];
            $candidateId = $vote['candidate_id'];

            // Candidate info
            $stmt = $pdo->prepare("SELECT full_name, profile_pic FROM `$table` WHERE id = :id");
            $stmt->execute([':id' => $candidateId]);
            $candidateInfo = $stmt->fetch(PDO::FETCH_ASSOC);

            $percentage = $totalVotes > 0
                ? round(($vote['vote_count'] / $totalVotes) * 100, 2)
                : 0;

            $data['results'][$table][] = [
                'full_name'   => $candidateInfo['full_name'] ?? 'Unknown Candidate',
                'profile_pic' => !empty($candidateInfo['profile_pic'])
                    ? base64_encode($candidateInfo['profile_pic'])
                    : null,
                'votes'       => (int)$vote['vote_count'],
                'percentage'  => $percentage
            ];
        }
    } catch (PDOException $e) {
        $data['error'] = "Error generating report: " . $e->getMessage();
    }

    return $data;
}

$data = getFinalResults($pdo);

// 🔹 Election Period (auto updates each year)
$currentYear = date("Y");
$prevYear = $currentYear - 1;
$electionPeriod = $prevYear . "/" . $currentYear;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Final Election Report</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        function printReport() {
            window.print();
        }
    </script>
</head>

<body class="bg-gray-100 min-h-screen p-6">

    <div class="max-w-6xl mx-auto bg-white p-8">

        <!-- 🔹 Header: Branding + Title + Print -->
        <div class="flex items-center justify-between mb-6 mt-12">
            <div class="flex items-center gap-4">
                <?php if (!empty($data['branding']['logo'])): ?>
                    <img src="data:image/jpeg;base64,<?php echo $data['branding']['logo']; ?>"
                        alt="Organization Logo"
                        class="w-20 h-20 object-contain   " />
                <?php endif; ?>
                <h1 class="text-3xl font-bold text-gray-900">
                    <?php echo htmlspecialchars($data['branding']['org_name'] ?? "Election Commission"); ?>
                </h1>
            </div>
            <button onclick="printReport()"
                class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded 
                 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M6 7V4a1 1 0 011-1h10a1 1 0 011 1v3h1a3 3 0 013 3v5a1 1 0 01-1 1h-2v3a1 1 0 01-1 1H7a1 1 0 01-1-1v-3H4a1 1 0 01-1-1v-5a3 3 0 013-3h1zm2-2h8v2H8V5zm8 12H8v2h8v-2zm3-6a1 1 0 100 2 1 1 0 000-2zM6 10a1 1 0 000 2h12a1 1 0 100-2H6z" />
                </svg>
                
            </button>


        </div>

        <h2 class="text-2xl font-semibold mb-4 text-center text-gray-700">
            <?php echo $electionPeriod; ?> Final Election Report<br>
        </h2>

        <p class="text-center text-lg font-medium text-gray-800 mb-8">
            Total Votes Cast: <span class="font-bold text-indigo-700"><?php echo $data['total_votes']; ?></span>
        </p>

        <?php if (!empty($data['error'])): ?>
            <div class="px-4 py-3 border border-red-300 text-red-700 bg-red-50 rounded mb-6">
                <?php echo htmlspecialchars($data['error']); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($data['results'])): ?>
            <?php foreach ($data['results'] as $position => $candidates): ?>
                <div class="mb-10">
                    <h3 class="text-xl font-semibold mb-4 border-b pb-2 text-gray-700">
                        <?php echo htmlspecialchars($position); ?>
                    </h3>
                    <div class="space-y-3">
                        <?php foreach ($candidates as $candidate): ?>
                            <div class="flex items-center p-4 border rounded-lg bg-gray-50 hover:bg-gray-100">
                                <?php if ($candidate['profile_pic']): ?>
                                    <img src="data:image/jpeg;base64,<?php echo $candidate['profile_pic']; ?>"
                                        class="w-16 h-16 object-cover rounded-full border mr-4"
                                        alt="<?php echo htmlspecialchars($candidate['full_name']); ?>">
                                <?php else: ?>
                                    <div class="w-16 h-16 bg-gray-200 flex items-center justify-center rounded-full border mr-4 text-sm text-gray-500">
                                        No Image
                                    </div>
                                <?php endif; ?>

                                <div class="flex-1">
                                    <span class="font-semibold text-lg"><?php echo htmlspecialchars($candidate['full_name']); ?></span>
                                    <div class="text-gray-700 font-medium">
                                        <?php echo $candidate['votes']; ?> vote<?php echo $candidate['votes'] !== 1 ? 's' : ''; ?>
                                        (<?php echo $candidate['percentage']; ?>%)
                                    </div>
                                    <div class="w-full bg-gray-300 h-2 rounded mt-1">
                                        <div class="bg-indigo-600 h-2 rounded" style="width:<?php echo $candidate['percentage']; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-gray-500 text-center text-lg">No votes recorded for this election.</p>
        <?php endif; ?>
    </div>

</body>

</html>