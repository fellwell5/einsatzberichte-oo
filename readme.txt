=== Einsatzberichte OOE ===
Contributors: fellwell5
Tags: feuerwehr, einsatzberichte, oberoesterreich, einsatz, ooelfv
Requires at least: 5.8
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Verknüpft Beiträge mit Einsätzen der Feuerwehren in Oberösterreich und zeigt Einsätze, Statistiken und eine Jahresübersicht.

== Description ==

* Beim Bearbeiten eines Beitrags einen Einsatz der eigenen Feuerwehr auswählen und so den Bericht mit dem Einsatz verknüpfen.
* Widgets: letzte Einsätze der eigenen Feuerwehr (mit Link zum Bericht), laufende Einsätze in Oberösterreich, Statistik des laufenden Jahres, Link zur Live-Karte.
* Shortcode `[eib_jahresuebersicht]`: alle Einsätze eines Jahres als Tabelle, optional mit Diagramm nach Einsatzart.

Einsätze sind ab dem 20. Jänner 2016 verfügbar.

== Installation ==

1. Plugin installieren und aktivieren.
2. Im Adminbereich „EIB-Konfig“ öffnen, die eigene Feuerwehr wählen und speichern.
3. Widgets hinzufügen oder den Shortcode `[eib_jahresuebersicht]` in eine Seite einfügen.

== Datenquelle und Datenschutz ==

Die Einsatzdaten kommen von der API von feuerwehr.autos (https://api.feuerwehr.autos), betrieben von der mount IT GmbH. Grundlage ist der öffentliche Einsatzfeed des OÖ Landesfeuerwehrverbandes; das Plugin ist kein Angebot des Landesfeuerwehrverbandes und ersetzt keine Alarmierung.

* Bei jeder Abfrage überträgt der Server deiner Website die gewählte Feuerwehr (FFID) und die Adresse deiner Website (im User-Agent); Besucher deiner Website verbinden sich nicht mit feuerwehr.autos, außer sie klicken einen Link.
* Beim Speichern der Einstellungen fordert das Plugin einmalig einen API-Schlüssel an und überträgt dafür Name und Adresse der Website, die gewählte Feuerwehr und die Plugin-Version.
* Die Antworten werden in WordPress zwischengespeichert (wenige Minuten, ältere Jahre einen Tag).
* Datenschutzerklärung: https://feuerwehr.autos/datenschutz · Impressum: https://feuerwehr.autos/impressum

== Changelog ==

= 1.0.0 =
* Neue Datenquelle: API v1 von feuerwehr.autos (api.feuerwehr.autos) statt der alten Endpunkte von einsatzinfo
* Keine genauen Einsatzadressen mehr; der Ort ist die Gemeinde
* Alle Ausgaben escaped, Einstellungen und Einsatznummer werden geprüft, Rechte nur für Administratoren
* Zeitzone wird nicht mehr global gesetzt (Datum über wp_date)
* Jahresübersicht lädt das Jahr über die REST-API von WordPress statt über einen eigenen Aufruf beim Seitenaufbau
* Widget „Einsatzkarte“: statt des Kartenbilds die Zahl der laufenden Einsätze mit Link zur Live-Karte
* Statistik-Widget: sonstige Einsätze wurden falsch gezählt
* Font Awesome entfernt (kleineres Plugin), Skripte nur dort geladen, wo sie gebraucht werden
* Beim Löschen des Plugins werden Einstellungen und Schlüssel entfernt

= 0.2.1 =
* Einsatzart SELBST für selbstständige Einsätze hinzugefügt

= 0.2.0 =
* Anpassungen für neues ELS des OÖLFV durchgeführt

= 0.1.4 =
* Fehler bei der Darstellung von Umlauten behoben

= 0.1.1 =
* Cache zurücksetzen wenn die Auswahl der Feuerwehr geändert wird

= 0.1.0 =
* Widget Laufende Einsätze in OÖ hinzugefügt
* Um Bandbreite zu sparen werden die Daten nun von Wordpress zwischengespeichert
* Ressourcen von Jahresübersicht werden nun nicht mehr immer geladen

= 0.0.9 =
* Einsatzdaten werden nun von einsatzinfo.cloud geladen

= 0.0.8 =
* Widget "Einsatzkarte" wurde hinzugefügt

= 0.0.7 =
* Link zur Erstellung einer Einsatzkurzmeldung für den Einsatz hinzugefügt.
* Fehlerbehebungen (Wordpress-DB Prefix wird nun für Datenbankabfragen verwendet. (Danke an Herbert!))

= 0.0.6 =
* Es wird versucht die Ortsnamen richtig von der Groß-/Kleinschreibung auszugeben. (Standard ist alles in Großbuchstaben)

= 0.0.5 =
* Fehlerbehebungen (Fehlermeldung wegen curl, Zeitzone von Wordpress wird erzwungen (Unter Einstellungen > Allgemein > Zeitzone > "Wien" auswählen))

= 0.0.4 =
* Fehlerbehebungen (Fehlermeldung bei der Jahresübersicht)

= 0.0.3 =
* Einsatzkarte-Widget hinzugefügt
* Fehlerbehebungen

= 0.0.2 =
* Updates und änderungen im Code entsprechend den Wordpress Plugin Developer Richtlinien
 
= 0.0.1 =
* Der Grundstein für das Plugin wurde gelegt.
* Beitragsverknüpfung hinzugefügt.
* Widget hinzugefügt.
* Jahresübersicht hinzugefügt.
