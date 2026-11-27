import { api } from '../../_api-client/api-client.api';

export type BookingLang = 'ar' | 'fr' | 'en';

export type BookingStatusCode =
    | 'pending'
    | 'confirmed'
    | 'in_progress'
    | 'completed'
    | 'cancelled'
    | 'rescheduled'
    | 'no_show';

export type PatientEditableStatusCode = 'cancelled' | 'confirmed' | 'rescheduled';

export interface BookingPartnerType {
    code: string;
    label: string | null;
    hex: string;
}

export interface BookingPartnerSummary {
    id: number;
    name: string | null;
    image_url: string | null;
    phone_public?: string | null;
    partner_type: BookingPartnerType | null;
    speciality_label: string | null;
    wilaya_name: string | null;
    commune_name: string | null;
    address: string | null;
}

export interface BookingServiceCategory {
    code: string;
    label: string | null;
}

export interface BookingServiceItem {
    id: number;
    name: string | null;
    description?: string | null;
    price: number | null;
    duration_minutes: number | null;
    category: BookingServiceCategory | null;
}

export interface BookingScheduleItem {
    id: number;
    day_of_week: number;
    start_time: string | null;
    end_time: string | null;
}

export interface BookingHistoryItem {
    id: number;
    status_code: BookingStatusCode | null;
    status_label: string | null;
    notes: string | null;
    changed_by: string | null;
    created_at: string | null;
}

export interface BookingItem {
    id: number;
    reference: string;
    patient_id: number | null;
    partner_id: number | null;
    patient_name: string;
    patient_phone: string;
    patient_age: number | null;
    booking_date: string | null;
    booking_time: string | null;
    status_code: BookingStatusCode | null;
    status_label: string | null;
    proposed_date: string | null;
    proposed_time: string | null;
    has_pending_proposal: boolean;
    notes: string | null;
    created_at: string | null;
    partner: BookingPartnerSummary | null;
    service: BookingServiceItem | null;
}

export interface BookingDetailedItem extends BookingItem {
    schedule: BookingScheduleItem | null;
    histories: BookingHistoryItem[];
}

export interface ListBookingsInput {
    status_code?: BookingStatusCode;
    lang?: BookingLang;
    page?: number;
    per_page?: number;
}

export interface ListBookingsOutput {
    success: boolean;
    lang: BookingLang;
    bookings: BookingItem[];
    current_page: number;
    per_page: number;
    next_page: number | null;
    total: number;
}

export interface ShowBookingParams {
    lang?: BookingLang;
}

export interface ShowBookingOutput {
    success: boolean;
    lang: BookingLang;
    booking: BookingDetailedItem;
}

export interface CreateBookingInput {
    partner_id: number;
    partner_service_id?: number | null;
    booking_date: string;
    booking_time: string;
    patient_name: string;
    patient_phone: string;
    patient_age?: number | null;
    notes?: string | null;
    lang?: BookingLang;
}

export interface CreateBookingOutput {
    success: boolean;
    message: string;
    lang: BookingLang;
    booking: BookingDetailedItem;
}

export interface UpdateBookingInput {
    status_code?: PatientEditableStatusCode;
    booking_date?: string;
    booking_time?: string;
    partner_service_id?: number | null;
    notes?: string | null;
    lang?: BookingLang;
}

export interface UpdateBookingOutput {
    success: boolean;
    message: string;
    lang: BookingLang;
    booking: BookingDetailedItem;
}

export interface AttemptBookingInput {
    partner_id: number;
    lang?: BookingLang;
}

export interface AttemptBookingOutput {
    success: boolean;
    lang: BookingLang;
    patient_info: {
        name: string | null;
        full_name: string | null;
        email: string | null;
        phone_number: string | null;
        approximate_age: number | null;
    };
    partner: Omit<BookingPartnerSummary, 'phone_public'>;
    services: BookingServiceItem[];
    schedules: BookingScheduleItem[];
}

export const patientBookingApi = {
    index: async (params?: ListBookingsInput): Promise<ListBookingsOutput> => {
        const { data } = await api.get<ListBookingsOutput>('/patient/bookings', { params });
        return data;
    },

    show: async (id: number, params?: ShowBookingParams): Promise<ShowBookingOutput> => {
        const { data } = await api.get<ShowBookingOutput>(`/patient/bookings/${id}`, { params });
        return data;
    },

    store: async (input: CreateBookingInput): Promise<CreateBookingOutput> => {
        const { data } = await api.post<CreateBookingOutput>('/patient/bookings', input);
        return data;
    },

    update: async (id: number, input: UpdateBookingInput): Promise<UpdateBookingOutput> => {
        const { data } = await api.patch<UpdateBookingOutput>(`/patient/bookings/${id}`, input);
        return data;
    },

    attemptBooking: async (params: AttemptBookingInput): Promise<AttemptBookingOutput> => {
        const { data } = await api.get<AttemptBookingOutput>('/patient/bookings/attempt', {
            params,
        });
        return data;
    },
};
