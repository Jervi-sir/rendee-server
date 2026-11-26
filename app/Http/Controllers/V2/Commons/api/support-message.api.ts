import { api } from '../../_api-client/api-client.api';

export type SupportLang = 'ar' | 'fr' | 'en';
export type SupportRole = 'partner' | 'patient';

export interface SupportInfoInput {
    role?: SupportRole;
}

export interface SupportInfoOutput {
    success: boolean;
    role: SupportRole;
    phone: string | null;
    phone_display: string | null;
    email: string | null;
}

export interface CreateSupportMessageInput {
    subject?: string | null;
    message: string;
    phone?: string | null;
    email?: string | null;
    name?: string | null;
    lang?: SupportLang;
}

export interface SupportMessageSummary {
    id: number;
    subject: string | null;
    status: string;
    created_at: string | null;
}

export interface CreateSupportMessageOutput {
    success: boolean;
    lang: SupportLang;
    message: string;
    data: SupportMessageSummary;
}

export const supportMessageApi = {
    /** GET /api/v2/support-messages/info */
    info: async (params?: SupportInfoInput): Promise<SupportInfoOutput> => {
        const { data } = await api.get<SupportInfoOutput>('/support-messages/info', { params });
        return data;
    },

    /** POST /api/v2/support-messages */
    store: async (input: CreateSupportMessageInput): Promise<CreateSupportMessageOutput> => {
        const { data } = await api.post<CreateSupportMessageOutput>('/support-messages', input);
        return data;
    },
};
