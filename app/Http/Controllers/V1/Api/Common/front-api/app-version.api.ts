// @ts-nocheck
import { api } from '@/utils/auth';

export interface AppVersionCheckResponse {
    update_required: boolean;
    force_update: boolean;
    current_version: string;
    min_version: string;
    latest_version: string;
    title: string | null;
    message: string | null;
    button_text: string | null;
    store_url: string;
}

/** GET /api/v1/app-version/check */
export async function checkAppVersion(params: {
    platform: 'android' | 'ios';
    version: string;
}): Promise<AppVersionCheckResponse> {
    const response = await api.get<AppVersionCheckResponse>('/app-version/check', { params });
    return response.data;
}
