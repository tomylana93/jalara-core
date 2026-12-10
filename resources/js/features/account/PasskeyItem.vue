<script setup lang="ts">
import { KeyRound, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import type { Passkey } from '@/types/auth';

const props = defineProps<{
    passkey: Passkey;
}>();

const emit = defineEmits<{
    remove: [id: number, onError: () => void];
}>();

const isDeleting = ref(false);

const handleDelete = () => {
    isDeleting.value = true;
    emit('remove', props.passkey.id, () => {
        isDeleting.value = false;
    });
};
</script>

<template>
    <div
        class="flex items-center justify-between gap-4 border-b p-4 last:border-b-0"
    >
        <div class="flex min-w-0 items-center gap-4">
            <div
                class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-muted"
            >
                <KeyRound
                    class="size-5 text-muted-foreground"
                    aria-hidden="true"
                />
            </div>
            <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-2.5">
                    <p class="font-medium break-words">{{ passkey.name }}</p>
                    <Badge v-if="passkey.authenticator" variant="outline">
                        {{ passkey.authenticator }}
                    </Badge>
                </div>
                <p class="text-sm text-muted-foreground">
                    Added {{ passkey.created_at_diff }}
                    <template v-if="passkey.last_used_at_diff">
                        <span class="mx-1" aria-hidden="true">/</span>
                        Last used {{ passkey.last_used_at_diff }}
                    </template>
                </p>
            </div>
        </div>

        <Dialog>
            <DialogTrigger as-child>
                <Button
                    variant="ghost"
                    size="sm"
                    class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                >
                    <Trash2 class="size-4" aria-hidden="true" />
                    <span class="sr-only">Remove {{ passkey.name }}</span>
                </Button>
            </DialogTrigger>

            <DialogContent>
                <DialogTitle>Remove passkey</DialogTitle>
                <DialogDescription>
                    Are you sure you want to remove the "{{ passkey.name }}"
                    passkey? You will no longer be able to use it to sign in.
                </DialogDescription>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button variant="secondary">Cancel</Button>
                    </DialogClose>
                    <Button
                        variant="destructive"
                        :disabled="isDeleting"
                        @click="handleDelete"
                    >
                        <Spinner v-if="isDeleting" />
                        Remove passkey
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
