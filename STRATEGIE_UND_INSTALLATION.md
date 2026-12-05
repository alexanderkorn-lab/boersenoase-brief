# Börsenoase Mitgliederbereich – Strategie und Installation

Stand: 01.12.2026 · Paket: Plugin „Börsenoase Brief“ 1.2.0 (neu: automatische Synchronisation, Startseite)

## 1. Strategie in einem Satz

boersenoase.de bleibt Ihr öffentliches Schaufenster. Dahinter liegt ein passwortgeschützter Mitgliederbereich mit zwei Säulen: dem **Newsletter-Archiv** und dem **Investmentprozess** (Marktampel, Branchen, Stage-2-Screener, Einzelwert-Checks). Die Zugangslogik ist von Anfang an für ein späteres Abo ausgelegt, ohne dass Sie heute schon Zahlungen abwickeln müssen.

## 2. Aufbau wie bei einem Börsenbrief-Anbieter

| Bereich | Zweck | Zugang |
|---|---|---|
| Startseite / Angebot | Positionierung, Nutzen, „Zugang anfragen“ | öffentlich |
| Login | Mitgliederanmeldung, Passwort-Reset | öffentlich |
| Mitgliederbereich | Marktampel, jüngste Newsletter, neueste Prozess-Bausteine, aktuelle Checks | Mitglieder |
| Newsletter | Archiv aller Ausgaben, 10 pro Seite | Mitglieder (Stufe Basis) |
| Investmentprozess | Bausteine nach den Stufen Markt → Branche → Einzelwert → Entscheidung, plus Regeln, Methodik, Wochenbericht | Mitglieder (Stufe Premium) |
| Einzelwert-Checks | Tabelle mit Stage, Status, Kaufpunkt, Stop; je Check eine Detailseite | Mitglieder (Stufe Premium) |
| Disclaimer | Risikohinweise, Interessenkonflikte, Herausgeber | öffentlich |

Der Aufbau folgt Ihrem Prozess: oben die Marktampel als Filter, darunter Branche, Einzelwert und Entscheidung. Leser sehen so, warum ein Check „nur Beobachtung“ ist, wenn die Ampel rot steht.

## 3. Zugangslogik

- **Rolle „Mitglied“**: sieht nur das Frontend, kein WordPress-Backend, keine Admin-Leiste.
- **Geschützt** sind: alle Beiträge der Newsletter-Kategorie, alle Prozess-Bausteine, alle Checks, die Mitgliederseiten. Weitere Beiträge oder Seiten lassen sich per Häkchen „Nur für Mitglieder“ schützen.
- **Schutz auch außerhalb der Seite**: Feeds, Suche, REST-API und Sitemap geben geschützte Inhalte nicht aus; Suchmaschinen erhalten „noindex“; Benutzernamen sind nicht öffentlich auslesbar.
- **Passwortschutz**: Sperre nach 5 Fehlversuchen für 15 Minuten, Passwörter beim Zurücksetzen mindestens 12 Zeichen, generische Fehlermeldung.
- **Vorbereitetes Abo**: Je Mitglied Stufe (Basis/Premium) und „Zugang bis“-Datum. Abgelaufene Mitglieder können sich nicht mehr anmelden. Die Stufen wirken erst, wenn Sie unter Einstellungen → Börsenoase Brief „Abo-Stufen“ einschalten. Bis dahin sieht jedes Mitglied alles.

## 4. Installation (ca. 20 Minuten)

1. **Sicherung** der Seite und der Datenbank beim Hoster (evanzo) anlegen.
2. WordPress → Plugins → Installieren → Plugin hochladen → `boersenoase-brief.zip` → aktivieren. Dabei werden die Seiten Login, Mitgliederbereich, Newsletter, Investmentprozess, Einzelwert-Checks und Disclaimer automatisch angelegt.
3. **Einstellungen → Börsenoase Brief**: Newsletter-Kategorie wählen (danach sind alle bisherigen Newsletter-Beiträge sofort geschützt), Kontaktadresse, Herausgeber und Interessenkonflikt-Text prüfen. Marktampel einstellen.
4. **Menü anlegen** (Design → Menüs): Startseite · Newsletter · Investmentprozess · Einzelwert-Checks · Login. Den Menüpunkt „Login“ können Sie bei angemeldeten Mitgliedern mit einem Menü-Plugin gegen „Mitgliederbereich“ tauschen.
5. **Mitglieder anlegen** (Benutzer → Neu hinzufügen, Rolle „Mitglied“, Benachrichtigung senden). Die Stufe und „Zugang bis“ stehen danach im Benutzerprofil.
6. **Caching**: Falls Hoster oder Cache-Plugin Seiten zwischenspeichern, die Seiten /login, /mitglieder, /newsletter, /investmentprozess, /einzelwert-checks, /prozess/ und /check/ vom Caching ausnehmen. Das Plugin sendet dazu die Header „no-cache“, nicht jedes Cache-System beachtet sie.
7. **Testen** in einem privaten Browserfenster: ohne Login muss jeder Newsletter-Link zum Login führen; mit einem Testmitglied muss alles sichtbar sein.

Notausgang: Falls der Login einmal nicht funktioniert, erreichen Sie den normalen WordPress-Login unter `/wp-login.php?bo_admin=1`.

## 5. Inhalte pflegen

- **Newsletter**: Wie bisher als Beitrag in der gewählten Kategorie schreiben. Nichts ändert sich im Ablauf.
- **Investmentprozess**: Bausteine anlegen, Bereich zuordnen (1 Markt … Wochenbericht), Reihenfolge über „Reihenfolge“ im Editor.
- **Einzelwert-Check**: Neuer Check, Felder Ticker, Stage, Marktfilter, Status, Kaufpunkt, Stop ausfüllen, Text darunter. Die Tabelle aktualisiert sich selbst.
- **Marktampel**: wöchentlich in den Einstellungen anpassen (Stand und Kurzkommentar mitpflegen).
- Unter jedem geschützten Inhalt erscheint automatisch der Hinweis mit Risikohinweis und Interessenkonflikt.

## 6. Bekannte Grenzen und nächste Schritte

1. **Hochgeladene Dateien** (Bilder, PDFs in der Mediathek) sind über ihre direkte URL erreichbar, wenn jemand diese kennt. Bei sensiblen PDFs besser ein Download-Schutz-Plugin ergänzen oder die Dateien über einen geschützten Download ausliefern. Auf Wunsch baue ich das als nächsten Schritt ein.
2. **Zahlungsabwicklung** fehlt bewusst. Wenn das Abo kommt, bietet sich ein Anschluss an Digistore24, Stripe oder Paddle an; die Stufen und das Ablaufdatum sind dafür vorbereitet.
3. **Zwei-Faktor-Login** empfehle ich zusätzlich (z. B. Plugin „Two Factor“ oder „WP 2FA“), mindestens für Ihren Admin-Account.
4. **Benachrichtigungsmail bei neuer Ausgabe** ist nicht enthalten; für den Versand an Mitglieder wäre ein Einwilligungs- und Abmeldeprozess (DSGVO/UWG) nötig.
5. **Automatik** (seit 1.1.0): siehe Abschnitt 9. Die Ausführung der Push-Skripte plane ich bewusst nicht von hier aus; sie läuft dort, wo Ihre Auswertungen entstehen.

## 7. Rechtliche Punkte vor dem Livegang

Das Plugin liefert Standardtexte als Vorlage. Sie sagten, die Freigabe sei geklärt; bitte trotzdem einmal gegenlesen:

- Impressum und Datenschutzerklärung der Seite um den Mitgliederbereich ergänzen (Login-Cookies, Verarbeitung der Mitgliederdaten).
- Interessenkonflikt-Text unter Einstellungen an Ihre tatsächliche Situation anpassen. Konkrete Kaufpunkte und Stops je Einzelwert können als Anlageempfehlung gelten; dafür gelten Pflichtangaben (u. a. Art. 20 MAR). Die Freigabe durch Ihre Compliance habe ich nicht geprüft.
- Das Plugin nutzt keine externen Schriften und keine Tracker.

## 8. Technische Hinweise

- Voraussetzung: WordPress 6.0+, PHP 7.4+.
- Das Plugin wurde auf Syntaxfehler geprüft und das Design gerendert. Ein vollständiger Funktionstest in einer WordPress-Testumgebung wurde nicht durchgeführt. Bitte zuerst auf einer Staging-Kopie oder außerhalb der Geschäftszeiten installieren.
- Bei Deaktivierung bleiben Inhalte und Mitglieder erhalten; die Schutzfunktion entfällt dann, und Prozess-Bausteine und Checks sind nicht mehr abrufbar.

## 9. Automatischer Daten-Feed (neu in 1.1.0)

Zwei neue Seiten werden aus Ihren Auswertungen gespeist: **Marktampel** (Drei-Trend-Matrix mit Einzelsignalen und Survey) und **Stage-2-Top-50** (Rangliste, Region-Filter, Ereignisse Neu / Neues Signal / Raus / Gefährdet). Die Marktampel erscheint zusätzlich oben im Mitgliederbereich und ersetzt dort die manuelle Eingabe, sobald Daten eingespielt sind.

**Funktionsweise:** Ein kleines Skript (`tools/push_feed.py`) liest die Ergebnisdateien Ihrer bestehenden Läufe und sendet sie verschlüsselt an die Webseite. Die Webseite prüft jede Zahl und jeden Text, bevor sie etwas speichert.

**Einrichtung (einmalig, ca. 10 Minuten):**
1. In WordPress einen Benutzer „feed-bot“ anlegen, Rolle **Feed-Bot** (sie kann ausschließlich Daten einspielen, nichts lesen oder ändern).
2. Im Profil dieses Benutzers unter „Anwendungspasswörter“ ein Passwort erzeugen und einmalig notieren. Voraussetzung: Die Seite läuft über HTTPS.
3. Dort, wo Ihre Läufe laufen (Claude Code / Repository weinstein-ampel), drei Umgebungsvariablen setzen: `BO_SITE_URL=https://boersenoase.de`, `BO_USER=feed-bot`, `BO_APP_PASSWORD=<Passwort>`. Das Passwort gehört nicht in den Code und nicht ins Repository.
4. Testen mit `--dry-run`, dann ohne:
   - `python3 tools/push_feed.py marktampel --file data/markttrend/markttrend_<datum>.json --kommentar "…"`
   - `python3 tools/push_feed.py s2 --dir <Ordner mit ergebnis.json, s2_hits.csv, s2_ereignisse.csv>`
5. Als letzten Schritt in den Wochenlauf (Samstag) und den S2-Tagescheck (Mo–Fr, 23:31) je eine Zeile mit diesem Aufruf ergänzen. Diese Änderung am Ablauf nehmen Sie bzw. der jeweilige Lauf vor; ich habe an Ihren geplanten Aufgaben nichts verändert.

**Datenqualität (eingebaut):**
- Das Skript sendet nichts, wenn ein Lauf unvollständig war (`vollstaendig=false`), die Top-50-Reihenfolge nicht zu `ergebnis.json` passt, ein Horizont oder eine Stufe fehlt oder das Datum nicht ermittelbar ist. Es bricht mit Fehlermeldung ab und überschreibt damit nie gute Daten mit schlechten.
- Die Webseite lehnt ungültige Daten mit Fehlercode 422 ab und behält den letzten gültigen Stand.
- Jede Ansicht zeigt Aktualisierungszeit und warnt rot, wenn die Daten veraltet sind (Marktampel nach 9 Tagen, Stage-2-Top-50 nach 4 Tagen).
- Der Marktfilter über der Top-50 folgt Ihrer Prozessregel: langfristig negativ = nur beobachten; sonst bei mittelfristig nicht positiv = nur Teilpositionen nach Einzelcheck; sonst Kaufkandidaten für den Einzelcheck.
- Hat ein Wert in der Top-50 einen Einzelwert-Check mit gleichem Ticker (Format wie im Screener, z. B. `NASDAQ:CRWD`), wird er automatisch verlinkt.

**Wichtig zur Zuordnung der Daten:** Das Skript ist gegen die Dateiformate aus Ihrem Projekt gebaut (`markttrend_2026-11-19.json`, Ausgaben von `s2_scan.py` Stand 24.11.2026). Es wurde mit Testdaten im Trockenlauf geprüft, nicht mit einem echten Lauf. Das erste Einspielen bitte als `--dry-run` und anschließend auf der Staging-Kopie kontrollieren; ändern sich die Dateiformate, bricht das Skript ab statt zu raten.

**Unterschied zu Ihren Claude-Dashboards:** Die bestehenden Artefakte (Marktampel, S2-Dashboard) bleiben unverändert für Sie nutzbar. Die Webseite zeigt eine reduzierte, für Mitglieder aufbereitete Fassung. Für Mitglieder bewusst nicht enthalten: Rohdaten der Einzelsignale pro Aktie, der Zustandsspeicher und die Watchlists.

## 10. Automatische Aktualisierung (neu in 1.2.0)

**Warum „Pull“ statt „Push“:** Ihre geplanten Läufe arbeiten in Claude-Sitzungen, die nur TradingView und Artefakte nutzen dürfen und keinen Zugang zu boersenoase.de haben. Ein Passwort für die Webseite in diesen Aufgaben wäre unsicher. Deshalb holt sich die Webseite die Daten selbst, stündlich, aus Ihrem **privaten** GitHub-Repository (nur Lesezugriff).

**Was automatisch läuft, sobald eingerichtet:**
- Marktampel (Drei-Trend-Matrix, Survey) – wöchentlich, aus `data/website/marktampel.json`
- Stage-2-Top-50 mit Ereignissen – täglich, aus `data/website/s2.json`
- Prozess-Dokumente – sobald Sie ein Dokument ändern, aus `data/website/dokumente.json`. Es werden nur Dokumente veröffentlicht, die Sie in `veroeffentlichung.json` ausdrücklich aufführen. Neue erscheinen als Entwurf und warten auf Ihre Freigabe; spätere Änderungen laufen automatisch durch. Das Repository ist dabei die Quelle der Wahrheit: Änderungen direkt in WordPress werden beim nächsten Abgleich überschrieben.

**Einrichtung auf der Webseite (5 Minuten):**
1. Auf GitHub ein *Fine-grained Personal Access Token* erzeugen: nur Repository `weinstein-ampel`, Berechtigung „Contents: Read-only“, Laufzeit z. B. 1 Jahr.
2. Token in der `wp-config.php` eintragen: `define( 'BO_GITHUB_TOKEN', '…' );` (empfohlen) oder in den Einstellungen unter „Automatische Synchronisation“.
3. Einstellungen → Börsenoase Brief: Repository `alexanderkorn-lab/weinstein-ampel`, Branch `main`, Ordner `data/website`. Mit „Jetzt synchronisieren“ prüfen; darunter steht je Datei der Status.

**Was auf der Seite des Repositories noch fehlt (bewusst nicht von mir geändert):**
- Ich durfte das Repository in dieser Sitzung nicht anbinden und habe dort nichts verändert. Das Skript `tools/push_feed.py` (Befehl `export`) und der Zusatzschritt für den Samstagslauf (`tools/WOCHENLAUF_SCHRITT_WEBSITE.md`) liegen im Paket und sind einsatzbereit. Mit ihnen schreibt der Wochenlauf die Marktampel automatisch.
- **Stage-2-Top-50 täglich:** Der S2-Tagescheck legt seine Ergebnisse bisher nur im Claude-Dashboard ab. Damit die Webseite sie täglich bekommt, muss dieser Lauf zusätzlich `ergebnis.json`, `s2_hits.csv` und `s2_ereignisse.csv` ins Repository committen und `push_feed.py export --s2-dir …` aufrufen. Das ist eine Änderung an der laufenden Aufgabe und setzt voraus, dass sie Schreibzugriff auf das Repository hat. Das habe ich nicht verändert; bis dahin lässt sich die Top-50 mit dem direkten Weg (`push_feed.py s2`, Abschnitt 9) aus Claude Code einspielen.

**Datenqualität:** Fehlerhafte oder unvollständige Dateien werden abgelehnt, der letzte gültige Stand bleibt sichtbar. Im Backend erscheint bei Problemen ein roter Hinweis. Auf den Seiten warnt die Anzeige bei veralteten Daten (Marktampel nach 9 Tagen, Top-50 nach 4 Tagen).

## 11. Startseite und Menü (neu in 1.2.0)

- Seite **Start – Börsenoase Brief** (öffentlich): Claim, Nutzen, die vier Prozessschritte, Kurzvorstellung, Rechtslinks. Ihre bestehende Startseite habe ich nicht angetastet. Wollen Sie die neue Seite verwenden: Einstellungen → Lesen → „Eine statische Seite“ → Startseite.
- Seite **Datenschutz Mitgliederbereich** als Ergänzung zu Ihrer vorhandenen Datenschutzerklärung. Impressum und Datenschutz Ihrer Seite werden unter `/impressum/` und `/datenschutz/` verlinkt; passen die Adressen nicht, bitte anpassen.
- Menü **Börsenoase Mitglieder** wird einmalig angelegt (Design → Menüs) und muss dort einem Menüplatz Ihres Themes zugewiesen werden.
