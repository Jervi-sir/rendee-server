import { api } from '../../_api-client/api-client.api';

export interface ToggleLikeInput {
    partner_id: number;
}

export interface ToggleLikeOutput {
    success: boolean;
    message: string;
    is_liked: boolean;
    likes_count: number;
    partner_id: number;
}

export const patientActionApi = {
    toggleLike: async (input: ToggleLikeInput): Promise<ToggleLikeOutput> => {
        const { data } = await api.post<ToggleLikeOutput>('/patient/toggle-like', input);
        return data;
    },
};
