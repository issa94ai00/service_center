<template>
    <div>
        <label :for="id" class="mb-1 block text-sm font-medium text-slate-700">
            {{ label }}<span v-if="required" class="text-red-500"> *</span>
        </label>
        <slot :id="id" />
    </div>
</template>

<script setup>
import { useId } from 'vue';

defineProps({
    label: { type: String, required: true },
    required: { type: Boolean, default: false },
});

/**
 * A generated id lets the label be tied to the field it names, so clicking the
 * label focuses the input and screen readers announce the pair together. The
 * slot hands the id back to the caller: `<template #default="{ id }">`.
 */
const id = `field-${useId()}`;
</script>
