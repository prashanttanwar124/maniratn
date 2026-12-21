<script setup>
import { useLayout } from '@/layout/composables/layout';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDown } from 'lucide-vue-next';
import { computed } from 'vue';

const { layoutState, isDesktop } = useLayout();
const page = usePage();

const props = defineProps({
    item: {
        type: Object,
        default: () => ({}),
    },
    root: {
        type: Boolean,
        default: true,
    },
    parentPath: {
        type: String,
        default: null,
    },
});

const fullPath = computed(() => (props.item.path ? (props.parentPath ? props.parentPath + props.item.path : props.item.path) : null));

const currentPath = computed(() => String(page.url || '/').split('?')[0]);

const isActive = computed(() => {
    return props.item.path ? layoutState.activePath?.startsWith(fullPath.value) : layoutState.activePath === props.item.to;
});

const isActiveRoute = computed(() => {
    if (!props.item.to) return false;
    if (props.item.exact) {
        return currentPath.value === props.item.to;
    }
    return currentPath.value === props.item.to || currentPath.value.startsWith(`${props.item.to}/`);
});

const isIconComponent = computed(() => props.item.icon && typeof props.item.icon !== 'string');

const itemClick = (event, item) => {
    if (item.disabled) {
        event.preventDefault();
        return;
    }

    if (item.command) {
        item.command({ originalEvent: event, item: item });
    }

    if (item.items) {
        if (isActive.value) {
            layoutState.activePath = layoutState.activePath.replace(item.path, '');
        } else {
            layoutState.activePath = fullPath.value;
            layoutState.menuHoverActive = true;
        }
    } else {
        layoutState.overlayMenuActive = false;
        layoutState.mobileMenuActive = false;
        layoutState.menuHoverActive = false;
    }
};

const onMouseEnter = () => {
    if (isDesktop() && props.root && props.item.items && layoutState.menuHoverActive) {
        layoutState.activePath = fullPath.value;
    }
};
</script>

<template>
    <li :class="{ 'layout-root-menuitem': root, 'active-menuitem': isActive }">
        <div v-if="root && item.visible !== false" class="layout-menuitem-root-text">{{ item.label }}</div>

        <a
            v-if="(!item.to || item.items) && item.visible !== false"
            :href="item.url"
            @click="itemClick($event, item)"
            :class="item.class"
            :target="item.target"
            tabindex="0"
            @mouseenter="onMouseEnter"
        >
            <component
                v-if="isIconComponent"
                :is="item.icon"
                class="layout-menuitem-icon"
                :size="16"
                :stroke-width="1.65"
            />
            <i v-else-if="item.icon" :class="item.icon" class="layout-menuitem-icon" />
            <span class="layout-menuitem-text">{{ item.label }}</span>
            <ChevronDown v-if="item.items" class="layout-submenu-toggler h-3.5 w-3.5" :stroke-width="1.65" />
        </a>

        <Link
            v-if="item.to && !item.items && item.visible !== false"
            @click="itemClick($event, item)"
            :class="[item.class, { 'active-route': isActiveRoute }]"
            tabindex="0"
            :href="item.to"
            @mouseenter="onMouseEnter"
        >
            <component
                v-if="isIconComponent"
                :is="item.icon"
                class="layout-menuitem-icon"
                :size="16"
                :stroke-width="1.65"
            />
            <i v-else-if="item.icon" :class="item.icon" class="layout-menuitem-icon" />
            <span class="layout-menuitem-text">{{ item.label }}</span>
        </Link>

        <Transition v-if="item.items && item.visible !== false" name="layout-submenu">
            <ul v-show="root ? true : isActive" class="layout-submenu">
                <app-menu-item
                    v-for="child in item.items"
                    :key="child.label + '_' + (child.to || child.path)"
                    :item="child"
                    :root="false"
                    :parentPath="fullPath"
                />
            </ul>
        </Transition>
    </li>
</template>
