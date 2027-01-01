# Prüfprozess für die Konto-Wiederherstellung durch den Support

Diese Vorlage beschreibt, wie Mitarbeiter prüfen, bevor sie ein Konto in der Admin-Seite „Konto-Wiederherstellung“ freigeben. Passen Sie sie an Ihren Betrieb an. Die Freigabe ist der einzige Weg zurück ins Konto, wenn ein Kunde alle Anmeldewege verloren hat. Behandeln Sie sie wie eine Passwort-Herausgabe.

## Was die Freigabe auslöst

- Das Konto ist sofort gesperrt. Alle Sitzungen enden.
- Passwort, Passkeys, Authenticator-App und Wiederherstellungscodes sind weg.
- Der Kunde bekommt einen Link an die Adresse des Kontos. Der Link gilt eine Stunde und funktioniert einmal. Nach dem Öffnen hat der Kunde 30 Minuten Zeit, die Wiederherstellung abzuschließen.
- Mit dem Link richtet der Kunde ein neues Verfahren ein und sichert neue Wiederherstellungscodes. Danach ist das Konto wieder offen.
- Läuft der Link ab oder geht die Mail verloren, bleibt das Konto gesperrt. Ein Mitarbeiter sendet dann einen neuen Link, auch mit neuer Begründung.

## Vor der Freigabe prüfen

1. **Adresse:** Der Link geht an die Adresse im Konto. Weicht die Adresse des Kunden davon ab, klärt der Mitarbeiter zuerst, welche gilt. Ändern Sie die Adresse in der Kundenverwaltung, bevor Sie freigeben. Die Änderung verwirft offene Anforderungen und die Bestätigung der Adresse.
2. **Nachweis:** Der Kunde weist nach, dass er der Kontoinhaber ist. Siehe unten.
3. **Konto:** Admin-Konten gibt nur der Hauptadmin frei. Das Konto des Hauptadmins (ID 1) lässt sich nicht freigeben.
4. **Verfahren:** Mit dem Link richtet der Kunde ein neues Verfahren ein. Dafür braucht die Kontoart Passkeys an der Adresse des Shops oder die Authenticator-App zusammen mit dem Passwort. Fehlt beides, zeigt die Seite statt der Freigabe einen Hinweis. Schalten Sie dann zuerst eines davon auf der Seite „Kunden-Anmeldung“ ein.

## Geeignete Nachweise

Ein Nachweis ist geeignet, wenn nur der Kontoinhaber ihn liefern kann und der Mitarbeiter ihn selbst prüft:

- Rückruf unter der Telefonnummer, die Sie schon vor dem Vorfall gespeichert hatten (nicht unter einer Nummer aus der Anfrage).
- Videoanruf mit einem amtlichen Ausweis, dessen Name zum Konto passt, wenn Sie diesen Weg anbieten und datenschutzrechtlich abgesichert haben.
- Eine Angabe, die nur der Kontoinhaber kennt und die nicht in einer Bestellbestätigung oder Rechnung steht, zum Beispiel ein Vorgang, den Sie intern notiert haben.
- Bei Geschäftskunden: eine Bestätigung des bekannten Ansprechpartners über einen Weg, den Sie schon kennen.

Kombinieren Sie zwei unabhängige Nachweise, wenn das Konto Bestellungen, gespeicherte Zahlungsdaten oder Sonderpreise hat.

## Ungeeignete Nachweise

Diese Angaben allein reichen nie:

- **Zugriff auf das E-Mail-Postfach.** Wer das Postfach übernommen hat, bekommt auch den Link. Das Postfach ist das Ziel der Freigabe, kein Beweis dafür.
- **Anschrift.** Sie steht auf jedem Paket und in vielen Adressdatenbanken.
- **Bestellnummer oder Rechnungsnummer.** Beides steht in Mails und auf Belegen, die weitergeleitet oder gestohlen werden.
- Name, Geburtsdatum oder Kundennummer.
- Druck oder Dringlichkeit („Ich brauche die Bestellung sofort“) ersetzt keinen Nachweis.

## Vier-Augen-Empfehlung

- Ein Mitarbeiter prüft den Nachweis, ein zweiter gibt frei. Beide stehen in der Begründung.
- Wer die Freigabe auslöst, ist nicht der Mitarbeiter, der den Kontakt mit dem Kunden führt.
- Vergeben Sie das Recht `customers_auth_support` nur an wenige, namentlich bekannte Mitarbeiter.
- Für Admin-Konten ist ohnehin nur der Hauptadmin zuständig. Auch hier gilt: zweite Person einbeziehen.

## Dokumentation

Die Seite schreibt zu jeder Freigabe, jedem neuen Link, jedem Abschluss und jedem abgelaufenen Link einen Protokolleintrag mit Zeit, Mitarbeiter und Zieladresse. Die Begründung gehört dazu:

- welcher Nachweis geprüft wurde (Art und Datum, keine Kopie des Ausweises);
- wer ihn geprüft hat und wer freigegeben hat;
- wie der Kunde Kontakt aufgenommen hat und warum alle Anmeldewege fehlen.

Die Begründung hat mindestens 20 Zeichen. Schreiben Sie sie so, dass ein Dritter in einem Jahr nachvollziehen kann, warum Sie freigegeben haben. Speichern Sie keine Ausweiskopien und keine Zugangsdaten im Protokoll.

Die Aufbewahrung des Protokolls stellen Sie auf der Seite „Kunden-Anmeldung“ im Reiter „Daten“ ein (Standard 24 Monate). Stimmen Sie die Frist mit Ihrer Datenschutzdokumentation ab.

## Nach der Freigabe

- Sagen Sie dem Kunden, dass die Mail an die Kontoadresse ging, der Link eine Stunde gilt und er nach dem Öffnen 30 Minuten Zeit hat.
- Öffnet der Kunde den Link kurz vor Ablauf, kann er bis zu 90 Minuten nach dem Versand noch an der Wiederherstellung arbeiten. Kommt danach kein Abschluss, zeigt die Seite das Konto weiter als gesperrt. Senden Sie einen neuen Link, wenn der Kunde sich meldet und die Prüfung noch gilt.
- Ein neuer Link beendet eine Wiederherstellung, die der Kunde mit dem alten Link begonnen hat. Fragen Sie ihn deshalb vorher, ob er sie abgebrochen hat.
- Meldet sich der Kunde nicht und gab es keine Anfrage von ihm, klären Sie den Fall. Es kann ein Missbrauchsversuch gewesen sein.
