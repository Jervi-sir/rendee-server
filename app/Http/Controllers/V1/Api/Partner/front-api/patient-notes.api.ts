// @ts-nocheck
import { api } from '@/utils/auth';

export interface PatientNoteItem {
    id: number;
    patient_id: number;
    partner_id: number;
    note: string;
    created_at?: string;
    updated_at?: string;
}

export interface PatientNotesResponse {
    success: boolean;
    notes: PatientNoteItem[];
}

/** GET /api/v1/partner/patients/{patientId}/notes */
export async function getPatientNotes(patientId: number): Promise<PatientNoteItem[]> {
    const response = await api.get<PatientNotesResponse>(`/partner/patients/${patientId}/notes`);
    return response.data.notes || [];
}

/** POST /api/v1/partner/patients/{patientId}/notes */
export async function addPatientNote(
    patientId: number,
    note: string,
): Promise<PatientNoteItem> {
    const response = await api.post<{ success: boolean; note: PatientNoteItem }>(
        `/partner/patients/${patientId}/notes`,
        { note },
    );
    return response.data.note;
}
