// Global search handler
function ajaxSearch(type, query, callback) {
    fetch(`api_search.php?type=${type}&q=${query}`)
        .then(response => response.json())
        .then(data => callback(data))
        .catch(err => console.error('Search error:', err));
}

// Sidebar toggle persistence (if needed)
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('sidebarToggle');
    
    if (toggle && sidebar) {
        toggle.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
        });
    }

    // Auto-calculate interest in forms if present
    const amountInput = document.getElementById('pawn_amount');
    const rateInput = document.getElementById('interest_rate');
    const interestDisplay = document.getElementById('calc_interest');

    if (amountInput && rateInput && interestDisplay) {
        const calc = () => {
            const amt = parseFloat(amountInput.value) || 0;
            const rate = parseFloat(rateInput.value) || 0;
            interestDisplay.innerText = (amt * (rate / 100)).toLocaleString();
        };
        amountInput.addEventListener('input', calc);
        rateInput.addEventListener('input', calc);
    }
});
