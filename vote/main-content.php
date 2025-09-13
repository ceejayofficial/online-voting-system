<?php
require_once __DIR__ . '/has_voted.php';
?>
<?php
require_once __DIR__ . '/../db_connect_file.php'; // your DB connection

// Fetch election end time
$stmt = $pdo->query("SELECT end_time FROM election_settings ORDER BY id DESC LIMIT 1");
$election = $stmt->fetch(PDO::FETCH_ASSOC);

$electionEnded = false;
$remainingTime = null;

if ($election) {
    $endTime = strtotime($election['end_time']);
    $now = time();
    if ($now >= $endTime) {
        $electionEnded = true;
    } else {
        $remainingTime = $endTime - $now;
    }
}
?>

<main class="max-w-6xl mx-auto px-4 py-6">
<?php if($flash['type']): ?>
    <div class="mb-6 px-4 py-3 border rounded
      <?= $flash['type']==='error' ? 'border-red-300 text-red-700 bg-red-50' : 'border-green-300 text-green-700 bg-green-50' ?>">
      <?= htmlspecialchars($flash['msg']) ?>
    </div>


<?php endif; ?>


  <?php if (!empty($candidatesByTable)): ?>
    <!-- This single form will be posted for one position at a time via the modal -->
    <form id="voteForm" method="post">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
      <!-- We’ll dynamically inject one hidden input: name="vote[<table>]" value="<id>" -->
      <div class="space-y-10">
        <?php foreach ($candidatesByTable as $tableName => $candidates): 
          $positionLocked = array_key_exists($tableName, $votedByPosition); // already voted here
          $votedCandidateId = $positionLocked ? $votedByPosition[$tableName] : null;
        ?>
        <section class="<?= $positionLocked ? 'position-locked' : '' ?>">
          <div class="flex items-center justify-between mb-5">
            <h2 class="text-xl md:text-2xl font-semibold text-gray-700">
              <?= htmlspecialchars(ucwords(str_replace('_',' ',$tableName))) ?>
            </h2>
            <?php if ($positionLocked): ?>
              <span class="badge bg-gray-200 text-gray-700">
                <!-- lock icon -->
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M16 11V7a4 4 0 10-8 0v4M5 11h14v8a2 2 0 01-2 2H7a2 2 0 01-2-2v-8z"/>
                </svg>
                Voting closed for this position
              </span>
            <?php else: ?>
              <span class="text-sm text-gray-500">Choose one (optional).</span>
            <?php endif; ?>
          </div>

          <?php if (!empty($candidates)): ?>
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            <?php foreach ($candidates as $c):
              $cid = (int)($c['id'] ?? 0);
              $name = $c['full_name'] ?? ($c['name'] ?? ('Candidate '.$cid));
              $party = $c['party'] ?? '';
              $hasPic = !empty($c['profile_pic']);
              $isVoted = $positionLocked && ($votedCandidateId === $cid);
            ?>
              <label class="flex flex-col items-center">
                <!-- radios are kept for a11y/visual selection but submission is done via the modal -->
                <input
                  type="radio"
                  class="hidden peer"
                  name="ui_only_<?= htmlspecialchars($tableName) ?>"
                  value="<?= $cid ?>"
                  <?= $positionLocked ? 'disabled' : '' ?>
                >
                <div class="candidate-card w-full flex flex-col items-center p-4 border rounded hover:shadow-md
                            <?= $isVoted ? 'ring-2 ring-green-500' : '' ?>">
                  <?php if ($hasPic): ?>
                    <img
                      src="data:image/jpeg;base64,<?= base64_encode($c['profile_pic']) ?>"
                      class="w-28 h-28 object-cover mb-3 border rounded"
                      alt="<?= htmlspecialchars($name) ?>">
                  <?php else: ?>
                    <div class="w-28 h-28 bg-gray-200 flex items-center justify-center mb-3 border rounded text-sm text-gray-500">
                      No Image
                    </div>
                  <?php endif; ?>

                  <span class="font-semibold text-lg text-center"><?= htmlspecialchars($name) ?></span>
                  <?php if ($party !== ''): ?>
                    <span class="text-gray-600 text-sm"><?= htmlspecialchars($party) ?></span>
                  <?php endif; ?>

                  <div class="mt-3">
                    <?php if ($isVoted): ?>
                      <span class="badge bg-green-100 text-green-700">
                        <!-- check-circle icon -->
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293A1 1 0 106.293 10.707l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Voted
                      </span>
                    <?php elseif ($positionLocked): ?>
                      <span class="badge bg-gray-200 text-gray-600 cursor-not-allowed">
                        Voting closed
                      </span>
                    <?php else: ?>
                      <button
                        type="button"
                        class="inline-flex items-center gap-2 px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded"
                        onclick="openVoteModal('<?= htmlspecialchars($tableName) ?>', <?= $cid ?>, '<?= htmlspecialchars(addslashes($name)) ?>')">
                        <!-- ballot (vote) icon -->
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                d="M20 7H4m16 0v10a2 2 0 01-2 2H6a2 2 0 01-2-2V7m16 0-2.5-4h-9L4 7m5 6l2 2 4-4" />
                        </svg>
                        Vote
                      </button>
                    <?php endif; ?>
                  </div>
                </div>
              </label>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
            <p class="text-gray-500">No candidates found in this category.</p>
          <?php endif; ?>

        </section>
        <?php endforeach; ?>
      </div>
    </form>
  <?php else: ?>
    <p class="text-gray-500 text-center text-lg">No candidates available for voting.</p>
  <?php endif; ?>
</main>