// Attend que le contenu HTML soit entièrement chargé
document.addEventListener('DOMContentLoaded', function () {
    // 1. Gestion du menu mobile (bouton ☰ dans header.php et barre latérale dans sidebar.php)
    const btnMenu = document.getElementById('btn-menu-mobile');
    const sidebar = document.getElementById('sidebar');

    if (btnMenu && sidebar) {
        btnMenu.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });
    }

    // 2. Confirmation avant suppression sur tout élément portant la classe "btn-supprimer" ou data-confirm
    const elementsSuppression = document.querySelectorAll('.btn-supprimer, [data-confirm]');
    elementsSuppression.forEach(function (el) {
        el.addEventListener('click', function (event) {
            const message = el.getAttribute('data-confirm') || 'Voulez-vous vraiment supprimer cet élément ?';
            if (!window.confirm(message)) {
                event.preventDefault(); // Annule l'action si l'utilisateur clique sur Annuler
            }
        });
    });
});