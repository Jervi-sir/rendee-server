import { api } from '../../_api-client/api-client.api';

export type ProfileLang = 'ar' | 'fr' | 'en';
export type PatientGender = 'male' | 'female';

export interface EmergencyContactItem {
    name: string;
    relationship?: string | null;
    phone: string;
}

export interface PatientProfileDetails {
    id: number;
    date_of_birth: string | null;
    gender: PatientGender | null;
    wilaya_code: string | null;
    wilaya_name: string | null;
    commune_id: number | null;
    commune_name: string | null;
    address: string | null;
    city: string | null;
    blood_type: string | null;
    allergies: string[];
    chronic_diseases: string[];
    medications: string[];
    emergency_contacts: EmergencyContactItem[];
    medical_notes: string | null;
}

export interface MyProfileData {
    id: number;
    name: string | null;
    full_name: string | null;
    email: string | null;
    phone_number: string | null;
    image_url: string | null;
    profile_completed: boolean;
    bookings_count: number;
    likes_count: number;
    patient: PatientProfileDetails | null;
}

export interface ShowMyProfileParams {
    lang?: ProfileLang;
}

export interface ShowMyProfileOutput {
    success: boolean;
    lang: ProfileLang;
    profile: MyProfileData;
}

export interface UpdateMyProfileInput {
    name?: string | null;
    full_name?: string | null;
    phone_number?: string | null;
    email?: string | null;
    profile_completed?: boolean;
    image?: string | null;
    image_url?: string | null;
    date_of_birth?: string | null;
    gender?: PatientGender | null;
    wilaya_code?: string | null;
    commune_id?: number | null;
    address?: string | null;
    city?: string | null;
    blood_type?: string | null;
    allergies?: string[] | null;
    chronic_diseases?: string[] | null;
    medications?: string[] | null;
    emergency_contacts?: EmergencyContactItem[] | null;
    medical_notes?: string | null;
    lang?: ProfileLang;
}

export interface UpdateMyProfileOutput {
    success: boolean;
    message: string;
    lang: ProfileLang;
    profile: MyProfileData;
}

export const patientMyProfileApi = {
    /** GET /api/v2/patient/profile */
    show: async (params?: ShowMyProfileParams): Promise<ShowMyProfileOutput> => {
        const { data } = await api.get<ShowMyProfileOutput>('/patient/profile', { params });
        return data;
    },

    /** PUT/PATCH/POST /api/v2/patient/profile */
    update: async (
        input: UpdateMyProfileInput | FormData,
    ): Promise<UpdateMyProfileOutput> => {
        if (input instanceof FormData) {
            const { data } = await api.post<UpdateMyProfileOutput>('/patient/profile', input, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            return data;
        }

        const { data } = await api.patch<UpdateMyProfileOutput>('/patient/profile', input);
        return data;
    },
};
