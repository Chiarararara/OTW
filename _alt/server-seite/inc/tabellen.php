<?php
/*
 * Beschreibung aller Tabellen der Datenbank otw.
 * Aus dieser Konfiguration werden Listen, Formulare und SQL-Befehle erzeugt.
 * Nur Namen, die hier stehen, kommen ins SQL (Schutz vor SQL-Injection).
 *
 * typ:     text, zahl, betrag, datum, bool, url, bild, auswahl, fk
 * fk:      Fremdschlüssel -> 'ref' = Tabelle, auf die verwiesen wird
 * anzeige: SQL-Ausdruck, mit dem ein Datensatz als Text angezeigt wird ({a} = Alias)
 * extra:   zusätzliche, berechnete Spalten in der Liste ({t} = Alias der Tabelle)
 */
$TABELLEN = [

    'Challenge' => [
        'titel'   => 'Challenges',
        'einzahl' => 'Challenge',
        'pk'      => ['ChallengeID'],
        'auto'    => true,
        'anzeige' => '{a}.Name',
        'spalten' => [
            'Name'             => ['label' => 'Name', 'typ' => 'text', 'pflicht' => true, 'max' => 100],
            'Challenge_Status' => ['label' => 'Status', 'typ' => 'auswahl', 'werte' => ['geplant', 'laufend', 'abgeschlossen']],
            'Hashtag'          => ['label' => 'Hashtag', 'typ' => 'text', 'max' => 50],
            'Mindestalter'     => ['label' => 'Mindestalter', 'typ' => 'zahl', 'min' => 0, 'max' => 99],
            'Anmeldedatum'     => ['label' => 'Anmeldedatum', 'typ' => 'datum'],
            'Bezahlt'          => ['label' => 'Bezahlt', 'typ' => 'bool'],
            'Instagram_Name'   => ['label' => 'Instagram', 'typ' => 'text', 'max' => 50],
        ],
        'extra' => [
            'Teilnehmer' => '(SELECT COUNT(*) FROM Kunde x WHERE x.ChallengeID = {t}.ChallengeID)',
        ],
    ],

    'Kunde' => [
        'titel'   => 'Kunden',
        'einzahl' => 'Kunde',
        'pk'      => ['KundenID'],
        'auto'    => true,
        'anzeige' => "CONCAT({a}.Vorname, ' ', {a}.Nachname)",
        'spalten' => [
            'Vorname'     => ['label' => 'Vorname', 'typ' => 'text', 'pflicht' => true, 'max' => 50],
            'Nachname'    => ['label' => 'Nachname', 'typ' => 'text', 'pflicht' => true, 'max' => 50],
            'Telefon'     => ['label' => 'Telefon', 'typ' => 'text', 'max' => 20],
            'Strasse'     => ['label' => 'Strasse', 'typ' => 'text', 'max' => 100],
            'PLZ'         => ['label' => 'PLZ', 'typ' => 'text', 'max' => 10, 'muster' => '[0-9]{4,5}'],
            'Ort'         => ['label' => 'Ort', 'typ' => 'text', 'max' => 50],
            'ChallengeID' => ['label' => 'Challenge', 'typ' => 'fk', 'ref' => 'Challenge'],
        ],
        'extra' => [
            'Bestellungen' => '(SELECT COUNT(*) FROM Bestellung x WHERE x.KundenID = {t}.KundenID)',
        ],
    ],

    'SocialMediaBeitrag' => [
        'titel'   => 'Social-Media-Beiträge',
        'einzahl' => 'Beitrag',
        'pk'      => ['BeitragID'],
        'auto'    => true,
        'anzeige' => "CONCAT({a}.Plattform, ' ', {a}.BeitragID)",
        'spalten' => [
            'ChallengeID'        => ['label' => 'Challenge', 'typ' => 'fk', 'ref' => 'Challenge', 'pflicht' => true],
            'Plattform'          => ['label' => 'Plattform', 'typ' => 'auswahl', 'werte' => ['Instagram', 'TikTok'], 'pflicht' => true],
            'URL'                => ['label' => 'URL', 'typ' => 'url', 'pflicht' => true, 'max' => 255],
            'Veroeffentlicht_am' => ['label' => 'Veröffentlicht am', 'typ' => 'datum'],
            'Geprueft'           => ['label' => 'Geprüft', 'typ' => 'bool'],
        ],
    ],

    'Bestellung' => [
        'titel'   => 'Bestellungen',
        'einzahl' => 'Bestellung',
        'pk'      => ['BestellID'],
        'auto'    => true,
        'anzeige' => "CONCAT('Nr. ', {a}.BestellID, ' vom ', DATE_FORMAT({a}.Bestelldatum, '%d.%m.%Y'))",
        'spalten' => [
            'KundenID'      => ['label' => 'Kunde', 'typ' => 'fk', 'ref' => 'Kunde', 'pflicht' => true],
            'Bestelldatum'  => ['label' => 'Bestelldatum', 'typ' => 'datum', 'pflicht' => true],
            'Versanddatum'  => ['label' => 'Versanddatum', 'typ' => 'datum'],
            'Bestellstatus' => ['label' => 'Status', 'typ' => 'auswahl', 'werte' => ['offen', 'versendet', 'geliefert', 'retourniert', 'storniert']],
            'Bezahlt'       => ['label' => 'Bezahlt', 'typ' => 'bool'],
            'RetoureID'     => ['label' => 'Retoure-Nr.', 'typ' => 'zahl', 'min' => 1, 'liste' => false],
            'Retourdatum'   => ['label' => 'Retourdatum', 'typ' => 'datum', 'liste' => false],
            'Retourgrund'   => ['label' => 'Retourgrund', 'typ' => 'text', 'max' => 255],
            'Retourstatus'  => ['label' => 'Retourstatus', 'typ' => 'auswahl', 'werte' => ['offen', 'erhalten', 'erstattet', 'abgelehnt'], 'liste' => false],
        ],
        'extra' => [
            'Total' => '(SELECT SUM(x.Setpreis) FROM Produktset x WHERE x.BestellID = {t}.BestellID)',
        ],
    ],

    'Produktset' => [
        'titel'   => 'Sets',
        'einzahl' => 'Set',
        'pk'      => ['SetID'],
        'auto'    => true,
        'anzeige' => "CONCAT('Set ', {a}.SetID, ' (', {a}.Version, ')')",
        'spalten' => [
            'Version'     => ['label' => 'Version', 'typ' => 'text', 'max' => 20],
            'Setpreis'    => ['label' => 'Setpreis', 'typ' => 'betrag', 'pflicht' => true],
            'Setstatus'   => ['label' => 'Status', 'typ' => 'auswahl', 'werte' => ['geplant', 'verfügbar', 'reserviert', 'verkauft', 'retourniert']],
            'ChallengeID' => ['label' => 'Challenge', 'typ' => 'fk', 'ref' => 'Challenge'],
            'BestellID'   => ['label' => 'Bestellung', 'typ' => 'fk', 'ref' => 'Bestellung'],
        ],
        'extra' => [
            'Inhalt' => "(SELECT GROUP_CONCAT(CONCAT(x.Menge, '× ', p.Produktname) ORDER BY p.Kategorie SEPARATOR ', ')
                          FROM Produktset_Produkt x JOIN Produkt p ON p.ProduktID = x.ProduktID WHERE x.SetID = {t}.SetID)",
        ],
    ],

    'Produkt' => [
        'titel'   => 'Produkte',
        'einzahl' => 'Produkt',
        'pk'      => ['ProduktID'],
        'auto'    => true,
        'anzeige' => '{a}.Produktname',
        'spalten' => [
            'Bild'          => ['label' => 'Bild', 'typ' => 'bild', 'max' => 255],
            'Artikelnummer' => ['label' => 'Artikelnr.', 'typ' => 'text', 'pflicht' => true, 'max' => 20],
            'Produktname'   => ['label' => 'Produktname', 'typ' => 'text', 'pflicht' => true, 'max' => 100],
            'Kategorie'     => ['label' => 'Kategorie', 'typ' => 'auswahl', 'werte' => ['Lunchbox', 'Trinkflasche', 'Besteckhuelle', 'Tasche'], 'pflicht' => true],
            'Material'      => ['label' => 'Material', 'typ' => 'text', 'max' => 50],
            'Farbe'         => ['label' => 'Farbe', 'typ' => 'text', 'max' => 30],
            'Groesse'       => ['label' => 'Grösse', 'typ' => 'text', 'max' => 10],
            'Preis'         => ['label' => 'Preis', 'typ' => 'betrag', 'pflicht' => true],
        ],
    ],

    'Produktset_Produkt' => [
        'titel'   => 'Set-Inhalte',
        'einzahl' => 'Set-Inhalt',
        'pk'      => ['SetID', 'ProduktID'],   // zusammengesetzter Primärschlüssel (n:m)
        'auto'    => false,
        'anzeige' => "CONCAT('Set ', {a}.SetID)",
        'spalten' => [
            'SetID'     => ['label' => 'Set', 'typ' => 'fk', 'ref' => 'Produktset', 'pflicht' => true],
            'ProduktID' => ['label' => 'Produkt', 'typ' => 'fk', 'ref' => 'Produkt', 'pflicht' => true],
            'Menge'     => ['label' => 'Menge', 'typ' => 'zahl', 'min' => 1, 'max' => 99, 'pflicht' => true],
        ],
    ],
];
