/**
 * This will track all the images and fonts for publishing.
 */
import.meta.glob(["../images/**", "../fonts/**"]);

/**
 * Main vue bundler.
 */
import { createApp } from "vue/dist/vue.esm-bundler";

/**
 * Main root application registry.
 */
window.app = createApp({
    data() {
        return {
            isMenuActive: false,

            hoveringMenu: '',

            hoverCloseTimer: null,

            flyoutTop: 64,

            flyoutLeft: 200,

            flyoutSide: 'left',

            lastScrollY: 0,
        };
    },

    created() {
        window.addEventListener('click', this.handleFocusOut);
        window.addEventListener('keydown', this.handleEscapeKey);
        this.lastScrollY = Math.max((window.scrollY ?? window.pageYOffset ?? 0), 0);
        document.body.classList.remove('is-scrolling-down');
        window.addEventListener('scroll', this.handleScrollDirection, { passive: true });

        // Keep initial load in normal state when page is at/near top.
        this.handleScrollDirection();
    },

    beforeDestroy() {
        window.removeEventListener('click', this.handleFocusOut);
        window.removeEventListener('keydown', this.handleEscapeKey);
        window.removeEventListener('scroll', this.handleScrollDirection);
        this.cancelCloseSidebarMenu();
        document.body.classList.remove('is-scrolling-down');
    },

    beforeUnmount() {
        window.removeEventListener('click', this.handleFocusOut);
        window.removeEventListener('keydown', this.handleEscapeKey);
        window.removeEventListener('scroll', this.handleScrollDirection);
        this.cancelCloseSidebarMenu();
        document.body.classList.remove('is-scrolling-down');
    },

    methods: {
        onSubmit() {},

        onInvalidSubmit({ values, errors, results }) {
            setTimeout(() => {
                const errorKeys = Object.entries(errors)
                    .map(([key, value]) => ({ key, value }))
                    .filter(error => error["value"].length);

                let firstErrorElement = document.querySelector('[name="' + errorKeys[0]["key"] + '"]');

                firstErrorElement.scrollIntoView({
                    behavior: "smooth",
                    block: "center"
                });
            }, 100);
        },

        openSidebarMenu(key, event) {
            this.cancelCloseSidebarMenu();
            this.hoveringMenu = key;
            this.isMenuActive = true;
            this.positionSidebarFlyout(event);
        },

        toggleSidebarMenu(key, event) {
            if (this.hoveringMenu === key && this.isMenuActive) {
                this.closeSidebarMenu();

                return;
            }

            this.openSidebarMenu(key, event);
        },

        cancelCloseSidebarMenu() {
            if (this.hoverCloseTimer) {
                clearTimeout(this.hoverCloseTimer);
                this.hoverCloseTimer = null;
            }
        },

        scheduleCloseSidebarMenu() {
            this.cancelCloseSidebarMenu();
            this.hoverCloseTimer = setTimeout(() => {
                this.closeSidebarMenu();
            }, 140);
        },

        closeSidebarMenu() {
            this.cancelCloseSidebarMenu();
            this.hoveringMenu = '';
            this.isMenuActive = false;
        },

        positionSidebarFlyout(event) {
            const sidebar = this.$refs.sidebar;
            const trigger = event?.currentTarget;

            if (! sidebar || ! trigger) {
                return;
            }

            const sidebarRect = sidebar.getBoundingClientRect();
            const itemRect = trigger.getBoundingClientRect();
            const isRtl = document.documentElement.dir === 'rtl';

            this.flyoutSide = isRtl ? 'right' : 'left';
            this.flyoutLeft = Math.round(isRtl ? (window.innerWidth - sidebarRect.left) : sidebarRect.right);

            const desiredTop = Math.max(66, Math.round(itemRect.top));
            this.flyoutTop = desiredTop;

            this.$nextTick(() => {
                const flyout = sidebar.querySelector(`[data-flyout-key="${this.hoveringMenu}"]`);

                if (! flyout) {
                    return;
                }

                const flyoutRect = flyout.getBoundingClientRect();
                const maxTop = Math.max(66, window.innerHeight - Math.ceil(flyoutRect.height) - 16);

                this.flyoutTop = Math.min(desiredTop, maxTop);
            });
        },

        handleEscapeKey(event) {
            if (event.key === 'Escape') {
                this.closeSidebarMenu();
            }
        },

        /**
         * Closes an open submenu flyout when the click lands outside the
         * sidebar. The sidebar width itself is owned solely by the collapse
         * toggle, so nothing here touches `sidebar-collapsed`.
         */
        handleFocusOut(event) {
            const sidebar = this.$refs.sidebar;

            if (
                sidebar &&
                !sidebar.contains(event.target)
            ) {
                this.closeSidebarMenu();
            }
        },

        handleScrollDirection() {
            const topThreshold = 0;
            const currentScrollY = Math.max((window.scrollY ?? window.pageYOffset ?? 0), 0);
            const scrollDelta = currentScrollY - this.lastScrollY;

            if (currentScrollY == topThreshold) {
                document.body.classList.remove('is-scrolling-down');
                this.lastScrollY = currentScrollY;

                return;
            }

            if (Math.abs(scrollDelta) < 2) {
                return;
            }

            if (scrollDelta > 0) {
                document.body.classList.add('is-scrolling-down');
            }

            this.lastScrollY = currentScrollY;
        },
    },
});

/**
 * Global plugins registration.
 */
import Admin from "./plugins/admin";
import Axios from "./plugins/axios";
import Emitter from "./plugins/emitter";
import Flatpickr from "./plugins/flatpickr";
import VeeValidate from "./plugins/vee-validate";
import CreateElement from "./plugins/createElement";
import Draggable from "./plugins/draggable";
import VueCal from "./plugins/vue-cal";

[
    Admin,
    Axios,
    Emitter,
    CreateElement,
    Draggable,
    Flatpickr,
    VeeValidate,
    VueCal,
].forEach((plugin) => app.use(plugin));

/**
 * Global directives.
 */
import Debounce from "./directives/debounce";
import DOMPurify from "./directives/dompurify";
import ToolTip from "./directives/tooltip";

app.directive("debounce", Debounce);
app.directive("safe-html", DOMPurify);
app.directive("tooltip", ToolTip);

export default app;

