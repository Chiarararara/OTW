// OTW – On The Way | JavaScript

document.addEventListener('DOMContentLoaded', () => {

    // Vor dem Löschen nachfragen (Formulare mit data-bestaetigen)
    document.querySelectorAll('form[data-bestaetigen]').forEach(form => {
        form.addEventListener('submit', event => {
            if (!confirm(form.dataset.bestaetigen)) {
                event.preventDefault();
            }
        });
    });

    // Fehlende Produktbilder durch Platzhalter ersetzen
    document.querySelectorAll('img.mini-bild, img.vorschau').forEach(bild => {
        bild.addEventListener('error', () => { bild.src = 'img/platzhalter.svg'; }, { once: true });
    });

    // Bildvorschau aktualisieren, während der Bildpfad eingegeben wird
    document.querySelectorAll('img[data-vorschau-von]').forEach(bild => {
        const feld = document.getElementById(bild.dataset.vorschauVon);
        feld.addEventListener('change', () => {
            bild.src = feld.value || 'img/platzhalter.svg';
        });
    });

    // Erstes fehlerhaftes Feld fokussieren
    const fehler = document.querySelector('[aria-invalid="true"]');
    if (fehler) {
        fehler.focus();
    }
});
