import React, { useEffect, useRef, useState } from "react";
import { createRoot } from "react-dom/client";
import {
  Phone,
  LayoutDashboard,
  CalendarDays,
  Users,
  Car,
  Settings,
  BookOpen,
  Mic,
  PhoneCall,
  ArrowUpRight,
  MoreHorizontal,
  Clock3,
  CheckCircle2,
  AlertCircle,
  Volume2,
  Send,
  Languages,
  Menu,
  ChevronRight,
} from "lucide-react";
import { bookingApi } from "./api";
import "./styles.css";
import "./workspace.css";
import "./data-panel.css";
import "./form.css";

const nav = [
  ["Übersicht", LayoutDashboard],
  ["Live Call Center", PhoneCall],
  ["Kalender", CalendarDays],
  ["Kunden", Users],
  ["Fahrzeuge", Car],
  ["KI-Assistent", Mic],
] as const;
const dashboardDate = new Date();
const dashboardDateIso = dashboardDate.toISOString().slice(0, 10);
const dashboardDateLabel = new Intl.DateTimeFormat("de-DE", { weekday: "long", day: "numeric", month: "long", year: "numeric" }).format(dashboardDate);
function App() {
  const [active, setActive] = useState("Übersicht");
  const [connected, setConnected] = useState(false);
  const [call, setCall] = useState(true);
  const [showToast, setShowToast] = useState(false);
  const [audioError, setAudioError] = useState("");
  const audioStream = useRef<MediaStream | null>(null);
  const [apiStatus, setApiStatus] = useState<"checking" | "online" | "offline">("checking");
  const [toolCount, setToolCount] = useState(0);
  const [metrics, setMetrics] = useState({ active_calls: 3, appointments_today: 18, callback_requests_open: 4 });
  const [telephony, setTelephony] = useState({ provider: "test", connected: false });
  const [appointments, setAppointments] = useState<Array<[string, string, string, string, string]>>([]);
  useEffect(() => {
    bookingApi.health()
      .then(() => setApiStatus("online"))
      .catch(() => setApiStatus("offline"));
    bookingApi.tools()
      .then((data) => setToolCount(Object.keys(data.tools).length))
      .catch(() => setToolCount(0));
  }, []);
  useEffect(() => {
    bookingApi.demoMetrics().then((data) => {
      setMetrics(data.metrics);
      setCall(data.metrics.active_calls > 0);
    }).catch(() => undefined);
  }, []);
  useEffect(() => {
    bookingApi.telephonyStatus().then((data) => setTelephony(data)).catch(() => undefined);
  }, []);
  useEffect(() => {
    bookingApi.demoAppointments(dashboardDateIso).then((data) => {
      if (data.appointments.length > 0) {
        setAppointments(data.appointments.map((item) => [
          new Date(item.starts_at).toLocaleTimeString("de-DE", { hour: "2-digit", minute: "2-digit" }),
          item.service,
          item.customer_name,
          item.registration || "Demo-Ressource",
          item.status,
        ] as [string, string, string, string, string]));
      }
    }).catch(() => undefined);
  }, []);
  const startTest = async () => {
    setAudioError("");
    if (connected) {
      audioStream.current?.getTracks().forEach((track) => track.stop());
      audioStream.current = null;
      setConnected(false);
    } else {
      try {
        audioStream.current = await navigator.mediaDevices.getUserMedia({ audio: true });
        setConnected(true);
      } catch (error) {
        setAudioError(error instanceof DOMException && error.name === "NotAllowedError" ? "Mikrofonzugriff wurde nicht freigegeben." : "Mikrofon konnte nicht geöffnet werden.");
      }
    }
    setShowToast(true);
    setTimeout(() => setShowToast(false), 2200);
  };
  const transferCall = () => { setCall(false); setShowToast(true); setTimeout(() => setShowToast(false), 2200); };
  return (
    <div className="app">
      <aside>
        <div className="brand">
          <div className="logo">
            <Phone size={18} />
          </div>
          <div>
            <b>
              Booking<span>FUX</span>
            </b>
            <small>Voice Operations</small>
          </div>
        </div>
        <div className="workspace">
          <div className="avatar">WN</div>
          <div>
            <b>Werkstatt Nord</b>
            <small>Hauptstandort</small>
          </div>
          <ChevronRight size={15} />
        </div>
        <nav>
          {nav.map(([label, Icon]) => (
            <button
              className={active === label ? "selected" : ""}
              onClick={() => setActive(label)}
              key={label}
            >
              <Icon size={17} />
              <span>{label}</span>
              {label === "Live Call Center" && <i>3</i>}
            </button>
          ))}
        </nav>
        <div className="nav-foot">
          <button onClick={() => setActive("Wissensdatenbank")}>
            <BookOpen size={17} />
            <span>Wissensdatenbank</span>
          </button>
          <button onClick={() => setActive("Einstellungen")}>
            <Settings size={17} />
            <span>Einstellungen</span>
          </button>
        </div>
        <div className="connection">
          <span className={apiStatus === "online" ? "dot live" : "dot"}></span>
          <div>
                <b>{apiStatus === "online" ? "API verbunden" : apiStatus === "offline" ? "API nicht erreichbar" : "API wird geprüft"}</b>
            <small>
              {apiStatus === "online" ? `${toolCount} Voice-Tools · ${telephony.connected ? telephony.provider + " verbunden" : telephony.provider + " Testmodus"}` : "Telefonie-Status wird geprüft"}
            </small>
          </div>
        </div>
      </aside>
      <main>
        <header>
          <div>
            <h1>
              {active === "Übersicht" ? "Guten Morgen, Werkstatt Nord" : active}
            </h1>
            <p>
              {dashboardDateLabel} <span className="sep">·</span> Alle
              Systeme im Blick
            </p>
          </div>
          <div className="head-actions">
            <button className="icon-btn">
              <Languages size={17} />
              <span>DE</span>
            </button>
            <button className="profile">AS</button>
          </div>
        </header>
        <section className="stats">
          <Stat
            label="Aktive Anrufe"
            value={String(metrics.active_calls)}
            change="+1 gerade eben"
            color="blue"
          />
          <Stat
            label="Termine heute"
            value={String(metrics.appointments_today)}
            change="6 noch frei"
            color="green"
          />
          <Stat
            label="Rückrufanfragen"
            value={String(metrics.callback_requests_open)}
            change="2 offen"
            color="amber"
          />
          <Stat
            label="Buchungsquote"
            value="72%"
            change="+8,4% diese Woche"
            color="violet"
          />
        </section>
        {active === "Übersicht" ? <div className="grid">
          <section className="panel calls">
            <div className="panel-head">
              <div>
                <h2>Live Call Center</h2>
                <p>Echtzeitübersicht deiner Gespräche</p>
              </div>
              <button className="outline" onClick={startTest}>
                <Mic size={15} />
                {connected ? "Test beenden" : "Browser-Test"}
              </button>
            </div>
            {call ? (
              <div className="call-card">
                <div className="call-top">
                  <div className="caller">
                    <div className="caller-avatar">AK</div>
                    <div>
                      <h3>
                        Anna Keller{" "}
                        <span className="live-badge">
                          <span />
                          LIVE
                        </span>
                      </h3>
                      <p>
                        <Phone size={13} /> +49 171 284 93 10 <span>·</span> vor
                        02:41 Min.
                      </p>
                    </div>
                  </div>
                  <button className="more">
                    <MoreHorizontal size={18} />
                  </button>
                </div>
                <div className="call-body">
                  <div className="caller-details">
                    <Detail label="Anliegen" value="Bremsen prüfen" />
                    <Detail label="Fahrzeug" value="VW Golf VIII · 2021" />
                    <Detail label="Sprache" value="Deutsch" />
                    <Detail
                      label="KI-Status"
                      value="Daten werden erfasst"
                      green
                    />
                  </div>
                  <div className="wave">
                    <div className="wave-label">
                      <span>
                        <Volume2 size={14} /> Gespräch läuft
                      </span>
                      <small>02:41</small>
                    </div>
                    <div className="bars">
                      {Array.from({ length: 42 }, (_, i) => (
                        <i
                          key={i}
                          style={{
                            height: `${18 + Math.abs(Math.sin(i * 1.7)) * 42 + (i % 4) * 8}px`,
                          }}
                        />
                      ))}
                    </div>
                  </div>
                </div>
                <div className="call-actions">
                  <button className="primary" onClick={() => setCall(false)}>
                    <CheckCircle2 size={16} />
                    Termin anbieten
                  </button>
                  <button className="outline" onClick={transferCall}>
                    <ArrowUpRight size={16} />
                    Weiterleiten
                  </button>
                  <button className="danger" onClick={() => setCall(false)}>
                    <Phone size={16} />
                    Beenden
                  </button>
                </div>
              </div>
            ) : (
              <div className="empty">
                <CheckCircle2 size={22} />
                <b>Gespräch abgeschlossen</b>
                <span>Die Zusammenfassung wurde gespeichert.</span>
                <button className="outline" onClick={() => setCall(true)}>
                  Demo-Anruf zurücksetzen
                </button>
              </div>
            )}
            <div className="call-list">
              <h3>
                Weitere Gespräche <span>{metrics.active_calls > 0 ? "2 warten" : "keine weiteren"}</span>
              </h3>
              {metrics.active_calls > 0 ? <><div className="mini-row">
                <div className="mini-avatar yellow">MS</div>
                <div>
                  <b>Michael Stein</b>
                  <small>Reifenwechsel · wartet seit 00:38</small>
                </div>
                <span className="waiting">Wartend</span>
              </div><div className="mini-row">
                <div className="mini-avatar purple">JB</div>
                <div>
                  <b>Julia Brandt</b>
                  <small>Rückrufanfrage · Deutsch</small>
                </div>
                <span className="muted">Eingehend</span>
              </div></> : <div className="empty"><CheckCircle2 size={18}/><span>Keine weiteren Gespräche im Eingang.</span></div>}
            </div>
          </section>
          <aside className="right">
            <section className="panel day">
              <div className="panel-head">
                <div>
                  <h2>Heute</h2>
                  <p>{new Intl.DateTimeFormat("de-DE", { weekday: "long", day: "numeric", month: "long" }).format(dashboardDate)}</p>
                </div>
                <button className="icon-btn">
                  <CalendarDays size={16} />
                </button>
              </div>
              <div className="timeline">
                {appointments.map(([time, title, name, room, status]) => (
                  <div className="appointment" key={time}>
                    <time>{time}</time>
                    <div className="line">
                      <span
                        className={status === "pending" ? "pending" : ""}
                      ></span>
                    </div>
                    <div className="appt-info">
                      <b>{title}</b>
                      <small>
                        {name} <span>·</span> {room}
                      </small>
                    </div>
                    <CheckCircle2
                      size={15}
                      className={status === "pending" ? "hidden" : "ok"}
                    />
                  </div>
                ))}
              </div>
              <button
                className="full-link"
                onClick={() => setActive("Kalender")}
              >
                Kalender öffnen <ArrowUpRight size={14} />
              </button>
            </section>
            <section className="panel assistant">
              <div className="assistant-top">
                <div className="assistant-icon">
                  <Mic size={18} />
                </div>
                <div>
                  <h2>KI-Assistent</h2>
                  <p>BookingFUX Voice Agent</p>
                </div>
                <span className="status">
                  <span />
                  Bereit
                </span>
              </div>
              <div className="assistant-stats">
                <div>
                  <span>Gespräche heute</span>
                  <b>24</b>
                </div>
                <div>
                  <span>Ø Gesprächsdauer</span>
                  <b>03:18</b>
                </div>
              </div>
              <button
                className="full-link"
                onClick={() => setActive("KI-Assistent")}
              >
                Assistent konfigurieren <ArrowUpRight size={14} />
              </button>
            </section>
            <section className="notice">
              <AlertCircle size={17} />
              <div>
                <b>{telephony.connected ? `${telephony.provider} verbunden` : `${telephony.provider.toUpperCase()} noch nicht verbunden`}</b>
                <span>
                  Verbinde eine Rufnummer für echte eingehende Anrufe.
                </span>
              </div>
              <button onClick={() => setActive("Einstellungen")}>
                Einrichten
              </button>
            </section>
          </aside>
        </div> : <WorkspaceView active={active} onNavigate={setActive} />}
      </main>
      {showToast && (
        <div className="toast">
          <CheckCircle2 size={17} />
          {audioError || `Browser-Testmodus ${connected ? "gestartet" : "beendet"}`}
        </div>
      )}
    </div>
  );
}
function Stat({
  label,
  value,
  change,
  color,
}: {
  label: string;
  value: string;
  change: string;
  color: string;
}) {
  return (
    <div className="stat">
      <div className={`stat-icon ${color}`}>
        <PhoneCall size={16} />
      </div>
      <div>
        <span>{label}</span>
        <b>{value}</b>
        <small>{change}</small>
      </div>
    </div>
  );
}
function Detail({
  label,
  value,
  green,
}: {
  label: string;
  value: string;
  green?: boolean;
}) {
  return (
    <div>
      <span>{label}</span>
      <b className={green ? "green" : ""}>{value}</b>
    </div>
  );
}
function WorkspaceView({ active, onNavigate }: { active: string; onNavigate: (value: string) => void }) {
  const [rows, setRows] = useState<Array<Record<string, string | number | undefined>>>([]);
  const [loading, setLoading] = useState(false);
  const [loadError, setLoadError] = useState("");
  useEffect(() => {
    const loader = active === "Kunden" ? bookingApi.demoCustomers().then((data) => data.customers) : active === "Fahrzeuge" ? bookingApi.demoVehicles().then((data) => data.vehicles) : active === "Kalender" ? bookingApi.demoAppointments(dashboardDateIso).then((data) => data.appointments) : Promise.resolve([]);
    setLoading(active === "Kunden" || active === "Fahrzeuge" || active === "Kalender"); setLoadError("");
    loader.then((data) => setRows(data as Array<Record<string, string | number | undefined>>)).catch(() => { setRows([]); setLoadError("Daten konnten nicht geladen werden."); }).finally(() => setLoading(false));
  }, [active]);
  const views: Record<string, { title: string; description: string; items: string[] }> = {
    "Live Call Center": { title: "Live Call Center", description: "Gespräche, Warteschlange und Browser-Testmodus", items: ["Aktive Gespräche", "Wartende Anrufe", "Mitarbeiterübernahme"] },
    Kalender: { title: "Kalender", description: "Termine und Verfügbarkeiten der Werkstatt", items: ["Tagesansicht", "Freie Termine prüfen", "Terminreservierung"] },
    Kunden: { title: "Kunden", description: "Kundenstammdaten aus dem BookingFUX-Mandanten", items: ["Kundensuche", "Neuen Kunden erfassen", "Kontaktdaten aktualisieren"] },
    Fahrzeuge: { title: "Fahrzeuge", description: "Fahrzeuge, Kennzeichen und Servicehistorie", items: ["Fahrzeugsuche", "Fahrzeug anlegen", "Kundenfahrzeuge verwalten"] },
    "KI-Assistent": { title: "KI-Assistent", description: "Voice-Agent-Konfiguration und erlaubte Werkzeuge", items: ["Sprachen und Begrüßung", "21 Voice-Tools", "Browser-Mikrofon-Test"] },
    Wissensdatenbank: { title: "Wissensdatenbank", description: "Freigegebene Informationen für den Voice-Agent", items: ["FAQs", "Dienstleistungen", "Öffnungszeiten und Unternehmensdaten"] },
    Einstellungen: { title: "Einstellungen", description: "Mandant, Telefonie und Integrationsstatus", items: ["Mandant Werkstatt Nord", "Telefonie: Testmodus", "Integrationen verbinden"] },
  };
  const view = views[active] ?? views.Übersicht;
  const columns = active === "Kunden" ? ["name", "phone", "email"] : active === "Fahrzeuge" ? ["registration", "make", "model", "year", "customer_name"] : active === "Kalender" ? ["starts_at", "service", "customer_name", "status"] : [];
  return <section className="workspace-view">
    {active === "Kunden" && <DemoCustomerForm onCreated={() => setLoadError("")} />}
    {active === "Fahrzeuge" && <DemoVehicleForm />}
    {active === "Kalender" && <DemoBookingForm />}
    <div className="panel workspace-hero"><div><h2>{view.title}</h2><p>{view.description}</p></div><span className="status"><span /> Bereit</span></div>
    {(loading || loadError || columns.length > 0) && <div className="panel data-panel"><h3>{active === "Kalender" ? "Termine heute" : active}</h3>{loading ? <p>Daten werden geladen …</p> : loadError ? <p className="error-text">{loadError}</p> : rows.length === 0 ? <p>Keine Einträge vorhanden.</p> : <div className="data-table">{rows.map((row, index) => <div className="data-row" key={String(row.id ?? index)}>{columns.map((column) => <span key={column}><small>{column.replaceAll("_", " ")}</small><b>{column === "starts_at" && row[column] ? new Date(String(row[column])).toLocaleString("de-DE") : String(row[column] ?? "—")}</b></span>)}</div>)}</div>}</div>}
    <div className="workspace-cards">{view.items.map((item, index) => <button className="panel action-card" key={item} onClick={() => index === 0 && active === "Kalender" ? onNavigate("Kalender") : undefined}><b>{item}</b><small>{active === "Kalender" ? ["Termine nach Datum filtern", "Freie Slots aus der Buchungslogik", "Reservierung mit Doppelbuchungsschutz"][index] : active === "Kunden" ? ["Nach Name oder Telefonnummer suchen", "Name, Telefon und E-Mail erfassen", "Mandantengetrennte Stammdaten"][index] : active === "Fahrzeuge" ? ["Kennzeichen und VIN suchen", "Fahrzeug dem Kunden zuordnen", "Marke, Modell und Baujahr"][index] : active === "Live Call Center" ? ["Aktive Anrufe und Gesprächsdaten", "Warteschlange und Rückrufanfragen", "Übergabe an Mitarbeiter"][index] : active === "KI-Assistent" ? ["Mehrsprachige Begrüßung und Stimme", "Serverseitig validierte Werkzeuge", "Mikrofon-Test im Browser"][index] : active === "Wissensdatenbank" ? ["FAQs und freigegebene Dokumente", "Dienstleistungskatalog", "Öffnungszeiten und Regeln"][index] : ["Mandant und Rollen", "SIP_PROVIDER=test · keine Live-Rufnummer", "Provider-Integrationen"][index]}</small><ArrowUpRight size={15} /></button>)}</div>
  </section>;
}
function DemoBookingForm() {
  const [service, setService] = useState("Inspektion"); const [time, setTime] = useState("15:00"); const [message, setMessage] = useState("");
  const submit = async (event: React.FormEvent) => { event.preventDefault(); setMessage(""); const date = dashboardDateIso; const starts = `${date} ${time}:00`; const end = new Date(`${date}T${time}:00`); end.setMinutes(end.getMinutes() + 45); try { await bookingApi.reserveDemo({ customer_id: "demo-customer-anna", vehicle_id: "demo-vehicle-golf", service, starts_at: starts, ends_at: `${date} ${end.toTimeString().slice(0, 8)}` }); setMessage("Termin reserviert"); } catch { setMessage("Termin nicht verfügbar oder bereits belegt"); } };
  return <form className="panel customer-form" onSubmit={submit}><h3>Demo-Termin reservieren</h3><div><select value={service} onChange={(event) => setService(event.target.value)}><option>Inspektion</option><option>Reifenwechsel</option><option>Diagnose</option></select><input required type="time" value={time} onChange={(event) => setTime(event.target.value)} /><button className="primary" type="submit">Termin reservieren</button></div><small>{message || `Für heute, ${dashboardDateLabel}`}</small></form>;
}
function DemoVehicleForm() {
  const [registration, setRegistration] = useState(""); const [make, setMake] = useState(""); const [model, setModel] = useState(""); const [year, setYear] = useState(""); const [message, setMessage] = useState("");
  const submit = async (event: React.FormEvent) => { event.preventDefault(); setMessage(""); try { await bookingApi.createVehicle({ customer_id: "demo-customer-anna", registration, make, model, year: year ? Number(year) : undefined }); setRegistration(""); setMake(""); setModel(""); setYear(""); setMessage("Fahrzeug angelegt"); } catch { setMessage("Fahrzeug konnte nicht angelegt werden"); } };
  return <form className="panel customer-form" onSubmit={submit}><h3>Demo-Fahrzeug erfassen</h3><div><input required value={registration} onChange={(event) => setRegistration(event.target.value)} placeholder="Kennzeichen" /><input required value={make} onChange={(event) => setMake(event.target.value)} placeholder="Hersteller" /><input required value={model} onChange={(event) => setModel(event.target.value)} placeholder="Modell" /><input value={year} onChange={(event) => setYear(event.target.value)} placeholder="Baujahr" inputMode="numeric" /><button className="primary" type="submit">Speichern</button></div><small>Zuordnung im Testmodus: Anna Keller{message ? ` · ${message}` : ""}</small></form>;
}
function DemoCustomerForm({ onCreated }: { onCreated: () => void }) {
  const [name, setName] = useState("");
  const [phone, setPhone] = useState("");
  const [email, setEmail] = useState("");
  const [message, setMessage] = useState("");
  const submit = async (event: React.FormEvent) => {
    event.preventDefault(); setMessage("");
    try { await bookingApi.createCustomer({ name, phone, email: email || undefined }); setName(""); setPhone(""); setEmail(""); setMessage("Kunde angelegt"); onCreated(); }
    catch { setMessage("Kunde konnte nicht angelegt werden"); }
  };
  return <form className="panel customer-form" onSubmit={submit}><h3>Demo-Kunden erfassen</h3><div><input required value={name} onChange={(event) => setName(event.target.value)} placeholder="Name" /><input required value={phone} onChange={(event) => setPhone(event.target.value)} placeholder="Telefon" /><input value={email} onChange={(event) => setEmail(event.target.value)} placeholder="E-Mail optional" /><button className="primary" type="submit">Speichern</button></div>{message && <small>{message}</small>}</form>;
}
createRoot(document.getElementById("root")!).render(<App />);
