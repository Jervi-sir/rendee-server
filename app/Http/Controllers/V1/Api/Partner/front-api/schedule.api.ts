// @ts-nocheck
import { api } from '@/utils/auth';

export interface DayScheduleItem {
    id?: number | null;
    day_of_week: number;
    day_name: string;
    day_name_en?: string;
    day_name_fr?: string;
    start_time: string;
    end_time: string;
    is_active: boolean;
    morning_start_time?: string;
    morning_end_time?: string;
    morning_is_active?: boolean;
    evening_start_time?: string;
    evening_end_time?: string;
    evening_is_active?: boolean;
}

/** GET /api/v1/partner/schedule */
export async function getPartnerSchedule(): Promise<{ success: boolean; schedules: DayScheduleItem[] }> {
    const response = await api.get('/partner/schedule');
    return response.data;
}

/** POST /api/v1/partner/schedule/upsert */
export async function upsertPartnerSchedule(
    schedules: DayScheduleItem[],
): Promise<{ success: boolean; message?: string; schedules: DayScheduleItem[] }> {
    const response = await api.post('/partner/schedule/upsert', { schedules });
    return response.data;
}
