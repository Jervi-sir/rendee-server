import { api } from '../../_api-client/api-client.api';

export type CatalogLang = 'ar' | 'fr' | 'en';

export type CatalogKey =
    | 'wilayas'
    | 'communes'
    | 'user_roles'
    | 'booking_statuses'
    | 'contact_platforms'
    | 'partner_types'
    | 'partner_specialities'
    | 'partner_service_categories';

export interface WilayaItem {
    code: string;
    number: string;
    label: string | null;
    lat: number;
    lng: number;
}

export interface CommuneItem {
    id: number;
    wilaya_id: number | null;
    wilaya_code: string;
    code: string;
    postal_code: string | null;
    label: string | null;
    lat: number | null;
    lng: number | null;
}

export interface UserRoleItem {
    code: 'patient' | 'partner' | (string & {});
    label: string | null;
}

export interface BookingStatusItem {
    code:
        | 'pending'
        | 'confirmed'
        | 'in_progress'
        | 'completed'
        | 'cancelled'
        | 'rescheduled'
        | 'no_show'
        | (string & {});
    label: string | null;
}

export interface ContactPlatformItem {
    code: string;
    label: string | null;
}

export interface PartnerSpecialityItem {
    code: string;
    partner_type_code: string | null;
    label: string | null;
}

export interface PartnerTypeItem {
    code: 'doctor' | 'psychologist' | 'dentist' | 'pharmacy' | (string & {});
    label: string | null;
    hex: string;
    icon_svg_dark: string | null;
    icon_svg_light: string | null;
    icon_svg_dark_url: string | null;
    icon_svg_light_url: string | null;
    specialities?: PartnerSpecialityItem[];
}

export interface PartnerServiceCategoryItem {
    code: string;
    partner_type_code: string | null;
    label: string | null;
}

export interface CatalogDataMap {
    wilayas: WilayaItem[];
    communes: CommuneItem[];
    user_roles: UserRoleItem[];
    booking_statuses: BookingStatusItem[];
    contact_platforms: ContactPlatformItem[];
    partner_types: PartnerTypeItem[];
    partner_specialities: PartnerSpecialityItem[];
    partner_service_categories: PartnerServiceCategoryItem[];
}

export interface CatalogFilterInput {
    lang?: CatalogLang;
    communes_wilaya_code?: string;
    wilaya_has_partners?: boolean;
    partner_type_code?: string;
    partner_with_specialities?: boolean;
}

export type CatalogInput<TIncludes extends readonly CatalogKey[] | 'all' = readonly CatalogKey[]> =
    CatalogFilterInput & {
        includes: TIncludes;
    };

export interface CatalogOutput<TData = Partial<CatalogDataMap>> {
    success: boolean;
    lang: CatalogLang;
    data: TData;
}

async function indexCatalogs(
    input: CatalogInput<'all'>,
): Promise<CatalogOutput<CatalogDataMap>>;
async function indexCatalogs<const TIncludes extends readonly CatalogKey[]>(
    input: CatalogInput<TIncludes>,
): Promise<CatalogOutput<Pick<CatalogDataMap, TIncludes[number]>>>;
async function indexCatalogs(
    input: CatalogInput<readonly CatalogKey[] | 'all'>,
): Promise<CatalogOutput> {
    const { includes, ...filters } = input;
    const { data } = await api.get<CatalogOutput>('/catalogs', {
        params: {
            ...filters,
            includes: Array.isArray(includes) ? includes.join(',') : includes,
        },
    });
    return data;
}

export const catalogApi = {
    index: indexCatalogs,
};
