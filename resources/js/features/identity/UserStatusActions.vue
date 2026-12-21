<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';
import { ref, useTemplateRef, watch } from 'vue';
import {
    reactivate,
    suspend,
} from '@/actions/App/Http/Controllers/Identity/UserController';
import AlertError from '@/components/shared/AlertError.vue';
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
import type { UserRow } from '@/types';
import UserStatusBadge from './UserStatusBadge.vue';

const props = defineProps<{ user: UserRow }>();

type UserStatusForm = Record<string, never>;

const isOpen = ref(false);
const confirmButton = useTemplateRef('confirmButton');

const form = useForm<UserStatusForm>({});

// Dismissing the dialog discards any error.
watch(isOpen, (open) => {
    if (!open) {
        form.resetAndClearErrors();
    }
});

// Refusals (for example the last administrator) arrive under `status`.
const suspendUser = () =>
    form.submit(suspend(props.user), {
        preserveScroll: true,
        onSuccess: () => (isOpen.value = false),
        onError: () => confirmButton.value?.$el?.focus(),
    });

const reactivateUser = () =>
    form.submit(reactivate(props.user), { preserveScroll: true });
</script>

<template>
    <section class="space-y-6" aria-labelledby="user-status">
        <SectionHeading
            id="user-status"
            title="Account status"
            description="Control whether this user can sign in."
        />

        <p class="flex items-center gap-2 text-sm">
            Current status:
            <UserStatusBadge :status="user.status" />
        </p>

        <AlertError
            v-if="form.errors.status && !isOpen"
            :errors="[form.errors.status]"
        />

        <div
            v-if="user.status === 'active'"
            class="flex flex-col gap-4 rounded-lg border border-warning/40 bg-warning/10 p-4"
        >
            <div class="flex items-start gap-3">
                <TriangleAlert
                    class="mt-0.5 size-4 shrink-0 text-warning"
                    aria-hidden="true"
                />
                <p class="text-sm">
                    Suspending signs the user out on every device and blocks
                    sign-in until an administrator reactivates the account.
                </p>
            </div>

            <Dialog v-model:open="isOpen">
                <DialogTrigger as-child>
                    <Button
                        variant="destructive"
                        class="w-fit"
                        data-test="suspend-user-button"
                    >
                        Suspend user
                    </Button>
                </DialogTrigger>
                <DialogContent>
                    <form
                        class="space-y-6"
                        novalidate
                        @submit.prevent="suspendUser"
                    >
                        <DialogHeader class="space-y-3">
                            <DialogTitle>Suspend {{ user.name }}?</DialogTitle>
                            <DialogDescription>
                                The user is signed out everywhere and cannot
                                sign in until reactivated. Their data is kept.
                            </DialogDescription>
                        </DialogHeader>

                        <AlertError
                            v-if="form.errors.status"
                            :errors="[form.errors.status]"
                        />

                        <DialogFooter class="gap-2">
                            <DialogClose as-child>
                                <Button type="button" variant="secondary">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button
                                ref="confirmButton"
                                type="submit"
                                variant="destructive"
                                :disabled="form.processing"
                                data-test="confirm-suspend-user-button"
                            >
                                <Spinner v-if="form.processing" />
                                Suspend user
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>

        <Button
            v-else
            type="button"
            :disabled="form.processing"
            data-test="reactivate-user-button"
            @click="reactivateUser"
        >
            <Spinner v-if="form.processing" />
            Reactivate user
        </Button>
    </section>
</template>
