import { api } from '../../_api-client/api-client.api';

export type PartnerDetailLang = 'ar' | 'fr' | 'en';

export interface PartnerDetailType {
    code: string;
    label: string | null;
    hex: string;
    icon_svg_dark_url: string | null;
    icon_svg_light_url: string | null;
}

export interface PartnerDetailSpeciality {
    code: string;
    label: string | null;
}

export interface PartnerDetailLocation {
    label: string | null;
    address: string | null;
    city: string | null;
    commune_id: number | null;
    commune_name: string | null;
    wilaya_code: string | null;
    wilaya_name: string | null;
    lat: number | null;
    lng: number | null;
}

export interface PartnerDetailContact {
    id: number;
    platform_code: string | null;
    platform_label: string | null;
    url: string | null;
    target_user_type: string | null;
}

export interface PartnerDetailService {
    id: number;
    name: string | null;
    description: string | null;
    price: number | null;
    duration_minutes: number | null;
    category: {
        code: string;
        label: string | null;
    } | null;
}

export interface PartnerDetailSchedule {
    id: number;
    day_of_week: number;
    day_label: string | null;
    start_time: string | null;
    end_time: string | null;
    is_active: boolean;
}

export interface PartnerDetailPatientNote {
    id: number;
    booking_id: number | null;
    title: string | null;
    content: string | null;
    created_at: string | null;
}

export interface PartnerDetail {
    id: number;
    user_id: number;
    name: string | null;
    image_url: string | null;
    bio: string | null;
    license_number: string | null;
    years_experience: string | null;
    phone_public: string | null;
    is_available: boolean;
    is_on_duty: boolean;
    emergency_24_7: boolean;
    is_active: boolean;
    is_liked: boolean;
    likes_count: number;
    partner_type: PartnerDetailType | null;
    partner_speciality: PartnerDetailSpeciality | null;
    speciality_label: string | null;
    location: PartnerDetailLocation;
    contacts: PartnerDetailContact[];
    services: PartnerDetailService[];
    schedules: PartnerDetailSchedule[];
    patient_notes: PartnerDetailPatientNote[];
}

export interface ShowPartnerParams {
    lang?: PartnerDetailLang;
}

export interface ShowPartnerOutput {
    success: boolean;
    lang: PartnerDetailLang;
    partner: PartnerDetail;
}

export const patientPartnerApi = {
    show: async (id: number, params?: ShowPartnerParams): Promise<ShowPartnerOutput> => {
        const { data } = await api.get<ShowPartnerOutput>(`/patient/partners/${id}`, {
            params,
        });
        return data;
    },
};
