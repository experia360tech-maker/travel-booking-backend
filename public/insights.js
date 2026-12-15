(() => {
    const root = document.documentElement;
    const theme = document.querySelector('#theme');
    function updateTheme() {
        const dark = root.dataset.theme === 'dark';
        theme.textContent = dark ? 'Light mode' : 'Dark mode';
        theme.setAttribute('aria-pressed', String(dark));
    }
    updateTheme();
    theme.onclick = () => {
        root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        updateTheme();
        try { localStorage.setItem('wayline-theme', root.dataset.theme); } catch {}
    };

    const alerts = document.querySelector('#alerts');
    if (alerts) {
        try { alerts.hidden = sessionStorage.getItem('dismissed') === alerts.dataset.version; } catch {}
        alerts.querySelector('button').onclick = () => {
            alerts.hidden = true;
            try { sessionStorage.setItem('dismissed', alerts.dataset.version); } catch {}
        };
    }
    const cost = document.querySelector('#cost');
    const profit = document.querySelector('#profit');
    if (cost) {
        const currency = new Intl.NumberFormat('en-IN', {style: 'currency', currency: 'INR'});
        cost.oninput = () => {
            profit.value = cost.value && cost.validity.valid
                ? currency.format((Number(profit.dataset.value) - Math.round(cost.valueAsNumber * 100)) / 100)
                : '—';
        };
    }
    const cities = document.querySelector('#map-city');
    const pins = document.querySelectorAll('.pin');
    if (cities) {
        cities.onchange = () => pins.forEach(pin => pin.setAttribute('aria-pressed', String(cities.value === pin.dataset.city)));
        pins.forEach(pin => pin.onclick = () => {
            cities.value = pin.dataset.city;
            cities.onchange();
        });
        cities.onchange();
    }
})();
