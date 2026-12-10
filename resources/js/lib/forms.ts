import type { Errors } from '@inertiajs/core';

/**
 * Moves focus to the first invalid field after a failed submission. Field
 * controls use their payload key as their id, so the error bag maps to them.
 */
export function focusFirstError(errors: Errors): void {
    const [firstField] = Object.keys(errors);

    if (firstField) {
        document.getElementById(firstField)?.focus();
    }
}
