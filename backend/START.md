# Backend starten

```bash
cd /Volumes/Docker/webserver/bookingfux
docker compose up -d mysql redis
cd backend
php bin/console doctrine:migrations:migrate --no-interaction
php -S 127.0.0.1:8081 -t public public/index.php
```

Die Compose-Datei bindet MySQL auf Port `3307` und Redis auf `6380`, damit lokale Standardports nicht überschrieben werden.

Der vollständige Stack startet mit `docker compose up --build` und stellt das Frontend auf `http://localhost:8090` sowie die API auf `http://localhost:8081` bereit. Port 8080 war auf dem Entwicklungsrechner bereits belegt.
