function syncThemeSwitches(isDark) {
    document.querySelectorAll('[data-theme-toggle]').forEach((el) => {
        el.setAttribute('aria-checked', isDark ? 'true' : 'false');
    });
}

window.toggleQrevenTheme = function () {
    const isDark = document.documentElement.classList.toggle('dark');
    syncThemeSwitches(isDark);
    try {
        localStorage.setItem('qreven-theme', isDark ? 'dark' : 'light');
    } catch (_) {}
};

document.addEventListener('DOMContentLoaded', () => {
    syncThemeSwitches(document.documentElement.classList.contains('dark'));
});

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-password-toggle]');
    if (!toggle) {
        return;
    }

    const wrapper = toggle.closest('[data-password-wrapper]');
    const input = wrapper?.querySelector('input');
    if (!input) {
        return;
    }

    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';

    const showIcon = toggle.querySelector('[data-password-icon="show"]');
    const hideIcon = toggle.querySelector('[data-password-icon="hide"]');
    showIcon?.classList.toggle('hidden', isHidden);
    hideIcon?.classList.toggle('hidden', !isHidden);

    const label = isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
    toggle.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
    toggle.setAttribute('aria-label', label);
    toggle.setAttribute('title', label);
});
