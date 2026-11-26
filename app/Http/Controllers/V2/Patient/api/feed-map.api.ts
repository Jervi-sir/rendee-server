import { api } from '../../_api-client/api-client.api';

export type MapLang = 'ar' | 'fr' | 'en';

export interface MapPartnerType {
    code: string;
    label: string | null;
    hex: string;
    icon_svg_dark_url: string | null;
    icon_svg_light_url: string | null;
}

export interface MapPartnerSpeciality {
    code: string;
    label: string | null;
}

export interface MapMarkerItem {
    id: number;
    name: string | null;
    image_url: string | null;
    phone_public: string | null;
    lat: number;
    lng: number;
    distance: number | null;
    address: string | null;
    wilaya_code: string | null;
    wilaya_name: string | null;
    commune_name: string | null;
    pin_color: string;
    partner_type: MapPartnerType | null;
    partner_speciality: MapPartnerSpeciality | null;
    speciality_label: string | null;
    is_on_duty: boolean;
    emergency_24_7: boolean;
    is_liked: boolean;
    likes_count: number;
}

export interface GetFeedMapInput {
    query?: string;
    wilaya_code?: string;
    partner_type_code?: string;
    partner_speciality_code?: string;
    on_duty?: boolean;
    emergency_24_7?: boolean;
    lat?: number;
    lng?: number;
    radius_km?: number;
    min_lat?: number;
    max_lat?: number;
    min_lng?: number;
    max_lng?: number;
    lang?: MapLang;
}

export interface GetFeedMapOutput {
    success: boolean;
    lang: MapLang;
    count: number;
    markers: MapMarkerItem[];
}

export const patientFeedMapApi = {
    index: async (params?: GetFeedMapInput): Promise<GetFeedMapOutput> => {
        const { data } = await api.get<GetFeedMapOutput>('/patient/map', { params });
        return data;
    },
};
