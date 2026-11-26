import { api } from '../../_api-client/api-client.api';

export type TermsLang = 'ar' | 'fr' | 'en';
export type TermsAudience = 'patient' | 'partner' | 'actions' | 'all';
export type TermsActionTarget =
    | 'medical_record'
    | 'patient_registration'
    | 'partner_onboarding'
    | 'all';

export interface ConsentActionItem {
    id: string;
    type: 'toggle' | 'checkbox';
    required: boolean;
    label: string;
    description?: string;
    default_value: boolean;
}

export interface ConsentActionGroup {
    id: string;
    title: string;
    subtitle?: string;
    intro?: string;
    items: ConsentActionItem[];
    notice?: string;
}

export interface TermsSection {
    id: string;
    title: string;
    content: string;
    items?: string[];
}

export interface TermsDocument {
    title: string;
    version: string;
    summary?: string;
    sections: TermsSection[];
}

export interface TermsQueryParams {
    lang?: TermsLang;
    with_actions?: boolean;
}

export interface TermsIndexParams extends TermsQueryParams {
    audience?: TermsAudience;
    target?: TermsActionTarget;
}

export interface TermsAudienceOutput {
    audience: 'patient' | 'partner';
    locale: TermsLang;
    available_locales: TermsLang[];
    last_updated: string;
    effective_date: string;
    terms: TermsDocument;
    privacy_policy: TermsDocument;
    actions?: ConsentActionGroup[];
}

export interface TermsActionsParams {
    lang?: TermsLang;
    target?: TermsActionTarget;
}

export interface TermsActionsOutput {
    locale: TermsLang;
    available_locales: TermsLang[];
    target: string;
    data?: ConsentActionGroup;
    groups?: ConsentActionGroup[];
}

export interface TermsAllOutput {
    success: boolean;
    lang: TermsLang;
    locale: TermsLang;
    available_locales: TermsLang[];
    patient: TermsAudienceOutput;
    partner: TermsAudienceOutput;
}

export const termsApi = {
    /** GET /api/v2/terms */
    index: async (
        params?: TermsIndexParams,
    ): Promise<TermsAllOutput | TermsAudienceOutput | TermsActionsOutput> => {
        const { data } = await api.get<TermsAllOutput | TermsAudienceOutput | TermsActionsOutput>(
            '/terms',
            { params },
        );
        return data;
    },

    /** GET /api/v2/terms/patient */
    patient: async (params?: TermsQueryParams): Promise<TermsAudienceOutput> => {
        const { data } = await api.get<TermsAudienceOutput>('/terms/patient', { params });
        return data;
    },

    /** GET /api/v2/terms/partner */
    partner: async (params?: TermsQueryParams): Promise<TermsAudienceOutput> => {
        const { data } = await api.get<TermsAudienceOutput>('/terms/partner', { params });
        return data;
    },

    /** GET /api/v2/terms/actions */
    actions: async (params?: TermsActionsParams): Promise<TermsActionsOutput> => {
        const { data } = await api.get<TermsActionsOutput>('/terms/actions', { params });
        return data;
    },
};
