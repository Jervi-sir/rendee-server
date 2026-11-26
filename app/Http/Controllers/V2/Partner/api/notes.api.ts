import { api } from '../../_api-client/api-client.api';

export interface PartnerNoteItem {
    id: number;
    partner_id: number;
    patient_id: number;
    booking_id: number | null;
    booking_reference: string | null;
    title: string | null;
    content: string;
    is_private: boolean;
    created_at: string | null;
    updated_at: string | null;
}

export interface ListPartnerNotesInput {
    booking_id?: number;
    patient_id?: number;
}

export interface ListPartnerNotesOutput {
    success: boolean;
    count: number;
    notes: PartnerNoteItem[];
}

export interface CreatePartnerNoteInput {
    patient_id?: number | null;
    booking_id?: number | null;
    title?: string | null;
    content: string;
    is_private?: boolean;
}

export interface UpdatePartnerNoteInput {
    title?: string | null;
    content?: string;
    is_private?: boolean;
}

export interface SavePartnerNoteOutput {
    success: boolean;
    message: string;
    note: PartnerNoteItem;
}

export interface DeletePartnerNoteOutput {
    success: boolean;
    message: string;
}

export const partnerNotesApi = {
    /** GET /api/v2/partner/notes */
    index: async (params?: ListPartnerNotesInput): Promise<ListPartnerNotesOutput> => {
        const { data } = await api.get<ListPartnerNotesOutput>('/partner/notes', { params });
        return data;
    },

    /** POST /api/v2/partner/notes */
    store: async (input: CreatePartnerNoteInput): Promise<SavePartnerNoteOutput> => {
        const { data } = await api.post<SavePartnerNoteOutput>('/partner/notes', input);
        return data;
    },

    /** PUT/PATCH /api/v2/partner/notes/{id} */
    update: async (
        id: number,
        input: UpdatePartnerNoteInput,
    ): Promise<SavePartnerNoteOutput> => {
        const { data } = await api.patch<SavePartnerNoteOutput>(`/partner/notes/${id}`, input);
        return data;
    },

    /** DELETE /api/v2/partner/notes/{id} */
    destroy: async (id: number): Promise<DeletePartnerNoteOutput> => {
        const { data } = await api.delete<DeletePartnerNoteOutput>(`/partner/notes/${id}`);
        return data;
    },
};
