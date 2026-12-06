<script setup lang="ts">
defineProps<{
    message?: string | null;
}>();
</script>

<template>
    <p v-if="message" role="alert" class="text-xs font-medium text-rose-600">
        {{ message }}
    </p>
</template>
