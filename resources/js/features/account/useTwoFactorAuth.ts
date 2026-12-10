import { useHttp } from '@inertiajs/vue3';
import { onScopeDispose, readonly, ref } from 'vue';
import { qrCode, recoveryCodes, secretKey } from '@/routes/two-factor';

/**
 * Two-factor secrets belong to the component scope that requested them.
 */
export const useTwoFactorAuth = () => {
    const http = useHttp();
    const errors = ref<string[]>([]);
    const manualSetupKey = ref<string | null>(null);
    const qrCodeSvg = ref<string | null>(null);
    const recoveryCodesList = ref<string[]>([]);
    const isRecoveryCodesVisible = ref(false);
    let setupRequest = 0;
    let recoveryRequest = 0;
    let disposed = false;

    const fetchSecret = async <T>(
        route: ReturnType<typeof qrCode>,
        isCurrent: () => boolean,
        store: (value: T) => void,
        errorMessage: string,
    ): Promise<void> => {
        try {
            const result = (await http.submit(route, {
                // useHttp retains the body before calling onFinish. Scrub it
                // in the same turn, including when an older request finishes.
                onFinish: () => {
                    http.response = null;
                },
            })) as T | null | undefined;

            if (isCurrent()) {
                if (result == null) {
                    errors.value.push(errorMessage);
                } else {
                    store(result);
                }
            }
        } catch {
            if (isCurrent()) {
                errors.value.push(errorMessage);
            }
        }
    };

    const clearSetupData = (): void => {
        setupRequest++;
        manualSetupKey.value = null;
        qrCodeSvg.value = null;
        errors.value = [];
    };

    const fetchSetupData = async (): Promise<void> => {
        if (disposed) {
            return;
        }

        clearSetupData();
        const request = setupRequest;
        const isCurrent = () => request === setupRequest;

        await Promise.all([
            fetchSecret<{ svg: string }>(
                qrCode(),
                isCurrent,
                ({ svg }) => (qrCodeSvg.value = svg),
                'Failed to fetch QR code',
            ),
            fetchSecret<{ secretKey: string }>(
                secretKey(),
                isCurrent,
                ({ secretKey }) => (manualSetupKey.value = secretKey),
                'Failed to fetch a setup key',
            ),
        ]);
    };

    const fetchRecoveryCodes = async (): Promise<void> => {
        if (!isRecoveryCodesVisible.value) {
            return;
        }

        const request = ++recoveryRequest;
        errors.value = [];
        recoveryCodesList.value = [];
        await fetchSecret<string[]>(
            recoveryCodes(),
            () => request === recoveryRequest,
            (codes) => (recoveryCodesList.value = codes),
            'Failed to fetch recovery codes',
        );
    };

    const showRecoveryCodes = async (): Promise<void> => {
        if (!disposed) {
            isRecoveryCodesVisible.value = true;
            await fetchRecoveryCodes();
        }
    };

    const hideRecoveryCodes = (): void => {
        recoveryRequest++;
        isRecoveryCodesVisible.value = false;
        recoveryCodesList.value = [];
        errors.value = [];
    };

    onScopeDispose(() => {
        disposed = true;
        clearSetupData();
        hideRecoveryCodes();
    });

    return {
        qrCodeSvg,
        manualSetupKey,
        recoveryCodesList,
        isRecoveryCodesVisible: readonly(isRecoveryCodesVisible),
        errors,
        clearSetupData,
        fetchSetupData,
        fetchRecoveryCodes,
        showRecoveryCodes,
        hideRecoveryCodes,
    };
};
