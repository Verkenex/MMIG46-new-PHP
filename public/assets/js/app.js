document.addEventListener('DOMContentLoaded', () => {
    const navButton = document.querySelector('[data-nav]');
    const header = document.querySelector('.site-header');

    if (navButton && header) {
        navButton.addEventListener('click', () => {
            const isOpen = header.classList.toggle('open');
            navButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    const cookie = document.getElementById('cookie');
    const cookieButton = document.querySelector('[data-cookie]');

    if (cookie && !localStorage.getItem('mmig46_cookie_ok')) {
        cookie.classList.add('show');
    }

    if (cookieButton) {
        cookieButton.addEventListener('click', () => {
            localStorage.setItem('mmig46_cookie_ok', '1');
            if (cookie) {
                cookie.classList.remove('show');
            }
        });
    }

    const userSearch = document.querySelector('[data-admin-user-search]');
    const userRows = Array.from(document.querySelectorAll('[data-admin-user-row]'));
    if (userSearch && userRows.length > 0) {
        const input = userSearch.querySelector('input');
        const status = userSearch.querySelector('[role="status"]');
        const searchableRows = userRows.map((row) => ({
            row,
            text: [row.cells[0].textContent, row.cells[1].textContent].join(' ').toLocaleLowerCase(),
        }));

        const filterUsers = () => {
            const query = input.value.trim().toLocaleLowerCase();
            let matches = 0;
            searchableRows.forEach(({ row, text }) => {
                const matchesQuery = text.includes(query);
                row.hidden = !matchesQuery;
                matches += Number(matchesQuery);
            });
            status.hidden = matches > 0;
        };

        userSearch.hidden = false;
        input.addEventListener('input', filterUsers);
        filterUsers();
    }

    const dialogOpeners = new WeakMap();

    document.querySelectorAll('[data-admin-dialog-open]').forEach((button) => {
        button.addEventListener('click', () => {
            const dialog = document.getElementById(button.dataset.adminDialogOpen || '');
            if (dialog instanceof HTMLDialogElement) {
                dialogOpeners.set(dialog, button);
                dialog.showModal();
                document.body.classList.add('admin-dialog-open');
            }
        });
    });

    document.querySelectorAll('.admin-edit-dialog').forEach((dialog) => {
        if (!(dialog instanceof HTMLDialogElement)) {
            return;
        }

        dialog.querySelectorAll('[data-admin-dialog-close]').forEach((button) => {
            button.addEventListener('click', () => dialog.close());
        });

        dialog.addEventListener('click', (event) => {
            const bounds = dialog.getBoundingClientRect();
            const outside = event.clientX < bounds.left
                || event.clientX > bounds.right
                || event.clientY < bounds.top
                || event.clientY > bounds.bottom;
            if (outside) {
                dialog.close();
            }
        });

        dialog.addEventListener('close', () => {
            if (!document.querySelector('.admin-edit-dialog[open]')) {
                document.body.classList.remove('admin-dialog-open');
            }
            const opener = dialogOpeners.get(dialog);
            if (opener instanceof HTMLElement) {
                opener.focus();
            }
        });
    });
});

document.addEventListener('DOMContentLoaded', () => {
    const invitation = document.getElementById('meeting-invitation');
    const dialog = document.getElementById('meeting-dialog');
    if (!invitation || !dialog || typeof dialog.showModal !== 'function') return;

    const summary = invitation.querySelector('summary');
    const openButton = document.createElement('button');
    openButton.type = 'button';
    openButton.className = 'button button--light';
    openButton.textContent = summary.textContent;
    openButton.setAttribute('aria-haspopup', 'dialog');
    dialog.append(invitation.querySelector('article'));
    invitation.replaceWith(openButton);
    openButton.addEventListener('click', () => dialog.showModal());
    dialog.addEventListener('close', () => openButton.focus({ preventScroll: true }));

    try {
        const key = 'mmig46-meeting-2026-shown';
        if (!sessionStorage.getItem(key)) {
            dialog.showModal();
            sessionStorage.setItem(key, '1');
        }
    } catch {
        // The invitation button also works when browser storage is blocked.
    }
});
