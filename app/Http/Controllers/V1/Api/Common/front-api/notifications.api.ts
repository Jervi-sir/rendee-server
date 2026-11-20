// @ts-nocheck
import { api } from '@/utils/auth';

export interface NotificationItem {
    id: string | number;
    title: string;
    body: string;
    type?: string;
    data?: Record<string, unknown>;
    read_at?: string | null;
    created_at?: string;
}

export interface NotificationsResponse {
    success: boolean;
    notifications: NotificationItem[];
    unread_count?: number;
}

/** GET /api/v1/notifications */
export async function getNotifications(): Promise<NotificationsResponse> {
    const response = await api.get<NotificationsResponse>('/notifications');
    return response.data;
}

/** POST /api/v1/notifications/{id}/read */
export async function markNotificationAsRead(id: string | number): Promise<{ success: boolean }> {
    const response = await api.post<{ success: boolean }>(`/notifications/${id}/read`);
    return response.data;
}

/** POST /api/v1/notifications/read-all */
export async function markAllNotificationsAsRead(): Promise<{ success: boolean }> {
    const response = await api.post<{ success: boolean }>('/notifications/read-all');
    return response.data;
}
