import { api } from '../../_api-client/api-client.api';

export interface LogoutOutput {
    success: boolean;
    message: string;
}

export const logoutApi = {
    store: async (): Promise<LogoutOutput> => {
        const { data } = await api.post<LogoutOutput>('/auth/logout');
        return data;
    },
};
