import { useHttp } from '@inertiajs/vue3';
import type { Ref } from 'vue';
import { onScopeDispose, ref } from 'vue';
import { qrCode, recoveryCodes, secretKey } from '@/routes/two-factor';

export type UseTwoFactorAuthReturn = {
    qrCodeSvg: Ref<string | null>;
    manualSetupKey: Ref<string | null>;
    recoveryCodesList: Ref<string[]>;
    errors: Ref<string[]>;
    clearSetupData: () => void;
    fetchSetupData: () => Promise<void>;
    fetchRecoveryCodes: () => Promise<void>;
};

/**
 * Two-factor secrets fetched for one component instance. State is never
 * shared between instances (or SSR requests) and is cleared when the owning
 * component unmounts.
 */
export const useTwoFactorAuth = (): UseTwoFactorAuthReturn => {
    const http = useHttp();
    const errors = ref<string[]>([]);
    const manualSetupKey = ref<string | null>(null);
    const qrCodeSvg = ref<string | null>(null);
    const recoveryCodesList = ref<string[]>([]);

    const fetchQrCode = async (): Promise<void> => {
        try {
            const { svg } = (await http.submit(qrCode())) as { svg: string };

            qrCodeSvg.value = svg;
        } catch {
            errors.value.push('Failed to fetch QR code');
            qrCodeSvg.value = null;
        }
    };

    const fetchSetupKey = async (): Promise<void> => {
        try {
            const { secretKey: key } = (await http.submit(secretKey())) as {
                secretKey: string;
            };

            manualSetupKey.value = key;
        } catch {
            errors.value.push('Failed to fetch a setup key');
            manualSetupKey.value = null;
        }
    };

    const clearSetupData = (): void => {
        manualSetupKey.value = null;
        qrCodeSvg.value = null;
        errors.value = [];
    };

    const fetchSetupData = async (): Promise<void> => {
        errors.value = [];
        await Promise.all([fetchQrCode(), fetchSetupKey()]);
    };

    const fetchRecoveryCodes = async (): Promise<void> => {
        try {
            errors.value = [];
            recoveryCodesList.value = (await http.submit(
                recoveryCodes(),
            )) as string[];
        } catch {
            errors.value.push('Failed to fetch recovery codes');
            recoveryCodesList.value = [];
        }
    };

    onScopeDispose(() => {
        clearSetupData();
        recoveryCodesList.value = [];
    });

    return {
        qrCodeSvg,
        manualSetupKey,
        recoveryCodesList,
        errors,
        clearSetupData,
        fetchSetupData,
        fetchRecoveryCodes,
    };
};
