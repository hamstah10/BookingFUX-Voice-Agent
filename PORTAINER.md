# BookingFUX in Portainer

## Stack anlegen

In Portainer: **Stacks → Add stack → Repository**.

- Repository: dieses BookingFUX-Repository
- Compose path: `docker-compose.server.yml`
- Branch: der gewünschte Release-Branch
- Auto-update: optional, erst nach einem getesteten Release aktivieren

Unter **Environment variables** diese Variablen anlegen:

```text
COMPOSE_PROJECT_NAME=bookingfux
BOOKINGFUX_DOMAIN=voice.example.com
MYSQL_DATABASE=bookingfux
MYSQL_USER=bookingfux
MYSQL_PASSWORD=<langes-zufälliges-passwort>
MYSQL_ROOT_PASSWORD=<anderes-langes-zufälliges-passwort>
APP_SECRET=<langes-zufälliges-secret>
APP_TENANT_TOKEN_SECRET=<langes-zufälliges-secret>
APP_WEBHOOK_SECRET=<langes-zufälliges-secret>
OPENAI_API_KEY=
OPENAI_REALTIME_MODEL=gpt-realtime-2.1
SIP_PROVIDER=test
CORS_ALLOWED_ORIGINS=https://voice.example.com
TZ=Europe/Berlin
```

Danach **Deploy the stack** auswählen. Portainer baut `api` und `frontend` aus
dem Repository und startet außerdem MySQL, Redis und Caddy. Die Daten bleiben
in den benannten Docker-Volumes erhalten.

## Voraussetzungen

- DNS der Domain zeigt auf den Docker-Server.
- TCP 80 und 443 sind zum Server geöffnet.
- Port 80/443 wird nicht bereits von einem anderen Proxy verwendet.
- Portainer läuft auf demselben Docker-Endpunkt wie der Stack.

Der Stack startet mit `SIP_PROVIDER=test`; SIP und OpenAI Realtime werden erst
nach dem Eintragen und Prüfen der Provider-Konfiguration produktiv aktiviert.
