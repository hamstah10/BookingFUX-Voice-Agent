# KI-Agent Designer

Der typisierte Konfigurationskern liegt in `src/agent-config.ts`. Er trennt Unternehmenskontext, Begrüßung, Sprachen, erlaubte Werkzeuge und Weiterleitungsregeln. Vor einer produktiven Speicherung müssen die Werte serverseitig tenant-scoped validiert und versioniert werden.

Die Realtime-Stimme und Modell-ID bleiben konfigurierbar, da Verfügbarkeit und offizielle Modellnamen vor der Anbindung geprüft werden müssen.
