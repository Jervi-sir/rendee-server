import { api } from '../../_api-client/api-client.api';

export type PartnerLang = 'ar' | 'fr' | 'en';

export type BookingStatusCode =
    | 'pending'
    | 'confirmed'
    | 'in_progress'
    | 'completed'
    | 'cancelled'
    | 'rescheduled'
    | 'no_show';

export interface PartnerBookingService {
    id: number;
    name: string | null;
    price: number | null;
    duration_minutes: number | null;
}

export interface PartnerBookingHistory {
    id: number;
    status_code: BookingStatusCode | null;
    status_label: string | null;
    notes: string | null;
    changed_by: string | null;
    created_at: string | null;
}

export interface PartnerBookingItem {
    id: number;
    reference: string;
    patient_id: number | null;
    patient_name: string;
    patient_phone: string;
    patient_image_url: string | null;
    booking_date: string | null;
    booking_time: string | null;
    status_code: BookingStatusCode | null;
    status_label: string | null;
    proposed_date: string | null;
    proposed_time: string | null;
    has_pending_proposal: boolean;
    is_locked: boolean;
    notes: string | null;
    created_at: string | null;
    service: PartnerBookingService | null;
}

export interface PartnerBookingDetailed extends PartnerBookingItem {
    histories: PartnerBookingHistory[];
}

export interface ListPartnerBookingsInput {
    status_code?: BookingStatusCode;
    date?: string;
    search?: string;
    lang?: PartnerLang;
    page?: number;
    per_page?: number;
}

export interface ListPartnerBookingsOutput {
    success: boolean;
    lang: PartnerLang;
    bookings: PartnerBookingItem[];
    current_page: number;
    per_page: number;
    next_page: number | null;
    total: number;
}

export interface ShowPartnerBookingParams {
    lang?: PartnerLang;
}

export interface ShowPartnerBookingOutput {
    success: boolean;
    lang: PartnerLang;
    booking: PartnerBookingDetailed;
}

export interface UpdatePartnerBookingInput {
    status_code?: BookingStatusCode;
    proposed_date?: string;
    proposed_time?: string;
    notes?: string | null;
    lang?: PartnerLang;
}

export interface UpdatePartnerBookingOutput {
    success: boolean;
    message: string;
    lang: PartnerLang;
    booking: PartnerBookingDetailed;
}

export const partnerBookingApi = {
    index: async (params?: ListPartnerBookingsInput): Promise<ListPartnerBookingsOutput> => {
        const { data } = await api.get<ListPartnerBookingsOutput>('/partner/bookings', {
            params,
        });
        return data;
    },

    show: async (
        id: number,
        params?: ShowPartnerBookingParams,
    ): Promise<ShowPartnerBookingOutput> => {
        const { data } = await api.get<ShowPartnerBookingOutput>(`/partner/bookings/${id}`, {
            params,
        });
        return data;
    },

    update: async (
        id: number,
        input: UpdatePartnerBookingInput,
    ): Promise<UpdatePartnerBookingOutput> => {
        const { data } = await api.patch<UpdatePartnerBookingOutput>(
            `/partner/bookings/${id}`,
            input,
        );
        return data;
    },
};
