/*
 * Homework 15 — jQuery + AJAX for the product list (Dang Minh Tam, 24070614).
 * Progressive enhancement: without JavaScript the PHP pages still work (filter form, create page, delete page).
 * With it: the list loads from the JSON API, live search (300 ms debounce) + category filter, add product in a
 * modal (FormData upload), delete with fade-out, a spinner during every request and friendly error messages.
 */
$(function () {
    'use strict';

    const $table = $('#product-table');
    if (!$table.length) {
        return;   // only the product list page is enhanced
    }
    const $tbody = $table.find('tbody');
    const GENERIC_ERROR = 'Something went wrong. Please try again.';
    const api = (route) => 'index.php?route=' + encodeURIComponent(route);

    // Every AJAX request: CSRF token header (checked by the PHP Router on POST/DELETE) + X-Requested-With.
    $.ajaxSetup({
        headers: { 'X-CSRF-Token': $('meta[name="csrf-token"]').attr('content'), 'X-Requested-With': 'XMLHttpRequest' },
        dataType: 'json',
        timeout: 15000
    });

    // Loading spinner: shown while any request runs, hidden when all are complete (success AND error).
    $(document).on('ajaxStart', () => $('#spinner').stop(true, true).fadeIn(150))
               .on('ajaxStop', () => $('#spinner').stop(true, true).fadeOut(150));

    // ---- notifications ----
    function notify(type, message, retry) {
        const $note = $('<div>', { class: 'notification notification-' + type, role: type === 'error' ? 'alert' : 'status' })
            .append($('<span>', { text: message }));
        const dismiss = () => $note.fadeOut(300, () => $note.remove());
        if (retry) {
            $('#notifications .notification-retry').remove();   // one "Retry" box at a time, not one per failed search
            $note.addClass('notification-retry');
            $note.append($('<button>', { type: 'button', class: 'btn btn-small', text: 'Retry' })
                .on('click', () => { dismiss(); retry(); }));
        }
        $note.append($('<button>', { type: 'button', class: 'notification-close', 'aria-label': 'Dismiss', text: '×' }).on('click', dismiss));
        $('#notifications').append($note.hide().fadeIn(200));
        if (!retry) {
            setTimeout(dismiss, type === 'error' ? 6000 : 3000);   // auto-dismiss
        }
    }

    /** User-friendly text for a failed request (network down, timeout, 401/403/404/500, invalid JSON). */
    function errorMessage(xhr, textStatus) {
        if (textStatus === 'timeout') {
            return 'The server took too long to answer. Please try again.';
        }
        if (xhr.status === 0) {
            return 'Network error — check your connection and try again.';
        }
        if (xhr.status === 401) {
            setTimeout(() => window.location.assign('index.php?route=%2Flogin'), 1500);
            return 'Your session has expired. Taking you to the login page…';
        }
        if (xhr.status === 403) {
            return 'Your security token has expired. Please reload the page and try again.';
        }
        const json = xhr.responseJSON;
        return json && typeof json.message === 'string' && xhr.status < 500 ? json.message : GENERIC_ERROR;
    }

    const isOk = (res) => res !== null && typeof res === 'object' && res.success === true;

    // ---- list state: search + category + page (start from what the PHP page rendered) ----
    const state = {
        search: $.trim($('#search-input').val() || ''),
        category: $('#category-filter').val() || '',
        page: Number(new URLSearchParams(window.location.search).get('page')) || 1
    };
    let meta = { total: 0, page: 1, pages: 1, per_page: 10 };
    let pending = null;

    /** Same URL the PHP page uses for this state (pagination links, address bar, works without JS too). */
    function listUrl(page) {
        const params = { route: '/products', q: state.search, category_id: state.category, page: page };
        $.each(params, (key, value) => { if (value === '' || value === 1 && key === 'page') { delete params[key]; } });
        return 'index.php?' + $.param(params);
    }

    /** GET /api/products with the current search/filter/page, then render the JSON into the table. */
    function loadProducts() {
        if (pending) {
            pending.abort();   // only the latest search result may be shown
        }
        pending = $.get(api('/api/products'), { search: state.search, category_id: state.category, page: state.page })
            .done((res) => {
                if (!isOk(res)) {
                    notify('error', GENERIC_ERROR, loadProducts);
                    return;
                }
                meta = res.meta;
                state.page = meta.page;
                renderProducts(res.data);
                renderMeta();
                window.history.replaceState(null, '', listUrl(state.page));
            })
            .fail((xhr, textStatus) => {
                if (textStatus !== 'abort') {
                    notify('error', errorMessage(xhr, textStatus), loadProducts);
                }
            })
            .always(() => { pending = null; });
    }

    /** One <tr> built from a product's JSON — same markup as app/views/products/_product_row.php. */
    function renderRow(p) {
        const $thumb = p.image_url
            ? $('<img>', { src: p.image_url, alt: p.name, loading: 'lazy' })
            : $('<span>', { class: 'no-image', text: 'No image' });
        return $('<tr>', { 'data-id': p.id }).append(
            $('<td>', { class: 'thumb-cell' }).append($thumb),
            $('<td>', { class: 'product-name' }).append($('<a>', { href: p.urls.show, text: p.name })),   // text => escaped
            $('<td>').append($('<span>', { class: 'tag', text: p.category_name || 'Uncategorized' })),
            $('<td>', { class: 'price', text: p.price_formatted }),
            $('<td>', { class: 'row-actions' }).append(
                $('<a>', { href: p.urls.edit, text: 'Edit' }), ' ',
                $('<a>', { href: p.urls.delete, class: 'danger js-delete', 'data-id': p.id, 'data-name': p.name, text: 'Delete' })
            )
        );
    }

    function renderProducts(products) {
        $tbody.empty();
        if (!products.length) {
            $tbody.append($('<tr>', { class: 'empty-row' }).append($('<td>', { colspan: 5, text: 'No products found.' })));
            return;
        }
        $.each(products, (_, p) => renderRow(p).hide().appendTo($tbody).fadeIn(200));
    }

    /** "N product(s) · page X of Y", the pagination links and the Reset button. */
    function renderMeta() {
        $('#product-count').empty().append($('<strong>', { text: meta.total }), ' product(s) · page ' + meta.page + ' of ' + meta.pages);
        const $nav = $('#pagination').empty();
        const link = (page, label) => $('<a>', { href: listUrl(page), text: label });
        if (meta.pages > 1) {
            if (meta.page > 1) { $nav.append(link(meta.page - 1, '« Previous')); }
            for (let i = 1; i <= meta.pages; i++) {
                $nav.append(i === meta.page ? $('<span>', { class: 'current', 'aria-current': 'page', text: i }) : link(i, String(i)));
            }
            if (meta.page < meta.pages) { $nav.append(link(meta.page + 1, 'Next »')); }
        }
        $('#reset-filters').prop('hidden', state.search === '' && state.category === '');
    }

    // ---- live search (debounced), category filter, reset, pagination ----
    let searchTimer;
    $('#search-input').on('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {   // only 300 ms after the user stops typing
            state.search = $.trim(this.value);
            state.page = 1;
            loadProducts();
        }, 300);
    });
    $('#category-filter').on('change', function () {
        state.category = this.value;
        state.page = 1;
        loadProducts();
    });
    $('#filter-form').on('submit', function (e) {   // Enter / "Filter" button: search right away
        e.preventDefault();
        clearTimeout(searchTimer);
        state.search = $.trim($('#search-input').val());
        state.page = 1;
        loadProducts();
    });
    $('#reset-filters').on('click', function (e) {
        e.preventDefault();
        $('#search-input').val('');
        $('#category-filter').val('');
        $.extend(state, { search: '', category: '', page: 1 });
        loadProducts();
    });
    $('#pagination').on('click', 'a', function (e) {
        e.preventDefault();
        state.page = Number(new URL(this.href).searchParams.get('page')) || 1;
        loadProducts();
    });

    // ---- delete: confirm, DELETE /api/products/{id}, fade the row out ----
    $tbody.on('click', '.js-delete', function (e) {
        e.preventDefault();
        const $row = $(this).closest('tr');
        if (!window.confirm('Delete "' + $(this).attr('data-name') + '"? This cannot be undone.')) {
            return;
        }
        $.ajax({ url: api('/api/products/' + $(this).attr('data-id')), method: 'DELETE' })
            .done((res) => {
                notify('success', isOk(res) ? res.message : 'Product deleted.');
                $row.fadeOut(400, () => { $row.remove(); loadProducts(); });   // reload refills the page + counts
            })
            .fail((xhr, textStatus) => notify('error', errorMessage(xhr, textStatus)));
    });

    // ---- add product in a modal: POST /api/products with FormData (includes the image file) ----
    const $modal = $('#product-modal');
    const $form = $modal.find('form');

    function clearErrors() {
        $form.find('.field-error, .form-errors').remove();
        $form.find('.invalid').removeClass('invalid');
    }

    function showErrors(errors) {
        $form.prepend($('<div>', { class: 'flash flash-error form-errors', text: 'Please fix the highlighted fields below.' }));
        $.each(errors, (field, message) => {
            const $field = $form.find('[name]').filter((_, el) => el.name === field);
            $field.addClass('invalid').after($('<p>', { class: 'field-error', text: message }));
        });
        $form.find('.invalid').first().trigger('focus');
    }

    function addRow(product) {
        if (state.search !== '' || state.category !== '' || state.page > 1) {
            loadProducts();   // filtered list or a later page: ask the API where (and whether) the new product shows up
            return;
        }
        $tbody.find('.empty-row').remove();
        renderRow(product).addClass('row-new').hide().prependTo($tbody).fadeIn(400);
        $tbody.children('tr').slice(meta.per_page).remove();   // keep one page of rows
        meta.total += 1;
        meta.pages = Math.max(1, Math.ceil(meta.total / meta.per_page));
        renderMeta();
    }

    // An open <dialog> sits on the browser's top layer, above everything else: move the spinner and the
    // notifications into it while it is open so they stay visible (and clickable), back to <body> on close.
    $modal.on('close', () => $('body').append($('#spinner'), $('#notifications')));
    $modal.on('cancel', (e) => { if ($form.data('busy')) { e.preventDefault(); } });   // no Esc while saving

    $('#add-product-btn').on('click', function (e) {
        if (!$modal.length || typeof $modal[0].showModal !== 'function') {
            return;   // very old browser: follow the link to the normal create page
        }
        e.preventDefault();
        $form[0].reset();
        clearErrors();
        $modal.append($('#spinner'), $('#notifications'));
        $modal[0].showModal();
    });
    $modal.on('click', '.modal-close, .btn-secondary', function (e) {
        e.preventDefault();
        if (!$form.data('busy')) {
            $modal[0].close();
        }
    });
    $form.on('submit', function (e) {
        e.preventDefault();
        clearErrors();
        const $submit = $form.find('[type="submit"]').prop('disabled', true);
        $form.data('busy', true);
        // timeout 0: never give up on an upload the server may still be saving (avoids double submits)
        $.ajax({ url: api('/api/products'), method: 'POST', data: new FormData(this), processData: false, contentType: false, timeout: 0 })
            .done((res) => {
                if (!isOk(res)) {
                    notify('error', GENERIC_ERROR);
                    return;
                }
                $modal[0].close();
                notify('success', res.message);
                addRow(res.data);
            })
            .fail((xhr, textStatus) => {
                let errors = xhr.status === 400 && xhr.responseJSON ? xhr.responseJSON.errors : null;
                if (xhr.status === 413) {
                    errors = { image: 'The file is too large (images may be at most 2 MB).' };
                }
                if (errors) {
                    showErrors(errors);   // validation errors stay inside the form, no reload
                } else {
                    notify('error', errorMessage(xhr, textStatus));
                }
            })
            .always(() => {
                $form.data('busy', false);
                $submit.prop('disabled', false);
            });
    });

    loadProducts();   // first load of the list through the API
});
