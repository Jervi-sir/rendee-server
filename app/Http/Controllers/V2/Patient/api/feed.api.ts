import { api } from '../../_api-client/api-client.api';

export type FeedLang = 'ar' | 'fr' | 'en';

export interface FeedPartnerType {
    code: string;
    label: string | null;
    hex: string;
    icon_svg_dark_url: string | null;
    icon_svg_light_url: string | null;
}

export interface FeedPartnerSpeciality {
    code: string;
    label: string | null;
}

export interface FeedPartnerLocation {
    wilaya_code: string | null;
    wilaya_name: string | null;
    commune_id: number | null;
    commune_name: string | null;
    city: string | null;
    address: string | null;
    lat: number | null;
    lng: number | null;
}

export interface FeedTodaySchedule {
    day_of_week: number;
    start_time: string | null;
    end_time: string | null;
    is_active: boolean;
}

export interface FeedPartnerItem {
    id: number;
    name: string | null;
    image_url: string | null;
    phone_public: string | null;
    bio: string | null;
    years_experience: string | null;
    partner_type: FeedPartnerType | null;
    partner_speciality: FeedPartnerSpeciality | null;
    speciality_label: string | null;
    location: FeedPartnerLocation;
    distance: number | null;
    is_liked: boolean;
    likes_count: number;
    is_available: boolean;
    is_on_duty: boolean;
    emergency_24_7: boolean;
    today_schedule: FeedTodaySchedule | null;
}

export interface GetFeedInput {
    query?: string;
    wilaya_code?: string;
    partner_type_code?: string;
    partner_speciality_code?: string;
    on_duty?: boolean;
    emergency_24_7?: boolean;
    near_me?: boolean;
    lat?: number;
    lng?: number;
    lang?: FeedLang;
    page?: number;
    per_page?: number;
}

export interface GetFeedOutput {
    success: boolean;
    lang: FeedLang;
    results: FeedPartnerItem[];
    current_page: number;
    per_page: number;
    next_page: number | null;
    total: number;
}

export const patientFeedApi = {
    index: async (params?: GetFeedInput): Promise<GetFeedOutput> => {
        const { data } = await api.get<GetFeedOutput>('/patient/feed', { params });
        return data;
    },
};
