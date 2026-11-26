import { api } from '../../_api-client/api-client.api';
import type { BookingStatusCode, PartnerLang } from './booking.api';

export interface PartnerPatientSummary {
    id: number;
    name: string | null;
    phone_number: string | null;
    image_url: string | null;
    gender: string | null;
    date_of_birth: string | null;
    blood_type: string | null;
    bookings_count: number;
    last_booking_date: string | null;
}

export interface PartnerPatientDetail {
    id: number;
    name: string | null;
    phone_number: string | null;
    email: string | null;
    image_url: string | null;
    date_of_birth: string | null;
    gender: string | null;
    blood_type: string | null;
    allergies: unknown[] | null;
    chronic_diseases: unknown[] | null;
    medications: unknown[] | null;
    medical_notes: string | null;
}

export interface PartnerPatientBooking {
    id: number;
    reference: string;
    booking_date: string | null;
    booking_time: string | null;
    status_code: BookingStatusCode | null;
    status_label: string | null;
    service_name: string | null;
    notes: string | null;
}

export interface PartnerPatientNoteItem {
    id: number;
    partner_id: number;
    patient_id: number;
    booking_id: number | null;
    title: string | null;
    content: string;
    is_private: boolean;
    created_at: string | null;
    updated_at: string | null;
}

export interface ListPartnerPatientsInput {
    query?: string;
    page?: number;
    per_page?: number;
}

export interface ListPartnerPatientsOutput {
    success: boolean;
    patients: PartnerPatientSummary[];
    current_page: number;
    per_page: number;
    next_page: number | null;
    total: number;
}

export interface ShowPartnerPatientParams {
    lang?: PartnerLang;
}

export interface ShowPartnerPatientOutput {
    success: boolean;
    lang: PartnerLang;
    patient: PartnerPatientDetail;
    bookings: PartnerPatientBooking[];
    notes: PartnerPatientNoteItem[];
}

export interface CreatePatientNoteInput {
    booking_id?: number | null;
    title?: string | null;
    content: string;
    is_private?: boolean;
}

export interface UpdatePatientNoteInput {
    title?: string | null;
    content?: string;
    is_private?: boolean;
}

export interface SavePatientNoteOutput {
    success: boolean;
    message: string;
    note: PartnerPatientNoteItem;
}

export interface DeletePatientNoteOutput {
    success: boolean;
    message: string;
}

export const partnerPatientApi = {
    index: async (params?: ListPartnerPatientsInput): Promise<ListPartnerPatientsOutput> => {
        const { data } = await api.get<ListPartnerPatientsOutput>('/partner/patients', {
            params,
        });
        return data;
    },

    show: async (
        id: number,
        params?: ShowPartnerPatientParams,
    ): Promise<ShowPartnerPatientOutput> => {
        const { data } = await api.get<ShowPartnerPatientOutput>(`/partner/patients/${id}`, {
            params,
        });
        return data;
    },

    storeNote: async (
        patientId: number,
        input: CreatePatientNoteInput,
    ): Promise<SavePatientNoteOutput> => {
        const { data } = await api.post<SavePatientNoteOutput>(
            `/partner/patients/${patientId}/notes`,
            input,
        );
        return data;
    },

    updateNote: async (
        noteId: number,
        input: UpdatePatientNoteInput,
    ): Promise<SavePatientNoteOutput> => {
        const { data } = await api.patch<SavePatientNoteOutput>(
            `/partner/patients/notes/${noteId}`,
            input,
        );
        return data;
    },

    destroyNote: async (noteId: number): Promise<DeletePatientNoteOutput> => {
        const { data } = await api.delete<DeletePatientNoteOutput>(
            `/partner/patients/notes/${noteId}`,
        );
        return data;
    },
};
