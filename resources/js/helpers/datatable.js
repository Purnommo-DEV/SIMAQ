const defaultLanguage = {
    search: 'Cari:',
    lengthMenu: 'Tampilkan _MENU_ data',
    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
    infoEmpty: 'Tidak ada data',
    infoFiltered: '(difilter dari _MAX_ data)',
    loadingRecords: 'Menyiapkan data...',
    processing: 'Memuat data...',
    zeroRecords: 'Data tidak ditemukan',
    emptyTable: 'Belum ada data',
    paginate: {
        first: 'Awal',
        previous: 'Sebelumnya',
        next: 'Berikutnya',
        last: 'Akhir',
    },
};

function init(selector, options = {}) {
    if (!$.fn.DataTable) {
        return null;
    }

    bindLoadingState(selector);

    const userDrawCallback = options.drawCallback;
    const dataTableOptions = { ...options };
    delete dataTableOptions.drawCallback;

    return $(selector).DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        autoWidth: false,
        searchDelay: 400,
        language: defaultLanguage,
        ...dataTableOptions,
        drawCallback(settings) {
            setTableLoading(selector, false);
            renderMobileCards(selector, this.api());
            userDrawCallback?.call(this, settings);
        },
    });
}

function reload(table) {
    table?.ajax?.reload(null, false);
}

function renderMobileCards(selector, api) {
    const $table = $(selector);
    const tableId = $table.attr('id');

    if (!tableId) {
        return;
    }

    const $wrapper = $(`#${tableId}_wrapper`);

    if (!$wrapper.length) {
        return;
    }

    let $cards = $wrapper.find('[data-simaq-mobile-card-list]');

    if (!$cards.length) {
        $cards = $('<div data-simaq-mobile-card-list class="simaq-mobile-card-list"></div>');

        const $tableLayout = $wrapper.find('.dt-layout-table');
        if ($tableLayout.length) {
            $tableLayout.after($cards);
        } else {
            $table.after($cards);
        }
    }

    const rows = api.rows({ page: 'current' }).data().toArray();

    if (!rows.length) {
        $cards.html(`
            <div class="w-full max-w-full overflow-hidden rounded-3xl border border-dashed border-emerald-200 bg-gradient-to-br from-emerald-50 via-white to-amber-50 p-5 text-center shadow-inner shadow-emerald-900/5">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-white text-emerald-700 shadow-lg shadow-emerald-900/10 ring-1 ring-emerald-100">
                    <i data-lucide="inbox" class="h-7 w-7"></i>
                </div>
                <p class="mt-4 text-sm font-black text-slate-950">Belum ada data</p>
                <p class="mx-auto mt-1 max-w-xs text-xs font-semibold leading-5 text-slate-500">Data akan tampil di sini setelah tersedia atau setelah filter diubah.</p>
            </div>
        `);
        window.refreshSimaqIcons?.();
        return;
    }

    const headers = $table.find('thead th').toArray().map((header) => $(header).text().trim());
    const columns = api.settings()[0].aoColumns || [];

    $cards.html(rows.map((row) => mobileCard(row, columns, headers)).join(''));
    window.refreshSimaqIcons?.();
}

function bindLoadingState(selector) {
    $(selector)
        .off('.simaqDataTableLoading')
        .on('processing.dt.simaqDataTableLoading', (_event, _settings, processing) => {
            setTableLoading(selector, processing);
        })
        .on('preXhr.dt.simaqDataTableLoading', () => {
            setTableLoading(selector, true);
        })
        .on('xhr.dt.simaqDataTableLoading error.dt.simaqDataTableLoading', () => {
            setTableLoading(selector, false);
        });
}

function setTableLoading(selector, loading) {
    const $table = $(selector);
    const tableId = $table.attr('id');

    if (!tableId) {
        return;
    }

    const $wrapper = $(`#${tableId}_wrapper`);

    if (!$wrapper.length) {
        return;
    }

    ensureLoadingSkeleton($wrapper, $table);
    $wrapper.attr('data-simaq-table-loading', loading ? 'true' : 'false');
    $wrapper.find('[data-simaq-mobile-card-list]').toggleClass('hidden', loading);
}

function ensureLoadingSkeleton($wrapper, $table) {
    if ($wrapper.find('[data-simaq-datatable-skeleton]').length) {
        return;
    }

    const columnCount = Math.max($table.find('thead th').length, 4);
    const tableRows = Array.from({ length: 5 }).map(() => `
        <div class="grid gap-3 rounded-3xl border border-slate-200 bg-white p-4 shadow-sm" style="grid-template-columns: repeat(${Math.min(columnCount, 6)}, minmax(0, 1fr));">
            ${Array.from({ length: Math.min(columnCount, 6) }).map(() => '<span class="simaq-skeleton-line h-4"></span>').join('')}
        </div>
    `).join('');
    const mobileCards = Array.from({ length: 3 }).map(() => `
        <article class="simaq-mobile-record-card p-4">
            <div class="flex items-start gap-3">
                <span class="simaq-skeleton-circle h-11 w-11 shrink-0"></span>
                <div class="grid flex-1 gap-2">
                    <span class="simaq-skeleton-line h-4 w-4/5"></span>
                    <span class="simaq-skeleton-line h-3 w-3/5"></span>
                </div>
            </div>
            <div class="mt-4 grid gap-2">
                <span class="simaq-skeleton-line h-10"></span>
                <span class="simaq-skeleton-line h-10"></span>
            </div>
        </article>
    `).join('');
    const $skeleton = $(`
        <div data-simaq-datatable-skeleton class="simaq-datatable-skeleton" aria-hidden="true">
            <div class="hidden gap-2 lg:grid">
                ${tableRows}
            </div>
            <div class="grid gap-3 lg:hidden">
                ${mobileCards}
            </div>
        </div>
    `);
    const $tableLayout = $wrapper.find('.dt-layout-table');

    if ($tableLayout.length) {
        $tableLayout.after($skeleton);
        return;
    }

    $table.after($skeleton);
}

function mobileCard(row, columns, headers) {
    const fields = columns
        .map((column, index) => ({
            key: column.data,
            label: headers[index] || column.name || `Kolom ${index + 1}`,
            value: valueForColumn(row, column.data),
        }))
        .filter((field) => field.key !== 'row_number' && field.key !== 'actions' && hasValue(field.value));

    const titleField = pickField(fields, ['name', 'full_name', 'participant', 'group', 'meeting_date', 'journal_date', 'schedule_date', 'title', 'topic', 'email']) || fields[0];
    const subtitleField = pickField(fields, ['teacher', 'role', 'email', 'phone', 'topic', 'group', 'group_label', 'participant'], titleField?.key);
    const badgeField = pickField(fields, ['status', 'role', 'day', 'gender'], titleField?.key);
    const actions = valueForColumn(row, 'actions');
    const detailFields = fields
        .filter((field) => field.key !== titleField?.key && field.key !== subtitleField?.key && field.key !== badgeField?.key)
        .slice(0, 5);
    return `
        <article class="simaq-mobile-record-card p-3.5 sm:p-4">
            <div class="min-w-0">
                <div class="flex min-w-0 items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <h3 class="min-w-0 break-words text-sm font-black leading-5 text-slate-950">${titleField?.value || '-'}</h3>
                        ${subtitleField ? `<p class="mt-1 min-w-0 break-words text-xs font-medium leading-5 text-slate-500">${subtitleField.value}</p>` : ''}
                    </div>
                    ${badgeField ? `<div class="min-w-0 max-w-[46%] shrink-0 overflow-hidden text-right">${badgeField.value}</div>` : ''}
                </div>

                ${detailFields.length ? `
                    <dl class="mt-3 grid gap-2">
                        ${detailFields.map((field) => `
                            <div class="grid min-w-0 gap-1 rounded-2xl bg-slate-50 px-3 py-2 sm:grid-cols-[auto_minmax(0,1fr)] sm:items-start sm:gap-3">
                                <dt class="min-w-0 break-words text-xs font-bold text-slate-500">${escapeHtml(field.label)}</dt>
                                <dd class="min-w-0 break-words text-xs font-semibold leading-5 text-slate-800 sm:text-right">${field.value}</dd>
                            </div>
                        `).join('')}
                    </dl>
                ` : ''}

                ${actions ? `<div class="simaq-mobile-card-actions mt-3 flex min-w-0 flex-wrap justify-start gap-2 sm:justify-end">${actions}</div>` : ''}
            </div>
        </article>
    `;
}

function pickField(fields, priorities, ignoredKey = null) {
    return priorities
        .map((priority) => fields.find((field) => field.key === priority && field.key !== ignoredKey && hasValue(field.value)))
        .find(Boolean);
}

function valueForColumn(row, key) {
    if (typeof key === 'function') {
        return key(row);
    }

    if (Array.isArray(row)) {
        return row[key] ?? '';
    }

    if (!key || typeof key !== 'string') {
        return '';
    }

    return key.split('.').reduce((value, segment) => value?.[segment], row) ?? '';
}

function hasValue(value) {
    return stripHtml(value).trim() !== '';
}

function stripHtml(value) {
    return $('<div>').html(String(value ?? '')).text();
}

function escapeHtml(value) {
    return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

export const SimaqDataTable = {
    init,
    reload,
};
