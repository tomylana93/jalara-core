import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { effectScope } from 'vue';
import { useTwoFactorAuth } from './useTwoFactorAuth';

const requests = vi.hoisted(() =>
    vi.fn<(route: { url: string }) => Promise<unknown>>(),
);
const clients: { response: unknown }[] = [];

vi.mock('@inertiajs/vue3', () => ({
    useHttp: () => {
        const client = {
            response: null as unknown,
            async submit(
                route: { url: string },
                options?: { onFinish?: () => void },
            ) {
                try {
                    client.response = await requests(route);

                    return client.response;
                } finally {
                    options?.onFinish?.();
                }
            },
        };
        clients.push(client);

        return client;
    },
}));

function start() {
    const scope = effectScope(true);
    const state = scope.run(useTwoFactorAuth);

    if (!state) {
        throw new Error('Expected an active Vue scope');
    }

    return { scope, ...state };
}

beforeEach(() => {
    requests.mockReset();
    clients.length = 0;
});

describe('two-factor secrets', () => {
    it('drops late success and failure after the setup dialog closes', async () => {
        const qr = Promise.withResolvers<unknown>();
        const key = Promise.withResolvers<unknown>();
        requests
            .mockReturnValueOnce(qr.promise)
            .mockReturnValueOnce(key.promise);
        const state = start();

        const loading = state.fetchSetupData();
        state.clearSetupData();
        qr.resolve({ svg: 'old QR' });
        key.reject(new Error('late failure'));
        await loading;

        expect(state.qrCodeSvg.value).toBeNull();
        expect(state.manualSetupKey.value).toBeNull();
        expect(state.errors.value).toEqual([]);
        expect(clients.every(({ response }) => response === null)).toBe(true);
        state.scope.stop();
    });

    it('keeps newer setup data when superseded requests settle last', async () => {
        const oldQr = Promise.withResolvers<unknown>();
        const oldKey = Promise.withResolvers<unknown>();
        requests
            .mockReturnValueOnce(oldQr.promise)
            .mockReturnValueOnce(oldKey.promise)
            .mockResolvedValueOnce({ svg: 'new QR' })
            .mockResolvedValueOnce({ secretKey: 'new key' });
        const state = start();

        const old = state.fetchSetupData();
        await state.fetchSetupData();
        oldQr.reject(new Error('old failure'));
        oldKey.resolve({ secretKey: 'old key' });
        await old;

        expect(state.qrCodeSvg.value).toBe('new QR');
        expect(state.manualSetupKey.value).toBe('new key');
        expect(state.errors.value).toEqual([]);
        expect(clients.every(({ response }) => response === null)).toBe(true);
        state.scope.stop();
    });
});

describe('recovery codes', () => {
    it('drops a pending response and skips regeneration refresh while hidden', async () => {
        const oldCodes = Promise.withResolvers<unknown>();
        requests.mockReturnValueOnce(oldCodes.promise);
        const state = start();

        const loading = state.showRecoveryCodes();
        state.hideRecoveryCodes();
        await state.fetchRecoveryCodes();
        oldCodes.resolve(['hidden code']);
        await loading;

        expect(requests).toHaveBeenCalledTimes(1);
        expect(state.recoveryCodesList.value).toEqual([]);
        expect(state.errors.value).toEqual([]);
        expect(clients.every(({ response }) => response === null)).toBe(true);
        state.scope.stop();
    });

    it('keeps the latest visible codes, including after hide and reopen', async () => {
        const oldCodes = Promise.withResolvers<unknown>();
        const staleRefresh = Promise.withResolvers<unknown>();
        requests
            .mockReturnValueOnce(oldCodes.promise)
            .mockReturnValueOnce(staleRefresh.promise)
            .mockResolvedValueOnce(['latest code']);
        const state = start();

        const old = state.showRecoveryCodes();
        state.hideRecoveryCodes();
        const refresh = state.showRecoveryCodes();
        await state.fetchRecoveryCodes();
        oldCodes.reject(new Error('late failure'));
        staleRefresh.resolve(['stale code']);
        await Promise.all([old, refresh]);

        expect(state.recoveryCodesList.value).toEqual(['latest code']);
        expect(state.errors.value).toEqual([]);
        expect(clients.every(({ response }) => response === null)).toBe(true);
        state.scope.stop();
    });

    it('clears secrets on disposal and leaves other component instances independent', async () => {
        const pendingCodes = Promise.withResolvers<unknown>();
        requests
            .mockReturnValueOnce(pendingCodes.promise)
            .mockResolvedValueOnce(['other component code']);
        const disposed = start();
        const other = start();

        const pending = disposed.showRecoveryCodes();
        await other.showRecoveryCodes();
        disposed.scope.stop();
        pendingCodes.resolve(['disposed code']);
        await pending;
        await disposed.showRecoveryCodes();
        await disposed.fetchRecoveryCodes();

        expect(requests).toHaveBeenCalledTimes(2);
        expect(disposed.isRecoveryCodesVisible.value).toBe(false);
        expect(disposed.recoveryCodesList.value).toEqual([]);
        expect(other.recoveryCodesList.value).toEqual(['other component code']);
        other.scope.stop();
    });

    it('reports a current failed request and clears the error when hidden', async () => {
        requests.mockResolvedValueOnce(undefined);
        const state = start();

        await state.showRecoveryCodes();
        expect(state.errors.value).toEqual(['Failed to fetch recovery codes']);

        state.hideRecoveryCodes();
        expect(state.errors.value).toEqual([]);
        state.scope.stop();
    });
});
