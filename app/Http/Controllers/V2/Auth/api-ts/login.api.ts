import { api } from '../../_api-client/api-client.api';

export type AuthTarget = 'admin' | 'patient' | 'partner';

export interface LoginInput {
    phone_number: string;
    password: string;
}

export interface LoginOutput {
    success: boolean;
    message: string;
    target: AuthTarget | null;
    token_type: 'Bearer';
    access_token: string;
}

export const loginApi = {
    store: async (input: LoginInput): Promise<LoginOutput> => {
        const { data } = await api.post<LoginOutput>('/auth/login', input);
        return data;
    },
};
