<script setup>
import { useLayout } from '@/layout/composables/layout';
import { Link, usePage } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

import AppMenu from './AppMenu.vue';

const { layoutState, isDesktop, hideMobileMenu } = useLayout();
const page = usePage();

const sidebarRef = ref(null);
let outsideClickListener = null;

watch(
    () => page.url,
    (newPath) => {
        if (isDesktop()) layoutState.activePath = null;
        else layoutState.activePath = newPath;

        layoutState.overlayMenuActive = false;
        layoutState.mobileMenuActive = false;
        layoutState.menuHoverActive = false;
    },
    { immediate: true },
);

const isMenuOpen = computed(() => Boolean(layoutState.mobileMenuActive || (isDesktop() && layoutState.overlayMenuActive)));

watch(isMenuOpen, (newVal) => {
    if (newVal) bindOutsideClickListener();
    else unbindOutsideClickListener();
});

const bindOutsideClickListener = () => {
    if (!outsideClickListener) {
        outsideClickListener = (event) => {
            if (isOutsideClicked(event)) {
                layoutState.overlayMenuActive = false;
                layoutState.mobileMenuActive = false;
            }
        };

        document.addEventListener('click', outsideClickListener);
        document.addEventListener('touchstart', outsideClickListener, { passive: true });
    }
};

const unbindOutsideClickListener = () => {
    if (outsideClickListener) {
        document.removeEventListener('click', outsideClickListener);
        document.removeEventListener('touchstart', outsideClickListener);
        outsideClickListener = null;
    }
};

const isOutsideClicked = (event) => {
    const sidebarEl = sidebarRef.value?.closest('.layout-sidebar') || sidebarRef.value;
    const topbarButtonEl = document.querySelector('.layout-menu-button');

    if (!sidebarEl) return false;

    return !(
        sidebarEl.isSameNode(event.target) ||
        sidebarEl.contains(event.target) ||
        topbarButtonEl?.isSameNode(event.target) ||
        topbarButtonEl?.contains(event.target)
    );
};

onBeforeUnmount(() => {
    unbindOutsideClickListener();
});
</script>

<template>
    <aside ref="sidebarRef" class="layout-sidebar" aria-label="Primary navigation">
        <!-- Mobile Drawer Header -->
        <div class="sidebar-mobile-header mb-3 flex items-center justify-between border-b border-[var(--maniratn-border)] pb-3">
            <Link href="/dashboard" @click="hideMobileMenu" class="inline-flex items-center gap-2">
                <img src="/logo-mark.png" alt="KaratSetu" class="h-7 w-auto object-contain" />
                <span class="text-base font-extrabold tracking-tight text-[var(--maniratn-ink)]">
                    Karat<span class="text-[var(--maniratn-gold)]">Setu</span>
                </span>
            </Link>
            <button
                type="button"
                @click="hideMobileMenu"
                class="inline-flex h-8 w-8 items-center justify-center rounded-[10px] text-[var(--text-color-secondary)] hover:bg-[var(--surface-hover)] hover:text-[var(--maniratn-ink)] cursor-pointer border-0 bg-transparent transition-colors"
                aria-label="Close navigation drawer"
            >
                <X class="h-4 w-4" :stroke-width="1.65" />
            </button>
        </div>

        <AppMenu />
    </aside>
</template>
