import { api } from '../../_api-client/api-client.api';
import type { BookingStatusCode, PartnerLang } from './booking.api';

export interface CalendarEventItem {
    id: number;
    reference: string;
    date: string | null;
    time: string | null;
    status_code: BookingStatusCode | null;
    status_label: string | null;
    patient_id: number | null;
    patient_name: string;
    patient_phone: string;
    service_name: string | null;
    duration_minutes: number | null;
    has_pending_proposal: boolean;
    is_locked: boolean;
}

export interface GetPartnerCalendarInput {
    start_date?: string;
    end_date?: string;
    status_code?: BookingStatusCode;
    lang?: PartnerLang;
}

export interface GetPartnerCalendarOutput {
    success: boolean;
    lang: PartnerLang;
    start_date: string;
    end_date: string;
    count: number;
    events: CalendarEventItem[];
}

export const partnerCalendarApi = {
    index: async (params?: GetPartnerCalendarInput): Promise<GetPartnerCalendarOutput> => {
        const { data } = await api.get<GetPartnerCalendarOutput>('/partner/calendar', {
            params,
        });
        return data;
    },
};
