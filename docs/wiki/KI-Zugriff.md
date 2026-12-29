# KI-Zugriff (MCP)

Ab WordPress 6.9 meldet das Plugin seine Funktionen bei der Abilities API an. Ein MCP-Plugin wie [Easy MCP AI](https://docs.easymcpai.com/) stellt sie dann einer KI wie Claude zur Verfügung. Der Turnverein Manager selbst öffnet keinen zusätzlichen Zugang zur Website.

| Bereich | Lesen | Anlegen und ändern | Löschen |
|---|---|---|---|
| [[Sportstätten]] | Adresse, Kapazität, Beschreibung | ✔ | Löscht **auch alle Trainingszeiten** der Sportstätte |
| [[Trainer]] | Kontaktdaten, Sportart, Lizenz, Bild, Gruppen | ✔ | Gruppen und Trainingszeiten bleiben erhalten |
| [[Gruppen]] | Altersbereich, Trainer, Trainingszeiten; auch nach Alter oder Trainer | ✔ | Trainingszeiten werden zu freien Slots |
| Trainingszeiten | [[Belegungsplan]] nach Sportstätte, Wochentag, Gruppe, Trainer oder nur freie Slots | ✔ | Einzelne Trainingszeit |

Beispiele:

- „Welche Gruppen gibt es für ein siebenjähriges Kind, und wann trainieren sie?“
- „Verschiebe das Kinderturnen am Dienstag auf 17:30 bis 18:30 Uhr.“
- „Welche freien Slots gibt es in der Großen Turnhalle?“

## Gut zu wissen

- **Kein Papierkorb:** Es gibt weder Entwürfe noch Revisionen. Änderungen sind sofort auf der Website sichtbar, Gelöschtes ist endgültig weg.
- **Personenbezogene Daten:** Beim Lesen der Trainer erhält die KI auch E-Mail, Telefon, Lizenz und Bild. Wer das nicht möchte, schaltet „Trainer suchen“ ab. Gruppen und Belegungsplan enthalten die Namen der Trainer.
- **Überschneidungen:** Trainingszeiten, die sich in derselben Sportstätte überschneiden, werden wie im Backend gespeichert. Die KI bekommt sie aber als Warnung gemeldet.

## Einschalten

Unter **Easy MCP AI → Tools** werden die Funktionen ein- und ausgeschaltet. In der Standardeinstellung sind nur die vier Lesefunktionen automatisch an.

Erscheinen die neuen Funktionen nicht im laufenden Chat, einen neuen Chat beginnen.

## Rechte

Es gelten dieselben Rechte wie im Backend: Nur Benutzer mit der Berechtigung `manage_options`, standardmäßig Administratoren, dürfen die Funktionen nutzen.
