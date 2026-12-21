import { computed, reactive } from 'vue';

const THEME_STORAGE_KEY = 'karatsetu-theme';

const getInitialDarkTheme = () => {
    if (typeof window === 'undefined') return false;
    try {
        if (document.documentElement.classList.contains('dark') || document.documentElement.classList.contains('app-dark')) {
            return true;
        }
        return localStorage.getItem(THEME_STORAGE_KEY) === 'dark';
    } catch {
        return false;
    }
};

const layoutConfig = reactive({
    preset: 'Nora',
    primary: 'maniratn',
    surface: null,
    darkTheme: getInitialDarkTheme(),
    menuMode: 'static',
});

const layoutState = reactive({
    staticMenuInactive: false,
    overlayMenuActive: false,
    mobileMenuActive: false,
    profileSidebarVisible: false,
    configSidebarVisible: false,
    sidebarExpanded: false,
    menuHoverActive: false,
    activeMenuItem: null,
    activePath: null,
});

let isTransitionRunning = false;

const applyThemeState = (nextDark) => {
    layoutConfig.darkTheme = nextDark;
    const root = document.documentElement;
    root.classList.toggle('dark', nextDark);
    root.classList.toggle('app-dark', nextDark);
    root.style.colorScheme = nextDark ? 'dark' : 'light';
    try {
        localStorage.setItem(THEME_STORAGE_KEY, nextDark ? 'dark' : 'light');
    } catch {
        // Ignore storage errors in restricted contexts
    }
};

const runFallbackBubble = (nextDark) => {
    const root = document.documentElement;
    const originX = 'calc(100vw - 20px)';
    const originY = 'calc(100vh - 20px)';
    const maxRadius = Math.hypot(window.innerWidth, window.innerHeight) + 32;

    const overlay = document.createElement('div');
    overlay.className = 'theme-bubble-fallback';
    overlay.style.background = nextDark ? '#091413' : '#f5f8f7';
    document.body.appendChild(overlay);

    root.classList.add('theme-transitioning');

    const duration = nextDark ? 680 : 560;
    const easing = 'cubic-bezier(0.22, 1, 0.36, 1)';

    if (nextDark) {
        overlay.style.clipPath = `circle(0px at ${originX} ${originY})`;
        const anim = overlay.animate(
            [
                { clipPath: `circle(0px at ${originX} ${originY})`, opacity: 0.92 },
                { clipPath: `circle(${maxRadius}px at ${originX} ${originY})`, opacity: 1 },
            ],
            { duration: Math.round(duration * 0.55), easing, fill: 'forwards' },
        );
        anim.onfinish = () => {
            applyThemeState(true);
            const fade = overlay.animate([{ opacity: 1 }, { opacity: 0 }], {
                duration: Math.round(duration * 0.45),
                easing: 'ease-out',
                fill: 'forwards',
            });
            fade.onfinish = () => {
                overlay.remove();
                root.classList.remove('theme-transitioning');
                isTransitionRunning = false;
            };
        };
    } else {
        overlay.style.background = '#091413';
        applyThemeState(false);
        const anim = overlay.animate(
            [
                { clipPath: `circle(${maxRadius}px at ${originX} ${originY})` },
                { clipPath: `circle(0px at ${originX} ${originY})` },
            ],
            { duration, easing, fill: 'forwards' },
        );
        anim.onfinish = () => {
            overlay.remove();
            root.classList.remove('theme-transitioning');
            isTransitionRunning = false;
        };
    }
};

export function useLayout() {
    const toggleDarkMode = () => {
        if (typeof window === 'undefined' || isTransitionRunning) {
            return;
        }

        const nextDark = !layoutConfig.darkTheme;
        const prefersReducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

        if (prefersReducedMotion) {
            applyThemeState(nextDark);
            return;
        }

        isTransitionRunning = true;

        if (typeof document.startViewTransition !== 'function') {
            runFallbackBubble(nextDark);
            return;
        }

        const root = document.documentElement;
        const originX = 'calc(100vw - 20px)';
        const originY = 'calc(100vh - 20px)';
        const maxRadius = Math.hypot(window.innerWidth, window.innerHeight) + 32;

        root.classList.add('theme-transitioning', nextDark ? 'theme-to-dark' : 'theme-to-light');

        const transition = document.startViewTransition(() => {
            applyThemeState(nextDark);
        });

        transition.ready
            .then(() => {
                const keyframes = nextDark
                    ? [
                          `circle(0px at ${originX} ${originY})`,
                          `circle(${maxRadius}px at ${originX} ${originY})`,
                      ]
                    : [
                          `circle(${maxRadius}px at ${originX} ${originY})`,
                          `circle(0px at ${originX} ${originY})`,
                      ];

                document.documentElement.animate(
                    { clipPath: keyframes },
                    {
                        duration: nextDark ? 680 : 560,
                        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                        pseudoElement: nextDark ? '::view-transition-new(root)' : '::view-transition-old(root)',
                        fill: 'forwards',
                    },
                );
            })
            .catch(() => {
                // Ensure theme is still applied even if animation promise rejects
            });

        transition.finished.finally(() => {
            root.classList.remove('theme-transitioning', 'theme-to-dark', 'theme-to-light');
            isTransitionRunning = false;
        });
    };

    const isDesktop = () => {
        if (typeof window === 'undefined') return true;
        return window.innerWidth >= 1025;
    };

    const toggleMenu = () => {
        if (isDesktop()) {
            if (layoutConfig.menuMode === 'static') {
                layoutState.staticMenuInactive = !layoutState.staticMenuInactive;
            }

            if (layoutConfig.menuMode === 'overlay') {
                layoutState.overlayMenuActive = !layoutState.overlayMenuActive;
            }
        } else {
            layoutState.mobileMenuActive = !layoutState.mobileMenuActive;
        }
    };

    const toggleConfigSidebar = () => {
        layoutState.configSidebarVisible = !layoutState.configSidebarVisible;
    };

    const hideMobileMenu = () => {
        layoutState.mobileMenuActive = false;
    };

    const changeMenuMode = (event) => {
        layoutConfig.menuMode = event.value;
        layoutState.staticMenuInactive = false;
        layoutState.mobileMenuActive = false;
        layoutState.sidebarExpanded = false;
        layoutState.menuHoverActive = false;
    };

    const isDarkTheme = computed(() => layoutConfig.darkTheme);
    const hasOpenOverlay = computed(() => layoutState.overlayMenuActive);

    return {
        layoutConfig,
        layoutState,
        isDarkTheme,
        toggleDarkMode,
        toggleConfigSidebar,
        toggleMenu,
        hideMobileMenu,
        changeMenuMode,
        isDesktop,
        hasOpenOverlay,
    };
}
