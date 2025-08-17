<?php
session_start();
require_once __DIR__ . '/db_connect_file.php';

function getResults($pdo) {
    $data = [
        'flash'   => ['type' => null, 'msg' => ''],
        'branding'=> [],
        'results' => []
    ];

    try {
        // 🔹 Fetch branding info (assuming only 1 row in branding table)
        $brandingStmt = $pdo->query("SELECT org_name, logo FROM branding ORDER BY id DESC LIMIT 1");
        $branding = $brandingStmt->fetch(PDO::FETCH_ASSOC);

        if ($branding) {
            $data['branding'] = [
                'org_name' => $branding['org_name'],
                'logo'     => !empty($branding['logo']) ? base64_encode($branding['logo']) : null
            ];
        }

        // 🔹 Get total number of voters
        $totalVoters = $pdo->query("SELECT COUNT(*) FROM voters")->fetchColumn();

        // 🔹 Fetch all votes grouped by candidate and position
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

            // Fetch candidate's full name and profile picture
            $stmt = $pdo->prepare("SELECT full_name, profile_pic FROM `$table` WHERE id = :id");
            $stmt->execute([':id' => $candidateId]);
            $candidateInfo = $stmt->fetch(PDO::FETCH_ASSOC);

            $percentage = $totalVoters > 0 
                ? round(($vote['vote_count'] / $totalVoters) * 100, 2) 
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
        $data['flash'] = [
            'type' => 'error',
            'msg'  => 'Failed to fetch results: ' . $e->getMessage()
        ];
    }

    return $data;
}

// 🔹 If AJAX request → return JSON only
if (isset($_GET['ajax']) && $_GET['ajax'] == 1) {
    header('Content-Type: application/json');
    echo json_encode(getResults($pdo));
    exit;
}

// 🔹 Initial data for first render
$data = getResults($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Election Results</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white min-h-screen p-6">

<div class="max-w-6xl mx-auto bg-white p-6 rounded">

    <!-- 🔹 Branding Section -->
    <?php if (!empty($data['branding'])): ?>
        <div class="flex items-center justify-center gap-4 mb-6">
            <?php if ($data['branding']['logo']): ?>
                <img src="data:image/jpeg;base64,<?php echo $data['branding']['logo']; ?>" 
                     alt="Organization Logo" 
                     class="w-16 h-16 object-contain rounded border shadow" />
            <?php endif; ?>
            <h1 class="text-3xl font-bold text-gray-800">
                <?php echo htmlspecialchars($data['branding']['org_name']); ?>
            </h1>
        </div>
    <?php endif; ?>

    <?php
$currentYear = date("Y");
$prevYear = $currentYear - 1;
?>
<h2 class="text-2xl font-semibold mb-6 text-center text-gray-700">
    <?php echo $prevYear . "/" . $currentYear; ?> Election Results
</h2>

    <div id="results-container">
        <!-- Results will load here -->
    </div>
</div>

<script>
// 🔹 Render results dynamically
function renderResults(data) {
    const container = document.getElementById("results-container");
    container.innerHTML = "";

    // Flash messages
    if (data.flash.type) {
        container.innerHTML += `
          <div class="mb-6 px-4 py-3 border 
            ${data.flash.type === 'error' 
              ? 'border-red-300 text-red-700 bg-red-50' 
              : 'border-green-300 text-green-700 bg-green-50'} 
            rounded">
            ${data.flash.msg}
          </div>
        `;
    }

    // No results yet
    if (Object.keys(data.results).length === 0) {
        container.innerHTML += `<p class="text-gray-500 text-center text-lg">No votes have been cast yet.</p>`;
        return;
    }

    // Render results
    for (const [position, candidates] of Object.entries(data.results)) {
        let block = `
          <div class="mb-8">
            <h3 class="text-xl font-semibold mb-4 border-b pb-2 text-gray-700">${position}</h3>
            <div class="space-y-3">`;

        candidates.forEach(candidate => {
            block += `
              <div class="flex items-center p-3 border rounded-lg bg-gray-50 hover:bg-gray-100">
                ${candidate.profile_pic 
                  ? `<img src="data:image/jpeg;base64,${candidate.profile_pic}" class="w-16 h-16 object-cover rounded-full border mr-4" alt="${candidate.full_name}">`
                  : `<div class="w-16 h-16 bg-gray-200 flex items-center justify-center rounded-full border mr-4">No Image</div>`}
                <div class="flex-1">
                  <span class="font-semibold text-lg">${candidate.full_name}</span>
                  <div class="text-gray-700 font-medium">
                    ${candidate.votes} vote${candidate.votes !== 1 ? 's' : ''} (${candidate.percentage}%)
                  </div>
                  <div class="w-full bg-gray-300 h-2 rounded mt-1">
                    <div class="bg-indigo-600 h-2 rounded" style="width:${candidate.percentage}%"></div>
                  </div>
                </div>
              </div>`;
        });

        block += `</div></div>`;
        container.innerHTML += block;
    }
}

// 🔹 Fetch results via AJAX
async function fetchResults() {
    try {
        const response = await fetch("?ajax=1");
        const data = await response.json();
        renderResults(data);
    } catch (e) {
        console.error("Error fetching results:", e);
    }
}

// 🔹 Initial load
fetchResults();

// 🔹 Auto-refresh every 1 minute
setInterval(fetchResults, 60000);
</script>

<?php include __DIR__ . '/spinner.php'; ?>

</body>
</html>
