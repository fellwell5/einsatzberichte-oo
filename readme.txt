=== Einsatzberichte OÖ ===
Contributors: fellwell5
Tags: fire department, incidents, blocks, austria, feuerwehr
Requires at least: 6.1
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show the incidents of fire departments in Upper Austria on your website and link your incident reports to them. Blocks, widgets and shortcodes.

== Description ==

Einsatzberichte OÖ is made for fire departments (Feuerwehren) in Upper Austria (Oberösterreich). It shows current and past incidents from the public incident feed of the Upper Austrian fire brigade association, provided through the API of [feuerwehr.autos](https://feuerwehr.autos), and lets you link each report on your website to the incident it is about.

The user interface and the displayed content are in German.

**Blocks** (category "Widgets" in the block editor), each with settings in the sidebar and a live preview:

* **Letzte Einsätze** – the latest incidents of your fire department, linked to your reports.
* **Laufende Einsätze** – ongoing incidents in Upper Austria or only in your district.
* **Einsatzstatistik** – incidents of a year by type and month.
* **Jahresübersicht** – all incidents of a selectable year as a table with a donut chart and links to your reports.
* **Einsatzkarte** – the map image of feuerwehr.autos for all of Upper Austria or one district (wide, square, portrait or screen format, optional weather warnings), linked to the live map.

**Also included**

* A box in the post editor to link a post to an incident of your fire department.
* The same content as shortcodes for page builders and the classic editor: `[eib_letzte_einsaetze]`, `[eib_laufende_einsaetze]`, `[eib_statistik]`, `[eib_jahresuebersicht]`, `[eib_karte]`. Shortcode attributes are the block attributes, e.g. `[eib_karte bereich="eigener" format="quadrat" unwetter="ja"]`.
* The four classic widgets of earlier versions keep working.
* A clean card design with the incident type colors of feuerwehr.autos, light and dark mode (follows the visitor's device or can be fixed per block). All styles are scoped so they do not interfere with your theme. No icon fonts, only small inline SVGs. Styles and scripts are only loaded on pages that use a block, widget or shortcode.

Incidents are available from 20 January 2016. Locations are only shown at municipality level.

== Installation ==

1. Install and activate the plugin.
2. Open "EIB-Konfig" in the admin menu, select your fire department and save.
3. Add the blocks to a page, use the widgets or insert one of the shortcodes.

== Frequently Asked Questions ==

= Where does the data come from? =

From the API of feuerwehr.autos (https://api.feuerwehr.autos), operated by mount IT GmbH. It is based on the public incident feed of the Upper Austrian fire brigade association (OÖ Landesfeuerwehrverband). This plugin is not an offer of the association and does not replace any alerting system.

= Do visitors connect to feuerwehr.autos? =

No. Your web server loads all data and the map images and caches them; map images are stored in `wp-content/uploads/einsatzberichte-oo`. Visitors only connect to feuerwehr.autos when they click a link.

= Can I use a different base address for the map? =

Yes. Define `EIB_SITE_BASE` in `wp-config.php` or use the filter `eib_site_base`, e.g. for a preview environment of feuerwehr.autos. `EIB_API_BASE` changes the API address.

== Privacy ==

* For every request your web server sends the selected fire department (FFID) and the address of your website (in the user agent) to api.feuerwehr.autos. Map images are requested from feuerwehr.autos the same way.
* When the settings are saved, the plugin requests an API key once and sends the name and address of your website, the selected fire department and the plugin version.
* Responses are cached in WordPress (a few minutes, past years one day; map images five minutes).
* Privacy policy: https://feuerwehr.autos/datenschutz · Imprint: https://feuerwehr.autos/impressum

== Screenshots ==

1. Block "Letzte Einsätze": latest incidents with type colors and links to reports.
2. Block "Laufende Einsätze": ongoing incidents in Upper Austria.
3. Block "Einsatzstatistik": incidents of the year by type and month.
4. Block "Jahresübersicht": all incidents of a year with donut chart.
5. Block "Einsatzkarte": map image of feuerwehr.autos, linked to the live map.
6. Dark mode, set per block or following the visitor's device.
7. Block settings in the editor sidebar with live preview.
8. Linking a post to an incident in the post editor.
9. The classic widgets in a classic theme.

== Changelog ==

= 1.1.0 =
* New: blocks "Letzte Einsätze", "Laufende Einsätze", "Einsatzstatistik", "Jahresübersicht" and "Einsatzkarte" with settings in the sidebar and a server-rendered preview
* New: shortcodes `[eib_letzte_einsaetze]`, `[eib_laufende_einsaetze]`, `[eib_statistik]` and `[eib_karte]` with the same attributes as the blocks
* New design: cards with the incident type colors of feuerwehr.autos, light and dark mode, scoped styles, inline SVG icons
* Map: map image of feuerwehr.autos for Upper Austria or a district, cached on your server; the map widget shows it again
* Statistics: monthly chart, any year; ongoing incidents can be limited to your district
* Year overview: first year is part of the page, donut chart as SVG (Chart.js removed), several overviews per page possible, usable on mobile
* All texts translatable (text domain einsatzberichte-oo)
* Requires WordPress 6.1

= 1.0.0 =
* New data source: API v1 of feuerwehr.autos (api.feuerwehr.autos) instead of the old einsatzinfo endpoints
* No exact incident addresses anymore; the location is the municipality
* All output escaped, settings and incident numbers validated, settings for administrators only
* The time zone is no longer set globally (dates via wp_date)
* The year overview loads a year through the WordPress REST API
* Map widget: number of ongoing incidents with a link to the live map instead of the old map image
* Statistics widget: "other" incidents were counted wrong
* Font Awesome removed, scripts only loaded where needed
* Settings and key are removed when the plugin is deleted

= 0.2.1 =
* Added incident type SELBST (independent incidents)

= 0.2.0 =
* Adjustments for the new dispatch system of the OÖLFV

= 0.1.4 =
* Fixed display of umlauts

= 0.1.1 =
* Reset cache when the fire department is changed

= 0.1.0 =
* Added widget for ongoing incidents in Upper Austria
* Data is cached by WordPress to save bandwidth
* Year overview resources are no longer loaded on every page

= 0.0.9 =
* Incident data is loaded from einsatzinfo.cloud

= 0.0.8 =
* Added widget "Einsatzkarte"

= 0.0.7 =
* Added link to create a short incident report (EKM)
* Bug fixes (WordPress database prefix is used for queries)

= 0.0.6 =
* Place names are shown in proper case

= 0.0.5 =
* Bug fixes (curl error, WordPress time zone)

= 0.0.4 =
* Bug fixes (year overview)

= 0.0.3 =
* Added map widget
* Bug fixes

= 0.0.2 =
* Changes according to the WordPress plugin developer guidelines

= 0.0.1 =
* First version: post linking, widget, year overview
