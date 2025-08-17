<!-- spinner.php -->
<style>
/* Fullscreen overlay */
#refresh-overlay {
  display: none;
  position: fixed;
  bottom: 0; /* place near bottom */
  left: 0;
  width: 100%;
  height: 120px; /* small band instead of fullscreen */
  background: rgba(255, 255, 255, 0.5); /* slightly transparent */
  z-index: 9999;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-direction: column;
  backdrop-filter: blur(2px); /* subtle blur */
  border-top: 2px solid #4f46e5;
}

/* Spinner animation */
.spinner {
  border: 6px solid #e5e7eb; /* gray-200 */
  border-top: 6px solid #4f46e5; /* indigo-600 */
  border-radius: 50%;
  width: 40px;
  height: 40px;
  animation: spin 0.6s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

#refresh-text {
  margin-top: 10px;
  font-size: 0.95rem;
  color: #4f46e5; /* indigo-600 */
  font-weight: 600;
}
</style>

<div id="refresh-overlay">
  <div class="spinner"></div>
  <div id="refresh-text">Loading results...</div>
</div>

<script>
// Show spinner every 10 seconds
setInterval(() => {
  const overlay = document.getElementById("refresh-overlay");
  overlay.style.display = "flex";

  // Keep spinner for 2s then hide
  setTimeout(() => {
    overlay.style.display = "none";
  }, 2000);

}, 10 * 1000); // 10 seconds
</script>
