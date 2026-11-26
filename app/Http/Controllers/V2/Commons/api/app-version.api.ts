import { api } from '../../_api-client/api-client.api';

export type AppPlatform = 'android' | 'ios';
export type AppLang = 'ar' | 'fr' | 'en';

export interface AppVersionCheckInput {
    platform?: AppPlatform;
    version?: string;
    lang?: AppLang;
}

export interface AppVersionCheckOutput {
    success: boolean;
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

export const appVersionApi = {
    check: async (params?: AppVersionCheckInput): Promise<AppVersionCheckOutput> => {
        const { data } = await api.get<AppVersionCheckOutput>('/app/version-check', {
            params,
        });
        return data;
    },
};
