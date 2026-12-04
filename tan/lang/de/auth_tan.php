<?php
defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'TAN Gast-Login';

// Login & TAN-Generierung
$string['existingtan'] = 'Mit bestehender TAN anmelden';
$string['entertan'] = 'Ihre TAN eingeben';
$string['newtanheader'] = 'Neuen Gast-Zugang anlegen';
$string['newtandescent'] = 'Sie haben noch keine TAN? Generieren Sie hier einen neuen, pseudonymen Zugang, um Ihren Fortschritt zu speichern.';
$string['generatenewtan'] = 'Neue TAN generieren';
$string['tancreatedtitle'] = 'Ihr anonymer Zugang wurde erstellt!';
$string['tancreateddesc'] = 'Bitte schreiben Sie sich folgende TAN gut auf. Sie benötigen sie zwingend, um später an diesen Account und Ihren Fortschritt zurückzukehren:';
$string['gotocourse'] = 'Direkt zum Kurs';
$string['accountalreadyconfirmed'] = 'Dieser Account wurde bereits bestätigt. Bitte loggen Sie sich regulär mit Ihren Zugangsdaten ein.';

// Fehler & Rate Limiting
$string['invaliddtan'] = 'Die eingegebene TAN ist ungültig oder existiert nicht.';
$string['ratelimiterror'] = 'Zu viele Anfragen von Ihrer IP-Adresse. Bitte versuchen Sie es in einigen Minuten erneut{$a}.';
$string['generate_max_attempts'] = 'Max. TAN-Generierungen pro IP';
$string['generate_max_attempts_desc'] = 'Maximale Anzahl neu erstellter TANs pro IP-Adresse innerhalb des Zeitfensters.';
$string['generate_window_seconds'] = 'Zeitfenster TAN-Generierung (Sekunden)';
$string['generate_window_seconds_desc'] = 'Zeitraum in Sekunden für das Limit bei der TAN-Generierung (z. B. 900 für 15 Minuten).';


$string['login_window_seconds'] = 'Zeitfenster TAN-Login (Sekunden)';
$string['login_window_seconds_desc'] = 'Zeitraum in Sekunden für das Limit bei TAN-Login-Versuchen (z. B. 900 für 15 Minuten).';
$string['loginratelimiterror'] = 'Zu viele Login-Versuche von Ihrer IP-Adresse. Bitte versuchen Sie es in einigen Minuten erneut{$a}.';
$string['ratelimitregisterlink'] = ' oder erstellen Sie hier einen eigenen Zugang';


// Geplanter Task (Cronjob)
$string['taskcleanup'] = 'Alte TAN-Sitzungen und Ghost-User bereinigen';

// Account-Umwandlung (TAN-Account in regulären Account konvertieren)
$string['upgradeheader'] = 'Account in dauerhaften Zugang umwandeln';
$string['upgradeaccount'] = 'Account jetzt umwandeln';
$string['upgradetitle'] = 'Gast-Account umwandeln';

$string['emailasusername'] = 'E-Mail-Adresse als Benutzernamen verwenden';
$string['upgradeemailnotice'] = 'Nach dem Absenden erhalten Sie eine Bestätigungs-E-Mail an Ihre angegebene Adresse. Erst nach Klick auf den Bestätigungslink ist Ihr Account vollständig aktiviert.';
$string['upgradeemailsent'] = 'Bestätigungs-E-Mail erforderlich: Wir haben eine Bestätigungs-E-Mail an <strong>{$a}</strong> gesendet. Bitte bestätigen Sie den Link in der E-Mail, bevor Sie sich regulär anmelden.';
$string['upgradeemailfailed'] = 'Der Account wurde für die E-Mail-Bestätigung vorbereitet, aber die E-Mail konnte nicht versendet werden. Bitte prüfen Sie die Mail-Konfiguration von Moodle.';
$string['upgradeinvalidpassword'] = 'Bitte geben Sie ein gültiges Passwort ein.';
$string['upgradeemailexists'] = 'Diese E-Mail-Adresse wird bereits von einem anderen Account verwendet.';
$string['upgradeusernameexists'] = 'Dieser Benutzername ist bereits vergeben.';
$string['upgradealreadyregular'] = 'Dieser Account ist bereits ein regulärer Account.';
$string['upgradeinvalidusername'] = 'Bitte geben Sie einen gültigen Benutzernamen ein.';

// Ergänzungen für die TAN-Erinnerungsseite und Account-Umwandlung.

$string['remindertitle'] = 'TAN notieren oder Account registrieren';
$string['reminderdesc'] = 'Notieren Sie sich Ihre TAN, um sich später erneut einloggen zu können, oder wandeln Sie Ihren Gastzugang direkt in ein festes Benutzerkonto um.';
$string['remindernotaninsession'] = 'Ihre TAN ist in dieser Sitzung nicht mehr zwischengespeichert. Sie können trotzdem direkt ein festes Konto registrieren oder mit dem Kurs fortfahren.';
$string['reminderupgradebtn'] = 'Jetzt dauerhaft registrieren';

//Plugin-Einstellungen
$string['targetcourseid'] = 'Ziel-Kurs-ID (Fallback)';



$string['disabled'] = 'Die benötigte Authentifizierung ist deaktiviert.';
$string['busy'] = 'Bitte versuchen Sie es erneut.';
$string['coursenotavailable'] = 'Der Kurs ist für diese TAN-Einschreibung nicht verfügbar.';
$string['joincourse'] = 'In diesen Kurs einschreiben';
$string['invalidcaptcha'] = 'Die CAPTCHA-Prüfung war nicht erfolgreich.';
$string['invaliddetails'] = 'Bitte prüfen Sie Name, Benutzername und E-Mail-Adresse.';

$string['pendingnotice'] = 'Eine Bestätigungsmail wurde versandt. Ihr TAN-Konto bleibt bis zur Bestätigung unverändert.';
$string['invalidconfirmation'] = 'Der Bestätigungslink ist ungültig oder abgelaufen.';
$string['confirmationlogin'] = 'Öffnen Sie den Link in dem Browser, in dem Sie mit dem betreffenden TAN-Konto angemeldet sind.';
$string['conversiondone'] = 'Ihr Konto wurde umgewandelt. Melden Sie sich mit Ihren regulären Zugangsdaten an.';
$string['upgradeemailfailed'] = 'Die E-Mail konnte nicht versandt werden. Ihr TAN-Konto bleibt unverändert.';
$string['privacy:userid'] = 'Benutzer-ID';
$string['privacy:hash'] = 'Hash des Zugangsschlüssels';
$string['privacy:ip'] = 'Altes IP-Feld (wird geleert)';
$string['privacy:created'] = 'Erstellungszeit';
$string['privacy:payload'] = 'Noch nicht bestätigte Namens- und E-Mail-Daten';
$string['privacy:expires'] = 'Ablaufzeit';
$string['privacy:sessions'] = 'TAN-Zuordnungen';
$string['privacy:pending'] = 'Ausstehende Kontoumwandlungen';
$string['privacy:attempts'] = 'Kurzzeitig gespeicherte Anmeldeversuche ohne Benutzer-ID';
$string['privacy:bucket'] = 'Pseudonymisierter IP- und Aktionsschlüssel';
$string['upgradedesc'] = 'Geben Sie Ihre E-Mail-Adresse und Ihren Namen ein. Nach der E-Mail-Bestätigung wählen Sie ein Passwort.';

$string['confirmationbody'] = 'Öffne diesen Link innerhalb von 24 Stunden auf einem beliebigen Gerät und lege dein Passwort fest: {$a}';
$string['conversiondoneauto'] = 'Dein dauerhaftes Konto ist bereit. Du bist jetzt angemeldet.';
$string['otheraccount'] = 'Melde dich zuerst vom anderen Konto ab und öffne den Bestätigungslink erneut.';
$string['regularsignup'] = 'Reguläres Konto erstellen';
$string['cleanup_unused'] = 'Aufbewahrung ungenutzter TAN-Konten';
$string['cleanup_progress'] = 'Aufbewahrung bei relevantem Lernfortschritt';
$string['progress_threshold'] = 'Mindestzahl unterschiedlicher Aktivitäten mit nachweisbarem Fortschritt';
$string['cleanup_dryrun'] = 'Kontolöschung simulieren (keine Löschung)';
$string['global_generate_limit'] = 'Plattformweites TAN-Erstellungslimit je 15 Minuten';
$string['cleanup_inactivity'] = 'Aufbewahrung bei begonnener Lernaktivität';
$string['cleanup_inactivity_desc'] = 'Inaktivitätsfrist. Null deaktiviert die gesamte automatische Kontolöschung.';
$string['targetcourseid_desc'] = 'Optionale Kurs-ID. Null oder die Startseite bedeutet kein Standardkurs. Explizite Kurslinks haben Vorrang.';
$string['login_max_attempts'] = 'Maximale fehlgeschlagene TAN-Anmeldungen je IP';
$string['login_max_attempts_desc'] = 'Nur fehlgeschlagene Authentifizierungen werden gezählt.';
