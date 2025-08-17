
/* -----------------------
   Logout modal controls
------------------------ */
function openLogoutModal() {
  const m = document.getElementById('logoutModal');
  m.classList.remove('hidden');
  m.classList.add('flex');
}
function closeLogoutModal() {
  const m = document.getElementById('logoutModal');
  m.classList.add('hidden');
  m.classList.remove('flex');
}

/* ----------------------------------------
   Vote modal: open -> confirm -> submit
   - Injects a single hidden input into form:
       name="vote[<table>]" value="<candidateId>"
----------------------------------------- */
let pendingVote = { table:'', candidateId:0, name:'' };

function openVoteModal(table, candidateId, candidateName) {
  pendingVote.table = table;
  pendingVote.candidateId = candidateId;
  pendingVote.name = candidateName;

  document.getElementById('vm-cand-name').textContent = candidateName || 'Candidate';
  document.getElementById('vm-position').textContent = table;

  const m = document.getElementById('voteModal');
  m.classList.remove('hidden');
  m.classList.add('flex');
}

function closeVoteModal() {
  const m = document.getElementById('voteModal');
  m.classList.add('hidden');
  m.classList.remove('flex');
}

document.getElementById('vm-confirm-btn').addEventListener('click', function() {
  if (!pendingVote.table || !pendingVote.candidateId) return;

  // wipe previous dynamic inputs
  document.querySelectorAll('input[name^="vote["]').forEach(el => el.remove());

  // add the one we’re confirming
  const inp = document.createElement('input');
  inp.type = 'hidden';
  inp.name = `vote[${pendingVote.table}]`;
  inp.value = String(pendingVote.candidateId);
  document.getElementById('voteForm').appendChild(inp);

  closeVoteModal();
  document.getElementById('voteForm').submit();
});