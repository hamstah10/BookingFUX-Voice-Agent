# SIP-Adapter

v0.4 definiert einen austauschbaren Adaptervertrag in `src/sip-adapters.ts`. Der Testadapter verändert nur lokale Session-States und stellt keine Telefonverbindung her.

Produktivadapter benötigen signaturgeprüfte Webhooks, idempotente Ereignisverarbeitung, sichere Tenant-Zuordnung, Rufnummern-/Fallback-Konfiguration und Monitoring. OpenAI-SIP, Twilio, Asterisk und generische Gateways bleiben bis zur Prüfung offizieller Dokumentation und vorhandener Zugangsdaten nicht verbunden.
