import { api } from '../../_api-client/api-client.api';

export type OnboardingLang = 'ar' | 'fr' | 'en';
export type PatientGender = 'male' | 'female';

export interface OnboardingEmergencyContactItem {
    name: string;
    relationship?: string | null;
    phone: string;
}

export interface OnboardingPatientDetails {
    id: number;
    date_of_birth: string | null;
    approximate_age: number | null;
    gender: PatientGender | null;
    wilaya_code: string | null;
    wilaya_name: string | null;
    commune_id: number | null;
    commune_name: string | null;
    address: string | null;
    city: string | null;
    medical_notes: string | null;
    blood_type: string | null;
    allergies: string[];
    chronic_diseases: string[];
    medications: string[];
    emergency_contacts: OnboardingEmergencyContactItem[];
}

export interface OnboardingUserData {
    id: number;
    name: string | null;
    full_name: string | null;
    email: string | null;
    phone_number: string | null;
    profile_completed: boolean;
    image_url: string | null;
    patient: OnboardingPatientDetails | null;
}

export interface ShowPatientOnboardingParams {
    lang?: OnboardingLang;
}

export interface ShowPatientOnboardingOutput {
    success: boolean;
    lang: OnboardingLang;
    is_completed: boolean;
    completion_percentage: number;
    user: OnboardingUserData;
}

export interface UpdatePatientOnboardingInput {
    full_name?: string | null;
    phone_number?: string | null;
    email?: string | null;
    approximate_age: number;
    date_of_birth?: string | null;
    gender?: PatientGender | null;
    blood_type?: string | null;
    emergency_phone?: string | null;
    wilaya_code?: string | null;
    commune_id?: number | null;
    address: string;
    city?: string | null;
    image?: string | null;
    image_url?: string | null;
    allergies?: string[] | string | null;
    chronic_diseases?: string[] | null;
    medications?: string[] | null;
    medical_notes?: string | null;
    lang?: OnboardingLang;
}

export interface UpdatePatientOnboardingOutput {
    success: boolean;
    lang: OnboardingLang;
    message: string;
    is_completed: boolean;
    completion_percentage: number;
    user: OnboardingUserData;
}

export const patientOnboardingApi = {
    /** GET /api/v2/patient/onboarding */
    show: async (params?: ShowPatientOnboardingParams): Promise<ShowPatientOnboardingOutput> => {
        const { data } = await api.get<ShowPatientOnboardingOutput>('/patient/onboarding', {
            params,
        });
        return data;
    },

    /** POST /api/v2/patient/onboarding */
    update: async (
        input: UpdatePatientOnboardingInput | FormData,
    ): Promise<UpdatePatientOnboardingOutput> => {
        if (input instanceof FormData) {
            const { data } = await api.post<UpdatePatientOnboardingOutput>(
                '/patient/onboarding',
                input,
                {
                    headers: { 'Content-Type': 'multipart/form-data' },
                },
            );
            return data;
        }

        const { data } = await api.post<UpdatePatientOnboardingOutput>(
            '/patient/onboarding',
            input,
        );
        return data;
    },
};
