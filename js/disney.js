/**
 * Подключение Disney API через PHP-прокси на нашем сервере.
 * Прокси обходит CORS и подделывает User-Agent (Disney API без него отдаёт 403).
 */

(function () {
    'use strict';

    const container = document.getElementById('disney-characters');
    if (!container) return;

    const grid     = container.querySelector('.disney-grid');
    const refresh  = container.querySelector('.disney-refresh');
    const status   = container.querySelector('.disney-status');

    function setStatus(text, kind) {
        status.textContent = text || '';
        status.className = 'disney-status' + (kind ? ' ' + kind : '');
    }

    function placeholderCard() {
        const card = document.createElement('div');
        card.className = 'disney-card disney-card-skeleton';
        card.innerHTML = `
            <div class="disney-img-wrap"></div>
            <div class="disney-name"></div>
            <div class="disney-films"></div>
        `;
        return card;
    }

    function renderSkeleton() {
        grid.innerHTML = '';
        for (let i = 0; i < 8; i++) grid.appendChild(placeholderCard());
    }

    function renderCharacters(items) {
        grid.innerHTML = '';
        if (!items.length) {
            setStatus('Персонажи не найдены', 'error');
            return;
        }
        items.forEach(ch => {
            const films = (ch.films || []).slice(0, 2).join(', ');
            const card = document.createElement('article');
            card.className = 'disney-card';

            const imgWrap = document.createElement('div');
            imgWrap.className = 'disney-img-wrap';
            if (ch.imageUrl) {
                const img = new Image();
                img.alt = ch.name || 'Disney character';
                img.loading = 'lazy';
                img.src = ch.imageUrl;
                img.onerror = function () { imgWrap.classList.add('no-image'); };
                imgWrap.appendChild(img);
            } else {
                imgWrap.classList.add('no-image');
            }

            const name = document.createElement('div');
            name.className = 'disney-name';
            name.textContent = ch.name || 'Без имени';

            const meta = document.createElement('div');
            meta.className = 'disney-films';
            meta.textContent = films || 'Disney';

            card.appendChild(imgWrap);
            card.appendChild(name);
            card.appendChild(meta);
            grid.appendChild(card);
        });
    }

    async function loadCharacters() {
        renderSkeleton();
        setStatus('Загружаем персонажей…', '');

        try {
            const page = Math.floor(Math.random() * 30) + 1;
            // Дергаем СВОЙ прокси, а не api.disneyapi.dev напрямую
            const resp = await fetch('api/disney.php?page=' + page + '&pageSize=8');
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            const json = await resp.json();
            const items = (json.data || []).filter(ch => ch.imageUrl);
            renderCharacters(items.slice(0, 8));
            if (json.fallback) {
                setStatus('Disney API временно недоступен — показаны базовые персонажи.', '');
            } else {
                setStatus('', '');
            }
        } catch (err) {
            console.error('Disney proxy error:', err);
            grid.innerHTML = '';
            setStatus('Не удалось загрузить персонажей.', 'error');
        }
    }

    refresh && refresh.addEventListener('click', loadCharacters);
    loadCharacters();
})();
