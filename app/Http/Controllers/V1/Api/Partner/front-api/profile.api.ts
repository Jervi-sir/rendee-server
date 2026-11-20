// @ts-nocheck
import { api } from '@/utils/auth';

export interface PartnerProfileData {
    id: number;
    partner_id: number;
    name: string;
    full_name: string;
    email: string;
    phone_number: string;
    image_url?: string | null;
    profile_completed: boolean;
    profession_code: string;
    profession_label: string;
    speciality_code?: string | null;
    custom_speciality?: string | null;
    specialty: string;
    license_number?: string | null;
    years_experience?: string;
    bio?: string | null;
    address?: string | null;
    city?: string | null;
    commune_id?: number | null;
    wilaya_code?: string | null;
}

/** GET /api/v1/partner/profile */
export async function getPartnerProfile(): Promise<{ success: boolean; profile: PartnerProfileData }> {
    const response = await api.get('/partner/profile');
    return response.data;
}

/** GET /api/v1/partner/profile/preview */
export async function getPartnerProfilePreview(): Promise<Record<string, unknown>> {
    const response = await api.get('/partner/profile/preview');
    return response.data;
}

/** PUT /api/v1/partner/profile */
export async function updatePartnerProfile(
    payload: FormData | Record<string, unknown>,
): Promise<{ success: boolean; message?: string; profile: PartnerProfileData }> {
    const response = await api.post('/partner/profile', payload);
    return response.data;
}
