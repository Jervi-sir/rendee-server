import { api } from '../../_api-client/api-client.api';

export interface PartnerSubscriptionUrlOutput {
    success: boolean;
    url: string;
}

export const partnerPaymentApi = {
    getSubscriptionUrl: async (): Promise<PartnerSubscriptionUrlOutput> => {
        const { data } = await api.get<PartnerSubscriptionUrlOutput>('/partner/payment/subscription-url');
        return data;
    },

    getMoreServicesUrl: async (): Promise<PartnerSubscriptionUrlOutput> => {
        const { data } = await api.get<PartnerSubscriptionUrlOutput>('/partner/payment/more-services-url');
        return data;
    },
};
