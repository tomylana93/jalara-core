<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';
import { ref, useTemplateRef, watch } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Account/ProfileController';
import FormField from '@/components/shared/FormField.vue';
import PasswordInput from '@/components/shared/PasswordInput.vue';
import SectionHeading from '@/components/shared/SectionHeading.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

type DeactivateAccountForm = {
    password: string;
};

const isOpen = ref(false);
const passwordInput = useTemplateRef('passwordInput');

const form = useForm<DeactivateAccountForm>({ password: '' });

// Dismissing the dialog discards the typed password and any error.
watch(isOpen, (open) => {
    if (!open) {
        form.resetAndClearErrors();
    }
});

// On success the server signs the user out and redirects away from this page.
const submit = () =>
    form.submit(ProfileController.deactivate(), {
        preserveScroll: true,
        onError: () => {
            form.reset('password');
            passwordInput.value?.focus();
        },
    });
</script>

<template>
    <section class="space-y-6" aria-labelledby="deactivate-account">
        <SectionHeading
            id="deactivate-account"
            title="Deactivate account"
            description="Stop using your account without deleting your data."
        />

        <div
            class="flex flex-col gap-4 rounded-lg border border-warning/40 bg-warning/10 p-4"
        >
            <div class="flex items-start gap-3">
                <TriangleAlert
                    class="mt-0.5 size-4 shrink-0 text-warning"
                    aria-hidden="true"
                />
                <div class="space-y-1 text-sm">
                    <p class="font-medium">Warning</p>
                    <p>
                        You will be signed out on every device and will not be
                        able to sign in again until an administrator reactivates
                        your account.
                    </p>
                </div>
            </div>

            <Dialog v-model:open="isOpen">
                <DialogTrigger as-child>
                    <Button
                        variant="destructive"
                        class="w-fit"
                        data-test="deactivate-account-button"
                    >
                        Deactivate account
                    </Button>
                </DialogTrigger>
                <DialogContent>
                    <form class="space-y-6" novalidate @submit.prevent="submit">
                        <DialogHeader class="space-y-3">
                            <DialogTitle>
                                Are you sure you want to deactivate your
                                account?
                            </DialogTitle>
                            <DialogDescription>
                                Your account and data are kept, but you will be
                                signed out and blocked from signing in. Enter
                                your password to confirm.
                            </DialogDescription>
                        </DialogHeader>

                        <FormField
                            id="deactivate-password"
                            label="Password"
                            :error="form.errors.password"
                            v-slot="field"
                        >
                            <PasswordInput
                                v-bind="field"
                                ref="passwordInput"
                                v-model="form.password"
                                name="password"
                                autocomplete="current-password"
                            />
                        </FormField>

                        <DialogFooter class="gap-2">
                            <DialogClose as-child>
                                <Button type="button" variant="secondary">
                                    Cancel
                                </Button>
                            </DialogClose>

                            <Button
                                type="submit"
                                variant="destructive"
                                :disabled="form.processing"
                                data-test="confirm-deactivate-account-button"
                            >
                                <Spinner v-if="form.processing" />
                                Deactivate account
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    </section>
</template>
