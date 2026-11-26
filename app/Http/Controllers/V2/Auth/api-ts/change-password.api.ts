import { api } from '../../_api-client/api-client.api';

export type ChangePasswordLang = 'ar' | 'fr' | 'en';

export interface ChangePasswordInput {
    current_password: string;
    new_password: string;
    new_password_confirmation: string;
    lang?: ChangePasswordLang;
}

export interface ChangePasswordOutput {
    success: boolean;
    lang: ChangePasswordLang;
    message: string;
}

export const changePasswordApi = {
    /** POST /api/v2/auth/change-password */
    store: async (input: ChangePasswordInput): Promise<ChangePasswordOutput> => {
        const { data } = await api.post<ChangePasswordOutput>('/auth/change-password', input);
        return data;
    },
};
