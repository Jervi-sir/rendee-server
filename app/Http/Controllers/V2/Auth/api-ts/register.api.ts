import { api } from '../../_api-client/api-client.api';

export type UserRoleCode = 'patient' | 'partner';

export type PartnerTypeCode =
    | 'doctor'
    | 'psychologist'
    | 'dentist'
    | 'pharmacy'
    | (string & {});

interface RegisterBaseInput {
    phone_number: string;
    password: string;
    password_confirmation: string;
    name?: string;
    full_name?: string;
    email?: string;
}

export type RegisterInput =
    | (RegisterBaseInput & {
          user_role_code: 'patient';
          partner_type_code?: never;
          approximate_age?: number;
      })
    | (RegisterBaseInput & {
          user_role_code: 'partner';
          partner_type_code: PartnerTypeCode;
      });

export interface RegisterOutput {
    success: boolean;
    message: string;
    target: UserRoleCode;
    token_type: 'Bearer';
    access_token: string;
}

export const registerApi = {
    store: async (input: RegisterInput): Promise<RegisterOutput> => {
        const { data } = await api.post<RegisterOutput>('/auth/register', input);
        return data;
    },
};
