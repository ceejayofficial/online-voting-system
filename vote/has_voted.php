<?php
// Check if all positions are already voted
$totalPositions = count($candidatesByTable);
$votedPositions = count($votedByPosition);

if ($totalPositions > 0 && $totalPositions === $votedPositions) {
    // Redirect to 'all_voted.php' page
    header("Location: all_voted.php");
    exit;
}
?>
