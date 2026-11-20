// @ts-nocheck
import { api } from '@/utils/auth';

export interface CalendarSlotItem {
    id: number;
    reference?: string;
    patient_name: string;
    service_name?: string;
    booking_date: string;
    booking_time: string;
    status_code: string;
    status_label?: string;
}

export interface CalendarResponse {
    success: boolean;
    date?: string;
    bookings?: CalendarSlotItem[];
    [key: string]: unknown;
}

/** GET /api/v1/partner/calendar */
export async function getPartnerCalendar(params?: {
    date?: string;
    start_date?: string;
    end_date?: string;
}): Promise<CalendarResponse> {
    const response = await api.get<CalendarResponse>('/partner/calendar', { params });
    return response.data;
}
