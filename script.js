// Rückfrage vor dem Löschen: Formulare mit data-bestaetigen fragen nach.
document.querySelectorAll('form[data-bestaetigen]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        if (!confirm(form.dataset.bestaetigen)) {
            e.preventDefault();
        }
    });
});

// Suchfeld: blendet alle Zeilen aus, die den Suchtext nicht enthalten.
document.querySelectorAll('input.tabellenfilter').forEach(function (feld) {
    var tabelle = feld.nextElementSibling;
    feld.addEventListener('input', function () {
        var suche = feld.value.toLowerCase();
        tabelle.querySelectorAll('tbody tr').forEach(function (zeile) {
            zeile.hidden = !zeile.textContent.toLowerCase().includes(suche);
        });
    });
});

// Sortieren: Klick auf eine Spaltenüberschrift sortiert die Zeilen (Zahlen und Texte).
document.querySelectorAll('table.sortierbar').forEach(function (tabelle) {
    tabelle.querySelectorAll('thead th').forEach(function (kopf, spalte) {
        kopf.title = 'Klicken zum Sortieren';
        kopf.addEventListener('click', function () {
            var aufsteigend = kopf.dataset.richtung !== 'auf';
            kopf.dataset.richtung = aufsteigend ? 'auf' : 'ab';
            var tbody = tabelle.querySelector('tbody');
            var zeilen = Array.from(tbody.querySelectorAll('tr'));
            zeilen.sort(function (a, b) {
                var x = a.cells[spalte].textContent.trim();
                var y = b.cells[spalte].textContent.trim();
                var vergleich = x.localeCompare(y, 'de', { numeric: true });
                return aufsteigend ? vergleich : -vergleich;
            });
            zeilen.forEach(function (zeile) { tbody.appendChild(zeile); });
        });
    });
});
