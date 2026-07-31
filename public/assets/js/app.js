document.documentElement.classList.add('js');

const revealItems = document.querySelectorAll('[data-reveal]');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

if (reducedMotion || !('IntersectionObserver' in window)) {
    revealItems.forEach((item) => item.classList.add('is-visible'));
} else {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;

            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.12 });

    revealItems.forEach((item) => observer.observe(item));
}

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        const message = form.dataset.confirm;

        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });
});

document.querySelectorAll('.resume-file-picker input[type="file"]').forEach((input) => {
    input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        const picker = input.closest('.resume-file-picker');
        const title = picker?.querySelector('.resume-file-copy strong');
        const detail = picker?.querySelector('.resume-file-copy small');

        if (!file || !title || !detail) return;

        title.textContent = file.name;
        detail.textContent = `${(file.size / 1024 / 1024).toFixed(1).replace('.', ',')} MB · PDF seçildi`;
        picker.classList.add('has-file');
    });
});

document.querySelectorAll('[data-requirement-builder]').forEach((builder) => {
    const list = builder.querySelector('[data-requirement-list]');
    const template = builder.querySelector('[data-requirement-template]');
    const addButton = builder.querySelector('[data-add-requirement]');
    const count = builder.querySelector('[data-requirement-count]');
    const maxItems = Number(builder.dataset.maxItems || 12);

    if (!list || !template || !addButton) return;

    const updateRows = () => {
        const rows = [...list.querySelectorAll('[data-requirement-row]')];

        rows.forEach((row, index) => {
            const position = index + 1;
            const number = row.querySelector('[data-requirement-number]');
            const input = row.querySelector('input[name="requirement_text[]"]');
            const select = row.querySelector('select[name="requirement_status[]"]');
            const remove = row.querySelector('[data-remove-requirement]');

            if (number) number.textContent = String(position).padStart(2, '0');
            if (input) input.setAttribute('aria-label', `${position}. uyum maddesi`);
            if (select) select.setAttribute('aria-label', `${position}. uyum maddesinin durumu`);
            if (remove) remove.setAttribute('aria-label', `${position}. uyum maddesini kaldır`);
        });

        if (count) count.textContent = String(rows.length);
        addButton.disabled = rows.length >= maxItems;
    };

    addButton.addEventListener('click', () => {
        if (list.querySelectorAll('[data-requirement-row]').length >= maxItems) return;

        const fragment = template.content.cloneNode(true);
        const newRow = fragment.querySelector('[data-requirement-row]');
        list.appendChild(fragment);
        updateRows();
        newRow?.querySelector('input')?.focus();
    });

    list.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-requirement]');

        if (!removeButton) return;

        const rows = list.querySelectorAll('[data-requirement-row]');
        const row = removeButton.closest('[data-requirement-row]');

        if (rows.length === 1) {
            const input = row?.querySelector('input[name="requirement_text[]"]');
            const select = row?.querySelector('select[name="requirement_status[]"]');
            if (input) input.value = '';
            if (select) select.value = 'prepare';
        } else {
            row?.remove();
        }

        updateRows();
    });

    updateRows();
});

document.querySelectorAll('[data-kanban-card]').forEach((card) => {
    card.addEventListener('keydown', (event) => {
        if (!event.altKey || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;

        const interactiveElement = event.target.closest('a, button, input, select, textarea');

        if (interactiveElement) return;

        const direction = event.key === 'ArrowLeft' ? 'previous' : 'next';
        const form = card.querySelector(`[data-kanban-move="${direction}"]`);

        if (!form) return;

        event.preventDefault();
        const company = card.querySelector('.kanban-company')?.textContent?.trim() || 'Başvuru';
        const announcer = document.querySelector('[data-kanban-announcer]');

        if (announcer) {
            announcer.textContent = `${company} ${direction === 'previous' ? 'önceki' : 'sonraki'} aşamaya taşınıyor.`;
        }

        form.requestSubmit();
    });
});

const interviewPrintButton = document.querySelector('[data-print-interview]');

if (interviewPrintButton) {
    const interviewTextareas = [...document.querySelectorAll('.interview-form textarea')];

    interviewPrintButton.addEventListener('click', () => {
        interviewTextareas.forEach((textarea) => {
            textarea.dataset.previousHeight = textarea.style.height;
            textarea.style.height = `${textarea.scrollHeight}px`;
        });

        window.print();
    });

    window.addEventListener('afterprint', () => {
        interviewTextareas.forEach((textarea) => {
            textarea.style.height = textarea.dataset.previousHeight || '';
            delete textarea.dataset.previousHeight;
        });
    });
}
