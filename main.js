// Universal Back Button Function
function goBack() {
    if (document.referrer) {
        // If previous page exists in history
        window.history.back();
    } else {
        // If no history, go to home
        window.location.href = 'index.php';
    }
}

// Add back button to all pages dynamically (optional)
document.addEventListener('DOMContentLoaded', function() {
    // Create back button if not exists
    if (!document.querySelector('.back-btn')) {
        const header = document.querySelector('.premium-header');
        if (header) {
            const backBtn = document.createElement('div');
            backBtn.className = 'back-button-container';
            backBtn.style.padding = '10px 5%';
            backBtn.innerHTML = `
                <button onclick="goBack()" class="back-btn" style="padding: 8px 15px; font-size: 0.9rem;">
                    <i class="fas fa-arrow-left"></i> Back
                </button>
                <a href="index.php" class="back-btn" style="margin-left: 10px; padding: 8px 15px; font-size: 0.9rem; background: var(--emergency-red);">
                    <i class="fas fa-home"></i> Home
                </a>
            `;
            header.parentNode.insertBefore(backBtn, header.nextSibling);
        }
    }
});