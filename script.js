// Rückfrage vor dem Löschen: Formulare mit data-bestaetigen fragen nach.
document.querySelectorAll('form[data-bestaetigen]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        if (!confirm(form.dataset.bestaetigen)) {
            e.preventDefault();
        }
    });
});
