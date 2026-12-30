(function () {
    const dataEl = document.getElementById('pandata-i18n');
    let messages = {};

    if (dataEl && typeof dataEl.textContent === 'string' && dataEl.textContent.trim() !== '') {
        try {
            const parsed = JSON.parse(dataEl.textContent);
            if (parsed && typeof parsed === 'object') {
                messages = parsed;
            }
        } catch (error) {
            messages = {};
        }
    }

    function t(key, params, fallback) {
        let template = Object.prototype.hasOwnProperty.call(messages, key)
            ? String(messages[key])
            : (typeof fallback === 'string' ? fallback : key);

        if (params && typeof params === 'object') {
            Object.keys(params).forEach((name) => {
                template = template.split(':' + name).join(String(params[name]));
            });
        }

        return template;
    }

    window.PanDataI18n = {
        locale: document.documentElement.lang === 'pl' ? 'pl' : 'en',
        messages,
        t,
    };
})();
