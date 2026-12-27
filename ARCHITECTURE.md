# Architektur (Zielbild)

Das Frontend ist React/Vite. Das Backend liegt unter `backend/` und nutzt aktuell Symfony 7.4, weil die derzeit auflösbare Doctrine-Bundle-Version Symfony 8 noch nicht unterstützt. Es beginnt mit einem tenant-scoped Voice-Tool-Registry-Vertrag. KI-Werkzeuge dürfen ausschließlich serverseitig über validierte JSON-Schemas aufgerufen werden. SIP wird hinter einem austauschbaren Gateway-Adapter gekapselt; Webhooks werden signiert und idempotent verarbeitet.

Geplante Grenzen: `ui/` für gemeinsame Komponenten, `features/calls`, `features/booking`, `features/agent`, `api/` für TanStack-Query-Clients und `server/` für Symfony-Controller, Messenger und Tool-Handler.
