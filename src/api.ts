export type AvailabilitySlot = { starts_at: string; ends_at: string; resource: string };
export type DashboardAppointment = { id: string; service: string; starts_at: string; ends_at: string; status: string; customer_name: string; registration?: string; make?: string; model?: string };
export type DemoCustomer = { id: string; name: string; phone: string; email?: string };
export type DemoVehicle = { id: string; registration: string; make: string; model: string; year?: number; customer_name: string };
const baseUrl = import.meta.env.VITE_API_BASE_URL ?? '';
async function request<T>(path: string, init?: RequestInit): Promise<T> {
  const response = await fetch(`${baseUrl}${path}`, { ...init, headers: { 'Content-Type': 'application/json', ...(init?.headers ?? {}) } });
  if (!response.ok) throw new Error((await response.json().catch(() => null))?.error ?? `API error ${response.status}`);
  return response.json() as Promise<T>;
}
export const bookingApi = {
  health: () => request<{ status: string }>('/api/health'),
  tools: () => request<{ tools: Record<string, unknown> }>('/api/voice/tools'),
  demoAppointments: (date: string) => request<{ appointments: DashboardAppointment[]; date: string; mode: string }>(`/api/demo/appointments?date=${encodeURIComponent(date)}`),
  demoCustomers: () => request<{ customers: DemoCustomer[]; mode: string }>('/api/demo/customers'),
  demoVehicles: () => request<{ vehicles: DemoVehicle[]; mode: string }>('/api/demo/vehicles'),
  createCustomer: (body: { name: string; phone: string; email?: string }) => request<{ id: string; status: string }>('/api/customers', { method: 'POST', headers: { 'X-Tenant-Id': 'demo-tenant' }, body: JSON.stringify(body) }),
  createVehicle: (body: { customer_id: string; registration: string; make: string; model: string; year?: number }) => request<{ id: string; status: string }>('/api/vehicles', { method: 'POST', headers: { 'X-Tenant-Id': 'demo-tenant' }, body: JSON.stringify(body) }),
  reserveDemo: (body: Record<string, unknown>) => request<{ id: string; status: string }>('/api/appointments', { method: 'POST', headers: { 'X-Tenant-Id': 'demo-tenant' }, body: JSON.stringify(body) }),
  demoMetrics: () => request<{ metrics: { active_calls: number; appointments_today: number; callback_requests_open: number }; mode: string }>('/api/demo/dashboard/metrics'),
  telephonyStatus: () => request<{ provider: string; mode: string; connected: boolean }>('/api/telephony/status'),
  availability: (tenantId: string, date: string) => request<{ slots: AvailabilitySlot[] }>(`/api/appointments/availability?date=${encodeURIComponent(date)}`, { headers: { 'X-Tenant-Id': tenantId } }),
  reserve: (tenantId: string, body: Record<string, unknown>) => request<{ id: string; status: string }>('/api/appointments', { method: 'POST', headers: { 'X-Tenant-Id': tenantId }, body: JSON.stringify(body) }),
};
