import { api } from '../../_api-client/api-client.api';
import type { BookingStatusCode, PartnerLang } from './booking.api';

export interface PartnerDashboardStats {
    total_bookings: number;
    today_bookings: number;
    pending_bookings: number;
    confirmed_bookings: number;
    completed_bookings: number;
    cancelled_bookings: number;
    total_patients: number;
    total_services: number;
    likes_count: number;
}

export interface UpcomingBookingItem {
    id: number;
    reference: string;
    patient_name: string;
    patient_phone: string;
    booking_date: string | null;
    booking_time: string | null;
    status_code: BookingStatusCode | null;
    status_label: string | null;
    service_name: string | null;
    is_locked: boolean;
}

export interface GetPartnerDashboardInput {
    lang?: PartnerLang;
}

export interface GetPartnerDashboardOutput {
    success: boolean;
    lang: PartnerLang;
    stats: PartnerDashboardStats;
    upcoming_bookings: UpcomingBookingItem[];
}

export const partnerDashboardApi = {
    index: async (params?: GetPartnerDashboardInput): Promise<GetPartnerDashboardOutput> => {
        const { data } = await api.get<GetPartnerDashboardOutput>('/partner/dashboard', {
            params,
        });
        return data;
    },
};
