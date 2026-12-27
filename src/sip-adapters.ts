export type SipProvider = 'openai' | 'twilio' | 'asterisk' | 'generic' | 'test';

export type CallSession = {
  id: string;
  tenantId: string;
  provider: SipProvider;
  status: 'ringing' | 'connected' | 'ended';
  startedAt: string;
};

export interface SipAdapter {
  provider: SipProvider;
  accept(session: CallSession): Promise<CallSession>;
  end(session: CallSession): Promise<CallSession>;
}

/** Local development adapter. It never opens a real phone connection. */
export class TestSipAdapter implements SipAdapter {
  provider: SipProvider = 'test';
  async accept(session: CallSession) { return { ...session, status: 'connected' as const }; }
  async end(session: CallSession) { return { ...session, status: 'ended' as const }; }
}

export function createSipAdapter(provider: SipProvider): SipAdapter {
  if (provider !== 'test') throw new Error(`${provider} ist noch nicht verbunden. Nur Testmodus ist aktiv.`);
  return new TestSipAdapter();
}
