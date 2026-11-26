import { api } from '../../_api-client/api-client.api';
import type { PartnerLang } from './booking.api';

export interface PartnerScheduleItem {
    id: number;
    day_of_week: number;
    day_label: string | null;
    start_time: string | null;
    end_time: string | null;
    is_active: boolean;
}

export interface ShowPartnerScheduleParams {
    lang?: PartnerLang;
}

export interface ShowPartnerScheduleOutput {
    success: boolean;
    lang: PartnerLang;
    schedules: PartnerScheduleItem[];
}

export interface UpsertScheduleDayInput {
    day_of_week: number;
    start_time?: string | null;
    end_time?: string | null;
    is_active?: boolean;
}

export interface UpsertPartnerScheduleInput {
    schedules: UpsertScheduleDayInput[];
    lang?: PartnerLang;
}

export interface UpsertPartnerScheduleOutput {
    success: boolean;
    message: string;
    lang: PartnerLang;
    schedules: PartnerScheduleItem[];
}

export const partnerScheduleApi = {
    show: async (params?: ShowPartnerScheduleParams): Promise<ShowPartnerScheduleOutput> => {
        const { data } = await api.get<ShowPartnerScheduleOutput>('/partner/schedule', {
            params,
        });
        return data;
    },

    upsert: async (input: UpsertPartnerScheduleInput): Promise<UpsertPartnerScheduleOutput> => {
        const { data } = await api.post<UpsertPartnerScheduleOutput>(
            '/partner/schedule/upsert',
            input,
        );
        return data;
    },
};
