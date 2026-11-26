import { api } from '../../_api-client/api-client.api';

export type DeviceType = 'ios' | 'android' | 'web';

export interface RegisterDeviceInput {
    device_id: string;
    device_name?: string;
    device_type?: DeviceType;
    device_model?: string;
    os_version?: string;
    app_version?: string;
    push_notification_token?: string;
    push_notification_token_sandbox?: string;
    push_notifications_enabled?: boolean;
    language?: string;
    timezone?: string;
    notification_preferences?: Record<string, unknown>;
}

export interface UnregisterDeviceInput {
    device_id?: string;
    push_notification_token?: string;
}

export interface UserDeviceItem {
    id: number;
    user_id: number;
    device_id: string | null;
    device_name: string | null;
    device_type: DeviceType | null;
    device_model: string | null;
    os_version: string | null;
    app_version: string | null;
    push_notification_token: string | null;
    push_notification_token_sandbox: string | null;
    push_token_last_refreshed_at: string | null;
    push_notifications_enabled: boolean;
    language: string;
    timezone: string;
    notification_preferences: Record<string, unknown> | null;
    last_active_at: string | null;
    last_logged_in_at: string | null;
    ip_address: string | null;
    user_agent: string | null;
    is_active: boolean;
    deactivated_at: string | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface RegisterDeviceOutput {
    success: boolean;
    message: string;
    device: UserDeviceItem;
}

export interface UnregisterDeviceOutput {
    success: boolean;
    message: string;
}

export const deviceApi = {
    store: async (input: RegisterDeviceInput): Promise<RegisterDeviceOutput> => {
        const { data } = await api.post<RegisterDeviceOutput>('/auth/devices', input);
        return data;
    },

    destroy: async (input?: UnregisterDeviceInput): Promise<UnregisterDeviceOutput> => {
        const { data } = await api.delete<UnregisterDeviceOutput>('/auth/devices', {
            data: input,
        });
        return data;
    },
};
