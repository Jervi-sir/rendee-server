import { api } from '../../_api-client/api-client.api';
import type { PartnerLang } from './booking.api';

export interface PartnerProfileData {
    id: number;
    user_id: number;
    name: string | null;
    full_name: string | null;
    email: string | null;
    phone_number: string | null;
    image_url: string | null;
    profile_completed: boolean;
    partner_type_code: string | null;
    partner_type_label: string | null;
    partner_speciality_code: string | null;
    partner_speciality_label: string | null;
    custom_speciality: string | null;
    wilaya_code: string | null;
    wilaya_name: string | null;
    commune_id: number | null;
    commune_name: string | null;
    license_number: string | null;
    years_experience: string | null;
    phone_public: string | null;
    bio: string | null;
    address: string | null;
    city: string | null;
    lat: number | null;
    lng: number | null;
    is_available: boolean;
    emergency_24_7: boolean;
    is_on_duty: boolean;
    is_active: boolean;
}

export interface ShowPartnerProfileParams {
    lang?: PartnerLang;
}

export interface ShowPartnerProfileOutput {
    success: boolean;
    lang: PartnerLang;
    profile: PartnerProfileData;
}

export interface UpdatePartnerProfileInput {
    name?: string | null;
    full_name?: string | null;
    partner_type_code?: string | null;
    partner_speciality_code?: string | null;
    custom_speciality?: string | null;
    wilaya_code?: string | null;
    commune_id?: number | null;
    license_number?: string | null;
    years_experience?: string | null;
    phone_public?: string | null;
    bio?: string | null;
    address?: string | null;
    city?: string | null;
    lat?: number | null;
    lng?: number | null;
    is_available?: boolean;
    emergency_24_7?: boolean;
    is_on_duty?: boolean;
    profile_completed?: boolean;
    lang?: PartnerLang;
}

export interface UpdatePartnerProfileOutput {
    success: boolean;
    message: string;
    lang: PartnerLang;
    profile: PartnerProfileData;
}

export const partnerProfileApi = {
    show: async (params?: ShowPartnerProfileParams): Promise<ShowPartnerProfileOutput> => {
        const { data } = await api.get<ShowPartnerProfileOutput>('/partner/profile', {
            params,
        });
        return data;
    },

    update: async (input: UpdatePartnerProfileInput): Promise<UpdatePartnerProfileOutput> => {
        const { data } = await api.patch<UpdatePartnerProfileOutput>('/partner/profile', input);
        return data;
    },
};
