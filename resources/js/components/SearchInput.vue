<script setup lang="ts">
import { Search, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Props {
    modelValue?: string | null;
    placeholder?: string;
    size?: 'md' | 'sm';
    ariaLabel?: string;
    disabled?: boolean;
    autofocus?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    modelValue: '',
    placeholder: 'Search...',
    size: 'md',
    ariaLabel: 'Search',
    disabled: false,
    autofocus: false,
});

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
    (e: 'clear'): void;
    (e: 'enter', value: string): void;
}>();

const inputRef = ref<HTMLInputElement | null>(null);
const isFocused = ref(false);

const currentValue = computed(() => props.modelValue ?? '');
const hasValue = computed(() => currentValue.value.length > 0);
const isActive = computed(() => isFocused.value || hasValue.value);

const onInput = (event: Event) => {
    const target = event.target as HTMLInputElement;
    emit('update:modelValue', target.value);
};

const clearValue = () => {
    if (props.disabled) return;
    emit('update:modelValue', '');
    emit('clear');
    inputRef.value?.focus();
};

const onKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && hasValue.value) {
        event.preventDefault();
        event.stopPropagation();
        clearValue();
    } else if (event.key === 'Enter') {
        emit('enter', currentValue.value);
    }
};

const focus = () => {
    inputRef.value?.focus();
};

defineExpose({ focus, inputRef });
</script>

<template>
    <div
        class="erp-search-input"
        :class="[
            `erp-search-input--${size}`,
            {
                'is-focused': isFocused,
                'has-value': hasValue,
                'is-disabled': disabled,
            },
        ]"
    >
        <Search
            class="erp-search-input__icon"
            :class="{ 'is-active': isActive }"
            :size="size === 'sm' ? 14 : 15"
            :stroke-width="1.65"
            aria-hidden="true"
        />

        <input
            ref="inputRef"
            type="text"
            :value="currentValue"
            :placeholder="placeholder"
            :aria-label="ariaLabel || placeholder"
            :disabled="disabled"
            :autofocus="autofocus"
            spellcheck="false"
            autocomplete="off"
            class="erp-search-input__field"
            @input="onInput"
            @focus="isFocused = true"
            @blur="isFocused = false"
            @keydown="onKeydown"
        />

        <button
            type="button"
            tabindex="-1"
            aria-label="Clear search"
            title="Clear (Esc)"
            class="erp-search-input__clear"
            :class="{ 'is-visible': hasValue && !disabled }"
            :disabled="!hasValue || disabled"
            @mousedown.prevent
            @click="clearValue"
        >
            <X :size="12" :stroke-width="2" />
        </button>
    </div>
</template>
