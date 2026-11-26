import { api } from '../../_api-client/api-client.api';

export type ContactLang = 'ar' | 'fr' | 'en';

export interface ContactPlatformLabel {
    code: string;
    label: string | null;
}

export interface UserContactItem {
    id: number;
    user_id: number;
    platform_code: string | null;
    platform: ContactPlatformLabel | null;
    url: string | null;
    target_user_type: string | null;
}

export interface ContactQueryParams {
    lang?: ContactLang;
}

export interface ContactListOutput {
    success: boolean;
    count: number;
    contacts: UserContactItem[];
}

export interface ContactShowOutput {
    success: boolean;
    contact: UserContactItem;
}

export interface UpsertContactItemInput {
    id?: number;
    platform_code: string;
    url: string;
    target_user_type?: string;
}

export interface UpsertContactsBatchInput extends ContactQueryParams {
    contacts: UpsertContactItemInput[];
}

export interface UpsertSingleContactInput extends UpsertContactItemInput, ContactQueryParams {}

export interface UpsertSingleContactOutput {
    success: boolean;
    message: string;
    contact: UserContactItem;
}

export interface UpsertContactsBatchOutput {
    success: boolean;
    message: string;
    count: number;
    contacts: UserContactItem[];
}

export interface DeleteContactOutput {
    success: boolean;
    message: string;
}

async function upsertContact(
    input: UpsertContactsBatchInput,
): Promise<UpsertContactsBatchOutput>;
async function upsertContact(
    input: UpsertSingleContactInput,
): Promise<UpsertSingleContactOutput>;
async function upsertContact(
    input: UpsertSingleContactInput | UpsertContactsBatchInput,
): Promise<UpsertSingleContactOutput | UpsertContactsBatchOutput> {
    const { data } = await api.post<UpsertSingleContactOutput | UpsertContactsBatchOutput>(
        '/contacts/upsert',
        input,
    );
    return data;
}

export const contactApi = {
    index: async (params?: ContactQueryParams): Promise<ContactListOutput> => {
        const { data } = await api.get<ContactListOutput>('/contacts', { params });
        return data;
    },

    show: async (id: number, params?: ContactQueryParams): Promise<ContactShowOutput> => {
        const { data } = await api.get<ContactShowOutput>(`/contacts/${id}`, { params });
        return data;
    },

    upsert: upsertContact,

    destroy: async (id: number): Promise<DeleteContactOutput> => {
        const { data } = await api.delete<DeleteContactOutput>(`/contacts/${id}`);
        return data;
    },
};
