import Sortable from 'sortablejs';

/**
 * Pipeline board: drag a card to another column, save with fetch(), and put the
 * card back if the server refuses.
 */
const board = document.querySelector('[data-board]');

if (board) {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const errorBox = board.querySelector('[data-board-error]');
    const money = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const showError = (message) => {
        errorBox.textContent = message; // textContent, never innerHTML: no XSS
        errorBox.hidden = !message;
    };

    const updateHeaders = (columns) => {
        for (const [status, summary] of Object.entries(columns)) {
            const column = board.querySelector(`[data-column="${status}"]`);
            column.querySelector('[data-count]').textContent = summary.count;
            column.querySelector('[data-total]').textContent = money.format(summary.total);
        }
    };

    const save = async (card, status) => {
        const response = await fetch(card.dataset.url, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': token, // Laravel rejects the request without it
            },
            body: JSON.stringify({ status }),
        });

        // A redirect means we were signed out; 419 means the CSRF token expired.
        if (response.redirected || response.status === 401 || response.status === 419) {
            throw new Error('Your session has ended. Reload the page and sign in again.');
        }

        if (!response.ok) {
            throw new Error('The change could not be saved. Reload the page and try again.');
        }

        return response.json();
    };

    board.querySelectorAll('[data-cards]').forEach((list) => {
        Sortable.create(list, {
            group: 'pipeline', // lets cards move between columns
            sort: false, // order inside a column is not stored
            animation: 150,
            delay: 150, // on touch screens, press and hold so swiping still scrolls
            delayOnTouchOnly: true,
            onEnd: async ({ item, from, to, oldIndex }) => {
                if (from === to) {
                    return;
                }

                showError('');

                try {
                    const data = await save(item, to.dataset.status);
                    updateHeaders(data.columns);
                } catch (error) {
                    from.insertBefore(item, from.children[oldIndex] ?? null);
                    showError(error instanceof TypeError ? 'Network error. The change was not saved.' : error.message);
                }
            },
        });
    });
}
