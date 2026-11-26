import { api } from '../../_api-client/api-client.api';

export type NotesLang = 'ar' | 'fr' | 'en';

export interface NotePartnerType {
    code: string;
    label: string | null;
    hex: string;
}

export interface NotePartnerSummary {
    id: number;
    name: string | null;
    image_url: string | null;
    partner_type: NotePartnerType | null;
    speciality_label: string | null;
}

export interface NoteBookingSummary {
    id: number;
    reference: string;
    booking_date: string | null;
    booking_time: string | null;
}

export interface PatientNoteItem {
    id: number;
    partner_id: number;
    patient_id: number;
    booking_id: number | null;
    title: string | null;
    content: string;
    created_at: string | null;
    updated_at: string | null;
    partner: NotePartnerSummary | null;
    booking: NoteBookingSummary | null;
}

export interface ListPatientNotesInput {
    partner_id?: number;
    booking_id?: number;
    lang?: NotesLang;
    page?: number;
    per_page?: number;
}

export interface ListPatientNotesOutput {
    success: boolean;
    lang: NotesLang;
    notes: PatientNoteItem[];
    current_page: number;
    per_page: number;
    next_page: number | null;
    total: number;
}

export interface ShowPatientNoteParams {
    lang?: NotesLang;
}

export interface ShowPatientNoteOutput {
    success: boolean;
    lang: NotesLang;
    note: PatientNoteItem;
}

export const patientNotesApi = {
    /** GET /api/v2/patient/notes */
    index: async (params?: ListPatientNotesInput): Promise<ListPatientNotesOutput> => {
        const { data } = await api.get<ListPatientNotesOutput>('/patient/notes', { params });
        return data;
    },

    /** GET /api/v2/patient/notes/{id} */
    show: async (id: number, params?: ShowPatientNoteParams): Promise<ShowPatientNoteOutput> => {
        const { data } = await api.get<ShowPatientNoteOutput>(`/patient/notes/${id}`, { params });
        return data;
    },
};
