$(document).on('rex:ready', function (event, container) {
    const root = container[0];
    const ips = root.querySelector('[data-maintenance-ips]');
    const secret = root.querySelector('[data-maintenance-secret]');
    const mode = root.querySelector('[data-maintenance-mode]');

    root.querySelectorAll('[data-maintenance-ip]').forEach(function (button) {
        button.addEventListener('click', function () {
            const list = ips.value.split(',').map((ip) => ip.trim()).filter(Boolean);
            if (!list.includes(button.dataset.maintenanceIp)) {
                list.push(button.dataset.maintenanceIp);
            }
            ips.value = list.join(',');
        });
    });

    if (!secret || !mode) {
        return;
    }

    const generate = function () {
        const bytes = crypto.getRandomValues(new Uint8Array(16));
        return Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
    };

    root.querySelector('[data-maintenance-generate]').addEventListener('click', function () {
        secret.value = generate();
    });

    // Link and password share one secret, so old links stay valid unless it is renewed
    const renew = root.querySelector('[data-maintenance-renew]');
    const checkbox = renew.querySelector('input');
    const savedMode = mode.value;
    const savedSecret = secret.value;

    if (savedMode !== 'URL') {
        return;
    }

    const update = function () {
        renew.hidden = mode.value !== 'password';
        secret.value = !renew.hidden && checkbox.checked ? generate() : savedSecret;
    };
    mode.addEventListener('change', update);
    checkbox.addEventListener('change', update);
});
