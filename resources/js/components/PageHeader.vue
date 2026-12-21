<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';
import type { Component } from 'vue';

export interface PageBreadcrumb {
    label: string;
    href?: string;
}

interface Props {
    title: string;
    subtitle?: string;
    eyebrow?: string;
    breadcrumbs?: PageBreadcrumb[];
    icon?: Component;
}

withDefaults(defineProps<Props>(), {
    subtitle: '',
    eyebrow: '',
    breadcrumbs: () => [],
});
</script>

<template>
    <header class="page-card">
        <div class="page-card__main">
            <div v-if="icon" class="page-card__icon" aria-hidden="true">
                <component :is="icon" :size="19" :stroke-width="1.65" />
            </div>

            <div class="min-w-0 flex-1">
                <nav v-if="breadcrumbs && breadcrumbs.length > 0" class="page-card__breadcrumbs" aria-label="Breadcrumb">
                    <template v-for="(crumb, index) in breadcrumbs" :key="`${crumb.label}-${index}`">
                        <Link
                            v-if="crumb.href && index < breadcrumbs.length - 1"
                            :href="crumb.href"
                            class="page-card__crumb-link"
                        >
                            {{ crumb.label }}
                        </Link>
                        <span v-else class="page-card__crumb-current">{{ crumb.label }}</span>
                        <ChevronRight
                            v-if="index < breadcrumbs.length - 1"
                            class="page-card__crumb-sep"
                            :size="13"
                            :stroke-width="1.65"
                            aria-hidden="true"
                        />
                    </template>
                </nav>
                <p v-else-if="eyebrow" class="page-card__eyebrow">{{ eyebrow }}</p>

                <div class="page-card__title-row">
                    <h1 class="page-card__title">{{ title }}</h1>
                    <slot name="meta" />
                </div>

                <p v-if="subtitle" class="page-card__subtitle">{{ subtitle }}</p>
            </div>
        </div>

        <div v-if="$slots.actions" class="page-card__actions">
            <slot name="actions" />
        </div>
    </header>
</template>
