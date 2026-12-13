/**
 * UniConnect - Global Live Search Dropdown
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        const input = document.getElementById('globalSearchInput');
        const dropdown = document.getElementById('searchDropdown');
        if (!input || !dropdown) return;

        let timer = null;

        input.addEventListener('input', () => {
            clearTimeout(timer);
            const q = input.value.trim();
            if (q.length < 2) {
                dropdown.hidden = true;
                dropdown.innerHTML = '';
                return;
            }

            timer = setTimeout(async () => {
                const res = await UniConnect.api('api/search.php?quick=1&q=' + encodeURIComponent(q));
                if (!res.success || !res.results || res.results.length === 0) {
                    dropdown.innerHTML = '<div class="search-result-row text-muted text-sm">No quick matches. Press Enter for full search.</div>';
                    dropdown.hidden = false;
                    return;
                }
                dropdown.innerHTML = res.results.map(item => `
                    <a href="${UniConnect.escapeHtml(UniConnect.url(item.link))}" class="search-result-row">
                        <span class="badge">${UniConnect.escapeHtml(item.type)}</span>
                        <div>
                            <strong class="text-sm">${UniConnect.escapeHtml(item.title)}</strong>
                            ${item.subtitle ? `<div class="text-xs text-muted">${UniConnect.escapeHtml(item.subtitle)}</div>` : ''}
                        </div>
                    </a>
                `).join('');
                dropdown.hidden = false;
            }, 260);
        });

        document.addEventListener('click', (e) => {
            if (!dropdown.contains(e.target) && e.target !== input) {
                dropdown.hidden = true;
            }
        });
    });
})();
