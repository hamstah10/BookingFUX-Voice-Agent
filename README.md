# BookingFUX Voice Agent

Lokaler v0.2-Testmodus für eine mandantenfähige KI-Telefonzentrale für Werkstätten. Dashboard und Booking-API laufen gegen MySQL; SIP, OpenAI Realtime und externe Benachrichtigungsprovider sind noch nicht verbunden.

## Start

```bash
npm install
npm run dev
```

Die lokale URL ist anschließend die von Vite ausgegebene Adresse, üblicherweise `http://localhost:5173`.

## Docker-Stack

```bash
docker compose up --build -d
```

- Dashboard: `http://localhost:8090`
- API direkt: `http://localhost:8081`
- API über den Dashboard-Same-Origin-Proxy: `http://localhost:8090/api/*`
- MySQL: `localhost:3307`
- Redis: `localhost:6380`

Validierung:

```bash
bash scripts/smoke-api.sh
(cd backend && composer test)
npm run build
```

## Docker-Server / Produktion

Für einen separaten Docker-Server ist `docker-compose.server.yml` vorgesehen.
Es veröffentlicht nur HTTP/HTTPS über Caddy; MySQL und Redis bleiben intern.
Caddy stellt automatisch TLS für die konfigurierte Domain bereit.

```bash
cp .env.server.example .env
# BOOKINGFUX_DOMAIN und alle CHANGE_ME-Werte setzen
chmod +x deploy-server.sh
./deploy-server.sh
```

Voraussetzungen: Docker Engine mit Compose v2, DNS auf den Server und offene
Ports 80/443. Daten liegen in den Docker-Volumes für MySQL, Redis und Caddy.
Der initiale Betrieb bleibt mit `SIP_PROVIDER=test` im sicheren Testmodus.

## Implementiert

- v0.1: App-Shell, Demo-Mandant Werkstatt Nord, Dashboard-Kennzahlen, Navigation, responsive Dark-UI.
- v0.2: Live-Call-Ansicht, Browser-Testmodus, Gesprächsdaten, Waveform-Simulation, Übergabe-/Termin-/Abschlusszustände.
- v0.3: Demo-Verfügbarkeitsmodell und reservierbarer Slot-Vertrag in `src/booking-engine.ts`.
- v0.4: Austauschbarer SIP-Adaptervertrag mit lokalem Testadapter.
- v0.5: Typisierter Agent-Designer-Konfigurationskern mit Sprach- und Toolvalidierung.
- Backend: Symfony-Kernel mit `/api/health`, `/api/realtime/config`, Kalender-/Kunden-/Fahrzeug-/Service-Endpunkten und tenant-geschütztem Voice-Tool-Endpunkt.
- 21 serverseitig validierte Voice-Tools mit MySQL-Persistenz, transaktionaler Terminreservierung und Call-Zusammenfassungen.
- Testmodus-Dashboard-Read-Endpunkte laden Kennzahlen und Termine aus dem Demo-Tenant; sie sind außerhalb von `SIP_PROVIDER=test` deaktiviert.
- Hinweis: Symfony 7.4 ist die installierbare Kompatibilitätsbasis; Symfony 8 bleibt ein späteres Upgrade-Ziel, sobald Doctrine Bundle es unterstützt.
- Lokale Infrastruktur: `docker-compose.yml` und [Backend-Startanleitung](backend/START.md).
- MySQL-/Redis-Testlauf erfolgreich: Migrationen ausgeführt, Reservierung angelegt, Doppelbuchung mit `409` abgewiesen und Webhook-Idempotenz geprüft.
- Realtime-Konfiguration abrufbar über `/api/realtime/config`; ohne API-Key bleibt der Modus sicher auf `test`.
- Designreferenz: `design-reference.png`.

## Nicht verbunden / Blocker

- Keine vorhandenen BookingFUX-Repositories oder CRMFUX-Schnittstellen gefunden.
- Keine OpenAI-, SIP-, Twilio-, Kalender- oder externen Provider-Zugangsdaten vorhanden.
- `GPT-Realtime-2.1` ist als konfigurierbarer Modellname hinterlegt; die Live-Verfügbarkeit muss beim Provider geprüft werden.
- Die lokalen Demo-Daten dürfen nicht als produktive Termine oder Kundendaten verwendet werden.
