(() => {
    const form = document.querySelector('.hibe-form');
    if (!form) return;
    const cfg = window.hibePanel;
    const view = form.querySelector('.hibe-preview');
    const setPreview = html => {
        view.innerHTML = html;
        document.dispatchEvent(new CustomEvent('hibe:preview', {detail:{root:view}}));
    };
    if (view) setPreview(cfg.initial);
    let timer, controller;
    const field = key => form.elements.namedItem('settings[' + key + ']');
    const refresh = () => {
        if (!view) return;
        clearTimeout(timer);
        controller?.abort();
        timer = setTimeout(async () => {
            const body = new FormData(form);
            body.set('action', cfg.action);
            controller = new AbortController();
            try {
                const response = await fetch(window.ajaxurl, {method:'POST', body, signal:controller.signal});
                const result = await response.json();
                if (!result.success) throw new Error();
                setPreview(result.data);
                form.querySelector('.hibe-feedback').textContent = '';
            } catch (e) {
                if (e.name !== 'AbortError') form.querySelector('.hibe-feedback').textContent = cfg.error;
            }
        }, 330);
    };
    form.addEventListener('input', event => {
        if (event.target.name === 'preferences[dark]') {
            form.closest('.hibe-panel').dataset.theme = event.target.checked ? 'dark' : 'light';
        }
        if (event.target === field('design')) {
            for (const [key,value] of Object.entries(cfg.presets[event.target.value] || {})) {
                const node = field(key);
                if (!node) continue;
                if (node.type === 'checkbox') node.checked = Boolean(value);
                else node.value = value;
            }
        }
        if (event.target.name?.startsWith('settings[')) refresh();
    });
    form.addEventListener('submit', event => {
        if (event.submitter?.name === 'reset_settings' && !window.confirm(cfg.reset)) event.preventDefault();
    });
    for (const btn of form.querySelectorAll('.hibe-choose')) {
        btn.addEventListener('click', () => {
            const media = wp.media({title:btn.textContent, multiple:false, library:{type:'image'}});
            media.on('select', () => {
                const image = media.state().get('selection').first().toJSON();
                const target = btn.parentNode.querySelector('input');
                target.value = image.id;
                const thumb = new Image();
                thumb.alt = '';
                thumb.src = image.sizes?.thumbnail?.url || image.url;
                btn.nextElementSibling.replaceChildren(thumb);
                target.dispatchEvent(new Event('input',{bubbles:true}));
            });
            media.open();
        });
    }
})();
