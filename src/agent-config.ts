export const supportedLanguages = ['de', 'en', 'pl', 'tr', 'ro', 'bg', 'ru', 'uk', 'fr', 'ar', 'it', 'pt'] as const;
export type AgentLanguage = typeof supportedLanguages[number];

export type AgentConfig = {
  name: string;
  voice: string;
  primaryLanguage: AgentLanguage;
  enabledLanguages: AgentLanguage[];
  greeting: string;
  companyContext: string;
  allowedTools: string[];
  transferRule: string;
  callbackRule: string;
  maxCallMinutes: number;
};

export const defaultAgentConfig: AgentConfig = {
  name: 'BookingFUX Werkstatt-Assistent',
  voice: 'Konfigurierbar nach Realtime-Verfügbarkeit',
  primaryLanguage: 'de',
  enabledLanguages: ['de', 'en'],
  greeting: 'Guten Tag, Sie sind mit der Werkstatt Nord verbunden. Ich bin der KI-Assistent. Wie kann ich Ihnen helfen?',
  companyContext: 'Werkstatt Nord, Hauptstandort. Keine verbindlichen Diagnosen oder Preiszusagen.',
  allowedTools: ['get_business_information', 'get_opening_hours', 'get_services', 'check_availability', 'reserve_appointment', 'create_callback_request', 'transfer_call', 'end_call'],
  transferRule: 'Bei sicherheitskritischen Problemen oder ausdrücklichem Wunsch an qualifiziertes Personal weiterleiten.',
  callbackRule: 'Wenn kein Mitarbeiter erreichbar ist, Rückruf anbieten und Anliegen strukturiert erfassen.',
  maxCallMinutes: 12,
};

export function validateAgentConfig(config: AgentConfig) {
  if (!config.name.trim() || !config.greeting.trim()) throw new Error('Name und Begrüßung sind erforderlich.');
  if (config.enabledLanguages.length === 0 || !config.enabledLanguages.includes(config.primaryLanguage)) throw new Error('Die Primärsprache muss aktiviert sein.');
  if (config.maxCallMinutes < 1 || config.maxCallMinutes > 60) throw new Error('Gesprächslimit muss zwischen 1 und 60 Minuten liegen.');
  return true;
}
