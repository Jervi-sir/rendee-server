import { api } from '../../_api-client/api-client.api';
import type { PartnerLang } from './booking.api';

export interface PartnerServiceCategory {
    code: string;
    label: string | null;
}

export interface PartnerServiceItem {
    id: number;
    partner_service_category_code: string | null;
    category: PartnerServiceCategory | null;
    name: string | null;
    description: string | null;
    price: number | null;
    duration_minutes: number | null;
    is_active: boolean;
}

export interface ListPartnerServicesParams {
    lang?: PartnerLang;
}

export interface ListPartnerServicesOutput {
    success: boolean;
    lang: PartnerLang;
    count: number;
    services: PartnerServiceItem[];
}

export interface CreatePartnerServiceInput {
    partner_service_category_code?: string | null;
    name: string;
    description?: string | null;
    price?: number | null;
    duration_minutes?: number | null;
    is_active?: boolean;
    lang?: PartnerLang;
}

export interface UpdatePartnerServiceInput {
    partner_service_category_code?: string | null;
    name?: string;
    description?: string | null;
    price?: number | null;
    duration_minutes?: number | null;
    is_active?: boolean;
    lang?: PartnerLang;
}

export interface SavePartnerServiceOutput {
    success: boolean;
    message: string;
    service: PartnerServiceItem;
}

export interface DeletePartnerServiceOutput {
    success: boolean;
    message: string;
}

export const partnerServiceApi = {
    index: async (params?: ListPartnerServicesParams): Promise<ListPartnerServicesOutput> => {
        const { data } = await api.get<ListPartnerServicesOutput>('/partner/services', {
            params,
        });
        return data;
    },

    store: async (input: CreatePartnerServiceInput): Promise<SavePartnerServiceOutput> => {
        const { data } = await api.post<SavePartnerServiceOutput>('/partner/services', input);
        return data;
    },

    update: async (
        id: number,
        input: UpdatePartnerServiceInput,
    ): Promise<SavePartnerServiceOutput> => {
        const { data } = await api.patch<SavePartnerServiceOutput>(
            `/partner/services/${id}`,
            input,
        );
        return data;
    },

    destroy: async (id: number): Promise<DeletePartnerServiceOutput> => {
        const { data } = await api.delete<DeletePartnerServiceOutput>(`/partner/services/${id}`);
        return data;
    },
};
