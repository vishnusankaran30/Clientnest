import Alpine from '@alpinejs/csp';

const COLLAPSE_KEY = 'sidebar-collapsed';

/** Sidebar: slides in on mobile, collapses to icons on large screens. */
Alpine.data('sidebar', () => ({
    isOpen: false,
    collapsed: false,
    init() { this.collapsed = localStorage.getItem(COLLAPSE_KEY) === '1'; },
    open() { this.isOpen = true; },
    close() { this.isOpen = false; },
    toggleCollapsed() {
        this.collapsed = !this.collapsed;
        localStorage.setItem(COLLAPSE_KEY, this.collapsed ? '1' : '0');
    },
    get panelClass() { return this.isOpen ? 'translate-x-0' : '-translate-x-full'; },
    get collapsedState() { return this.collapsed ? 'true' : 'false'; },
}));

/** Click-to-open menu. */
Alpine.data('dropdown', () => ({
    isOpen: false,
    toggle() { this.isOpen = !this.isOpen; },
    close() { this.isOpen = false; },
}));

/**
 * Password field: show/hide button and optional strength meter.
 * The meter is only advice; the real rules are checked on the server.
 */
Alpine.data('passwordInput', () => ({
    visible: false,
    level: '',
    init() {
        // Never submit a visible text field: browsers may remember what was typed in it.
        this.$root.closest('form')?.addEventListener('submit', () => {
            this.visible = false;
            this.$refs.input.type = 'password';
        });
    },
    keepFocus() {},
    toggle() {
        const input = this.$refs.input;
        const { selectionStart, selectionEnd } = input;

        this.visible = !this.visible;
        input.type = this.visible ? 'text' : 'password';
        input.focus();
        // Changing the type can move the cursor, so put it back afterwards.
        requestAnimationFrame(() => input.setSelectionRange(selectionStart, selectionEnd));
    },
    measure() {
        const value = this.$refs.input.value;
        const meetsRules = value.length >= 8
            && /[a-z]/.test(value) && /[A-Z]/.test(value)
            && /\d/.test(value) && /[^A-Za-z0-9]/.test(value);

        if (value === '') this.level = '';
        else if (!meetsRules) this.level = 'weak';
        else this.level = value.length >= 12 ? 'strong' : 'medium';
    },
    get hidden() { return !this.visible; },
    get buttonLabel() { return this.visible ? 'Hide password' : 'Show password'; },
    get pressed() { return this.visible ? 'true' : 'false'; },
    get barClass() {
        return {
            weak: 'w-1/3 bg-danger',
            medium: 'w-2/3 bg-secondary',
            strong: 'w-full bg-success',
        }[this.level] ?? 'w-0';
    },
}));

/** Two-factor page: switch between app code and recovery code. */
Alpine.data('twoFactorForm', () => ({
    recovery: false,
    init() { this.recovery = this.$root.dataset.recovery === '1'; },
    toggle() { this.recovery = !this.recovery; },
    get usingCode() { return !this.recovery; },
}));

/** Login page: count down while rate limited or locked out. */
Alpine.data('countdown', () => ({
    left: 0,
    init() {
        this.left = Number(this.$root.dataset.retryAfter || 0);

        if (this.left > 0) {
            const timer = setInterval(() => {
                this.left -= 1;
                if (this.left <= 0) clearInterval(timer);
            }, 1000);
        }
    },
    get waiting() { return this.left > 0; },
    get clock() { return `${Math.floor(this.left / 60)}:${String(this.left % 60).padStart(2, '0')}`; },
}));

/** A button that opens a <dialog>. */
Alpine.data('modal', () => ({
    init() {
        if (this.$root.dataset.open === '1') this.$nextTick(() => this.show());
    },
    show() { this.$refs.dialog.showModal(); },
    close() { this.$refs.dialog.close(); },
}));
