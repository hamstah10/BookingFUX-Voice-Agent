# Changelog

## 0.2.0 – Voice Engine / Booking API

- 21 serverseitig validierte Voice-Tools mit Tenant-Prüfung.
- Buchungen, Verfügbarkeit, Kunden, Fahrzeuge, Rückrufe, Serviceanfragen und Call-Zusammenfassungen persistieren in MySQL.
- `end_call` beendet Sessions transaktional und erzeugt eine strukturierte Zusammenfassung.
- Browser-Test fordert echten Mikrofonzugriff an; SIP und OpenAI bleiben im eindeutig markierten Testmodus.
- Realtime-Konfiguration enthält Modell, unterstützte Sprachen und deaktivierte Audioaufzeichnung als Standard.
- Dashboard-Kennzahlen und Live-Call-Leerzustand werden aus dem Testdatenbestand geladen.
- API-Smoke-Tests, PHPUnit und Container-Lint wurden nach den Änderungen ausgeführt.

## 0.1.0 – Foundation / Voice UI

- Initiales BookingFUX-Dashboard mit Demo-Mandant.
- Live-Call-Center und Browser-Testmodus als lokale Simulation.
- Responsive Layout und dokumentierter Integrationsstatus.
## 0.2.1 - Lokaler Docker-Serverbetrieb

- Lokalen Docker-Compose-Stack frisch gebaut und gestartet.
- MySQL-Migrationen bis `Version20261225000700` erfolgreich ausgeführt.
- Doppelte `call_summaries`-Migration als reservierte, idempotente Migration korrigiert.
- Verifiziert: Frontend HTTP 200, API Health `status=ok`, MySQL healthy, PHPUnit 4 Tests / 88 Assertions.
- Portainer-/GitHub-Deployment-Dateien und private Repository-Veröffentlichung ergänzt.

