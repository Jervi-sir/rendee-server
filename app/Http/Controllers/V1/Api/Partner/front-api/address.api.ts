// @ts-nocheck
import { api } from '@/utils/auth';

export interface WilayaOption {
    code: string;
    number: string;
    label: string;
}

export interface PartnerAddress {
    wilaya_code?: string | null;
    wilaya_name?: string | null;
    city?: string | null;
    address?: string | null;
    lat?: number | null;
    lng?: number | null;
}

export interface GetAddressResponse {
    success: boolean;
    address: PartnerAddress;
    wilayas: WilayaOption[];
}

export interface UpsertAddressPayload {
    wilaya_code?: string;
    city?: string;
    address?: string;
    lat?: number;
    lng?: number;
}

export interface UpsertAddressResponse {
    success: boolean;
    message?: string;
    address: PartnerAddress;
}

/** GET /api/v1/partner/address */
export async function getPartnerAddress(): Promise<GetAddressResponse> {
    const response = await api.get<GetAddressResponse>('/partner/address');
    return response.data;
}

/** POST /api/v1/partner/address/upsert */
export async function upsertPartnerAddress(
    payload: UpsertAddressPayload,
): Promise<UpsertAddressResponse> {
    const response = await api.post<UpsertAddressResponse>('/partner/address/upsert', payload);
    return response.data;
}
