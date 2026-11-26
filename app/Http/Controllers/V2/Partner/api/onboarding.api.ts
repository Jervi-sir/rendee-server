import { api } from '@/utils/api-client';
import type { PartnerLang } from './booking.api';

export interface OnboardingSectionStatus {
    completed: boolean;
    missing_count: number;
}

export interface OnboardingSections {
    profile: OnboardingSectionStatus;
    schedule: OnboardingSectionStatus;
    services: OnboardingSectionStatus;
    location: OnboardingSectionStatus;
}

export interface OnboardingStepInfo {
    name: 'speciality' | 'location' | 'services' | 'schedule' | 'contacts';
    title: string;
    is_completed: boolean;
}

export interface OnboardingPartnerData {
    partner_type_code: string | null;
    partner_type_label: string | null;
    partner_speciality_code: string | null;
    custom_speciality: string | null;
    speciality_label: string | null;
    license_number: string | null;
    years_experience: string | null;
    bio: string | null;
    wilaya_code: string | null;
    wilaya_name: string | null;
    commune_id: number | null;
    commune_name: string | null;
    city: string | null;
    address: string | null;
    lat: number | null;
    lng: number | null;
    phone_public: string | null;
    services_count: number;
    schedules_count: number;
    contacts_count: number;
}

export interface OnboardingQueryParams {
    lang?: PartnerLang;
}

export interface GetPartnerOnboardingOutput {
    success: boolean;
    lang: PartnerLang;
    is_completed: boolean;
    current_step: number;
    total_steps: number;
    sections: OnboardingSections;
    steps: Record<number, OnboardingStepInfo>;
    data: OnboardingPartnerData;
}

export interface PartnerOnboardingStepOutput {
    success: boolean;
    lang: PartnerLang;
    message: string;
    is_completed: boolean;
    current_step: number;
    total_steps: number;
    sections: OnboardingSections;
    steps: Record<number, OnboardingStepInfo>;
}

export interface OnboardingSpecialityInput {
    partner_type_code?: string | null;
    partner_speciality_code?: string | null;
    custom_speciality?: string | null;
    license_number?: string | null;
    years_experience?: string | null;
    bio?: string | null;
    lang?: PartnerLang;
}

export interface OnboardingLocationInput {
    wilaya_code: string;
    commune_id?: number | null;
    city: string;
    address: string;
    lat?: number | null;
    lng?: number | null;
    lang?: PartnerLang;
}

export interface OnboardingServiceItemInput {
    id?: number;
    partner_service_category_code?: string | null;
    name: string;
    description?: string | null;
    price?: number | null;
    duration_minutes?: number | null;
    is_active?: boolean;
}

export interface OnboardingServicesInput {
    services: OnboardingServiceItemInput[];
    lang?: PartnerLang;
}

export interface OnboardingScheduleItemInput {
    day_of_week: number;
    start_time?: string | null;
    end_time?: string | null;
    is_active: boolean;
}

export interface OnboardingScheduleInput {
    schedules: OnboardingScheduleItemInput[];
    lang?: PartnerLang;
}

export interface OnboardingContactItemInput {
    platform_code: string;
    url: string;
}

export interface OnboardingContactsInput {
    phone_public?: string | null;
    contacts?: OnboardingContactItemInput[];
    lang?: PartnerLang;
}

export const partnerOnboardingApi = {
    index: async (params?: OnboardingQueryParams): Promise<GetPartnerOnboardingOutput> => {
        const { data } = await api.get<GetPartnerOnboardingOutput>('/partner/onboarding', {
            params,
        });
        return data;
    },

    complete: async (input?: OnboardingQueryParams): Promise<PartnerOnboardingStepOutput> => {
        const { data } = await api.post<PartnerOnboardingStepOutput>(
            '/partner/onboarding/complete',
            input,
        );
        return data;
    },

    stepSpeciality: async (
        input: OnboardingSpecialityInput,
    ): Promise<PartnerOnboardingStepOutput> => {
        const { data } = await api.post<PartnerOnboardingStepOutput>(
            '/partner/onboarding/speciality',
            input,
        );
        return data;
    },

    stepLocation: async (
        input: OnboardingLocationInput,
    ): Promise<PartnerOnboardingStepOutput> => {
        const { data } = await api.post<PartnerOnboardingStepOutput>(
            '/partner/onboarding/location',
            input,
        );
        return data;
    },

    stepServices: async (
        input: OnboardingServicesInput,
    ): Promise<PartnerOnboardingStepOutput> => {
        const { data } = await api.post<PartnerOnboardingStepOutput>(
            '/partner/onboarding/services',
            input,
        );
        return data;
    },

    stepSchedule: async (
        input: OnboardingScheduleInput,
    ): Promise<PartnerOnboardingStepOutput> => {
        const { data } = await api.post<PartnerOnboardingStepOutput>(
            '/partner/onboarding/schedule',
            input,
        );
        return data;
    },

    stepContacts: async (
        input: OnboardingContactsInput,
    ): Promise<PartnerOnboardingStepOutput> => {
        const { data } = await api.post<PartnerOnboardingStepOutput>(
            '/partner/onboarding/contacts',
            input,
        );
        return data;
    },
};
