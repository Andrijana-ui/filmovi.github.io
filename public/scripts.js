document.addEventListener("DOMContentLoaded", () => {
    const ocjenaInput = document.getElementById('filter-ocjena');
    const ratingValue = document.getElementById('rating-value');

    if (ocjenaInput && ratingValue) {
        ocjenaInput.addEventListener('input', () => {
            ratingValue.textContent = ocjenaInput.value;
        });
    }
});
