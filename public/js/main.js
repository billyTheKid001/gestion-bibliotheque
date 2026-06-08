// ============================================================
// JAVASCRIPT — Bibliothèque BTS SIO SLAM
// ============================================================

// Confirmation avant de cliquer sur "Emprunter"
document.addEventListener('DOMContentLoaded', function () {
    const liensEmprunter = document.querySelectorAll('a[href*="emprunter"]');
    liensEmprunter.forEach(function (lien) {
        lien.addEventListener('click', function (e) {
            const confirmation = confirm("Confirmer l'emprunt de ce livre ?");
            if (!confirmation) {
                e.preventDefault();
            }
        });
    });
});
