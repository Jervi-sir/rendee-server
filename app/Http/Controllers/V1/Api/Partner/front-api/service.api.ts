// @ts-nocheck
import { api } from '@/utils/auth';

export interface PartnerServiceItem {
    id: number;
    catalog_code?: string | null;
    name: string;
    price?: number | string | null;
    duration_minutes?: number | null;
    description?: string | null;
    is_active: boolean;
}

/** GET /api/v1/partner/services */
export async function getPartnerServices(): Promise<{ success: boolean; services: PartnerServiceItem[] }> {
    const response = await api.get('/partner/services');
    return response.data;
}

/** GET /api/v1/partner/services/catalog */
export async function getPartnerServiceCatalog(): Promise<{ success: boolean; catalogs: Record<string, unknown>[] }> {
    const response = await api.get('/partner/services/catalog');
    return response.data;
}

/** POST /api/v1/partner/services */
export async function createPartnerService(
    payload: Partial<PartnerServiceItem>,
): Promise<{ success: boolean; service: PartnerServiceItem }> {
    const response = await api.post('/partner/services', payload);
    return response.data;
}

/** PUT /api/v1/partner/services/{id} */
export async function updatePartnerService(
    id: number,
    payload: Partial<PartnerServiceItem>,
): Promise<{ success: boolean; service: PartnerServiceItem }> {
    const response = await api.put(`/partner/services/${id}`, payload);
    return response.data;
}

/** DELETE /api/v1/partner/services/{id} */
export async function deletePartnerService(id: number): Promise<{ success: boolean }> {
    const response = await api.delete(`/partner/services/${id}`);
    return response.data;
}
