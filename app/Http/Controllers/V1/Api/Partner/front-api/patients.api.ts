// @ts-nocheck
import { api } from '@/utils/auth';

export interface PartnerPatientItem {
    id: number;
    name: string;
    phone?: string | null;
    email?: string | null;
    image_url?: string | null;
    visits_count?: number;
    last_visit?: string | null;
}

export interface PartnerPatientBooking {
    id: number;
    reference: string;
    date: string;
    time: string;
    doctor_name: string;
    specialty: string;
    service_name: string;
    visit_type: string;
    status: string;
    status_label: string;
}

/** GET /api/v1/partner/patients */
export async function getPartnerPatients(params?: {
    search?: string;
    page?: number;
}): Promise<{ success: boolean; patients: PartnerPatientItem[] }> {
    const response = await api.get<{ success: boolean; patients: PartnerPatientItem[] }>('/partner/patients', { params });
    return response.data;
}

/** GET /api/v1/partner/patients/{id} */
export async function getPartnerPatientDetail(id: number): Promise<{
    success: boolean;
    patient: PartnerPatientItem;
    bookings: PartnerPatientBooking[];
}> {
    const response = await api.get(`/partner/patients/${id}`);
    return response.data;
}
