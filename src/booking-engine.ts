export type AvailabilitySlot = { start: string; end: string; resource: string; available: boolean };

/** Demo-only availability boundary. Production must call a tenant-scoped API transaction. */
export const demoAvailability: AvailabilitySlot[] = [
  { start: '11:45', end: '12:30', resource: 'Hebebühne 1', available: true },
  { start: '13:15', end: '14:00', resource: 'Werkstatt 2', available: true },
  { start: '14:30', end: '15:15', resource: 'Hebebühne 2', available: false },
];

export function reserveDemoSlot(slot: AvailabilitySlot) {
  if (!slot.available) throw new Error('Dieser Termin ist nicht verfügbar.');
  return { status: 'reserved' as const, confirmation: `DEMO-${slot.start.replace(':', '')}`, slot };
}
