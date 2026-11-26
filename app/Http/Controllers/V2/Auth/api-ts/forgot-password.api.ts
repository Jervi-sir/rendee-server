import { api } from '../../_api-client/api-client.api';
import type { AuthTarget } from './login.api';

export type ForgotPasswordLang = 'ar' | 'fr' | 'en';

export interface SendForgotPasswordOtpInput {
    identifier: string;
    lang?: ForgotPasswordLang;
}

export interface SendForgotPasswordOtpOutput {
    success: boolean;
    lang: ForgotPasswordLang;
    message: string;
    debug_otp?: string | null;
    identifier: string;
}

export interface VerifyForgotPasswordOtpInput {
    identifier: string;
    otp: string;
    lang?: ForgotPasswordLang;
}

export interface VerifyForgotPasswordOtpOutput {
    success: boolean;
    lang: ForgotPasswordLang;
    message: string;
    reset_token: string;
}

export interface ResetForgotPasswordInput {
    reset_token: string;
    new_password: string;
    new_password_confirmation: string;
    lang?: ForgotPasswordLang;
}

export interface ResetForgotPasswordOutput {
    success: boolean;
    lang: ForgotPasswordLang;
    message: string;
    target: AuthTarget | null;
    token_type: 'Bearer';
    access_token: string;
}

export const forgotPasswordApi = {
    /** POST /api/v2/auth/forgot-password/send-otp */
    sendOtp: async (
        input: SendForgotPasswordOtpInput,
    ): Promise<SendForgotPasswordOtpOutput> => {
        const { data } = await api.post<SendForgotPasswordOtpOutput>(
            '/auth/forgot-password/send-otp',
            input,
        );
        return data;
    },

    /** POST /api/v2/auth/forgot-password/verify-otp */
    verifyOtp: async (
        input: VerifyForgotPasswordOtpInput,
    ): Promise<VerifyForgotPasswordOtpOutput> => {
        const { data } = await api.post<VerifyForgotPasswordOtpOutput>(
            '/auth/forgot-password/verify-otp',
            input,
        );
        return data;
    },

    /** POST /api/v2/auth/forgot-password/reset */
    resetPassword: async (
        input: ResetForgotPasswordInput,
    ): Promise<ResetForgotPasswordOutput> => {
        const { data } = await api.post<ResetForgotPasswordOutput>(
            '/auth/forgot-password/reset',
            input,
        );
        return data;
    },
};
