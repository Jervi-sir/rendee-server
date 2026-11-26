import { api } from '../../_api-client/api-client.api';

export type MeTarget = 'admin' | 'patient' | 'partner';

export interface LocalizedCodeItem {
    code: string;
    en: string | null;
    fr: string | null;
    ar: string | null;
}

export interface MePartnerType extends LocalizedCodeItem {
    hex: string;
    icon_svg_dark_url: string | null;
    icon_svg_light_url: string | null;
}

export interface MeCommune extends LocalizedCodeItem {
    id: number;
}

export interface MeUser {
    id: number;
    name: string | null;
    full_name: string | null;
    email: string | null;
    phone_number: string | null;
    image_url: string | null;
    profile_completed: boolean;
    user_role_code: MeTarget | null;
    user_role: LocalizedCodeItem | null;
    created_at: string | null;
}

export interface MePartner {
    id: number;
    user_id: number;
    name: string | null;
    partner_type_code: string | null;
    partner_type: MePartnerType | null;
    partner_speciality_code: string | null;
    partner_speciality: LocalizedCodeItem | null;
    custom_speciality: string | null;
    wilaya_code: string | null;
    wilaya: LocalizedCodeItem | null;
    commune_id: number | null;
    commune: MeCommune | null;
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

export interface MePatient {
    id: number;
    user_id: number;
    date_of_birth: string | null;
    gender: string | null;
    wilaya_code: string | null;
    wilaya: LocalizedCodeItem | null;
    commune_id: number | null;
    commune: MeCommune | null;
    address: string | null;
    city: string | null;
    blood_type: string | null;
    allergies: unknown[] | null;
    chronic_diseases: unknown[] | null;
    medications: unknown[] | null;
    emergency_contacts: unknown[] | null;
    medical_notes: string | null;
}

export interface MeOutput {
    success: boolean;
    message: string;
    target: MeTarget | null;
    profile_completed: boolean;
    user: MeUser;
    partner?: MePartner;
    patient?: MePatient;
}

export const meApi = {
    get: async (): Promise<MeOutput> => {
        const { data } = await api.get<MeOutput>('/auth/me');
        return data;
    },
};
