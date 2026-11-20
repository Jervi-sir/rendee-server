// @ts-nocheck
import { api } from '@/utils/auth';

export interface OnboardingStep {
    name: 'speciality' | 'location' | 'services' | 'schedule' | 'contacts';
    title: string;
    is_completed: boolean;
}

export interface OnboardingStatusResponse {
    success: boolean;
    is_completed: boolean;
    current_step: number;
    steps: Record<number, OnboardingStep>;
    partner?: Record<string, unknown>;
}

/** GET /api/v1/partner/onboarding */
export async function getPartnerOnboarding(): Promise<OnboardingStatusResponse> {
    const response = await api.get<OnboardingStatusResponse>('/partner/onboarding');
    return response.data;
}

/** POST /api/v1/partner/onboarding/complete */
export async function completePartnerOnboarding(): Promise<{ success: boolean; message: string }> {
    const response = await api.post<{ success: boolean; message: string }>('/partner/onboarding/complete');
    return response.data;
}
