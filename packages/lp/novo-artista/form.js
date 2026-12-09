/**
 * Artist intake / edit form behavior.
 *
 * - Adds/removes repeatable rows (portfolio, cover-ups, stats, testimonials, FAQ).
 * - Toggles the cover-up block on/off with the "has_coberturas" checkbox.
 * - Shows the chosen filenames next to each file input, with a Remover control.
 * - Rejects photos above 15 MB (per file) or 60 MB (total) before submitting.
 * - Submits multipart data to /api/artists/intake.php via fetch and renders the
 *   inline result (confirmation on create, success banner on edit).
 */
(function () {
    'use strict';

    // Mirrors ARTIST_MAX_UPLOAD_BYTES in lib/artists/store.php and the copy in
    // the form. Checking here keeps oversized photos from ever reaching the
    // server (where the request would fail opaquely with an empty POST).
    var MAX_FILE_BYTES = 15 * 1024 * 1024;
    var MAX_TOTAL_BYTES = 60 * 1024 * 1024;

    function formatMb(bytes) {
        return (bytes / (1024 * 1024)).toFixed(1).replace('.', ',');
    }

    var form = document.getElementById('intake-form');
    if (!form) {
        return;
    }

    var statusEl = document.getElementById('form-status');
    var submitBtn = document.getElementById('intake-submit');
    var submitLabel = submitBtn ? submitBtn.textContent : 'Enviar';

    // ---- Repeatable rows ------------------------------------------------

    function clearRow(row) {
        row.querySelectorAll('input[type=text], input[type=time]').forEach(function (el) {
            el.value = '';
        });
        row.querySelectorAll('textarea').forEach(function (el) {
            el.value = '';
        });
        row.querySelectorAll('select').forEach(function (el) {
            el.selectedIndex = 0;
        });
        row.querySelectorAll('input[type=file]').forEach(function (el) {
            el.value = '';
        });
        row.querySelectorAll('input[type=hidden]').forEach(function (el) {
            // Clear *_current[] hidden inputs so a new row starts fresh.
            if (el.name && el.name.indexOf('_current') !== -1) {
                el.value = '';
            }
        });
        row.querySelectorAll('.current-file').forEach(function (el) {
            el.remove();
        });
        row.querySelectorAll('.file-picked').forEach(function (el) {
            el.hidden = true;
            var nameEl = el.querySelector('.file-name');
            if (nameEl) {
                nameEl.textContent = '';
            }
        });
    }

    // Portfolio rows use indexed field names so several photos in one row stay
    // tied to that row's caption/current file. Renumber after any add/remove.
    function reindexPortfolio() {
        var container = form.querySelector('.repeat[data-repeat="portfolio"]');
        if (!container) {
            return;
        }
        var rowEls = container.querySelectorAll('.repeat-row');
        for (var i = 0; i < rowEls.length; i++) {
            var fields = rowEls[i].querySelectorAll('input[name], textarea[name], select[name]');
            for (var j = 0; j < fields.length; j++) {
                var el = fields[j];
                if (el.name.indexOf('portfolio_file[') === 0) {
                    el.name = 'portfolio_file[' + i + '][]';
                } else if (el.name.indexOf('portfolio_current[') === 0) {
                    el.name = 'portfolio_current[' + i + ']';
                } else if (el.name.indexOf('portfolio_alt[') === 0) {
                    el.name = 'portfolio_alt[' + i + ']';
                }
            }
        }
    }

    document.querySelectorAll('.repeat').forEach(function (container) {
        var rows = container.querySelector('.repeat-rows');
        var addBtn = container.querySelector('.add-row');
        if (addBtn && rows) {
            addBtn.addEventListener('click', function () {
                var source = rows.querySelector('.repeat-row');
                if (!source) {
                    return;
                }
                var clone = source.cloneNode(true);
                clearRow(clone);
                rows.appendChild(clone);
                reindexPortfolio();
            });
        }
    });
    reindexPortfolio();

    // Delegated removal (works for rows added dynamically too).
    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('.row-remove') : null;
        if (!btn) {
            return;
        }
        var container = btn.closest('.repeat');
        var rows = container ? container.querySelector('.repeat-rows') : null;
        var row = btn.closest('.repeat-row');
        if (rows && row) {
            var all = rows.querySelectorAll('.repeat-row');
            if (all.length > 1) {
                row.remove();
            } else {
                clearRow(row);
            }
            reindexPortfolio();
        }
    });

    // ---- Cover-up block toggle ------------------------------------------

    var coverCheck = form.querySelector('input[name="has_coberturas"]');
    var baContainer = form.querySelector('.repeat[data-repeat="ba"]');

    function syncCoverToggle() {
        if (!coverCheck || !baContainer) {
            return;
        }
        var on = coverCheck.checked;
        baContainer.classList.toggle('is-disabled', !on);
        baContainer.querySelectorAll('input, textarea, select').forEach(function (el) {
            if (el === coverCheck) {
                return;
            }
            el.disabled = !on;
        });
    }

    if (coverCheck) {
        coverCheck.addEventListener('change', syncCoverToggle);
    }
    syncCoverToggle();

    // ---- File selection: size checks + a way to clear any input ----------

    function bindFileClear(clear, input) {
        // Assigning onclick (rather than addEventListener) also covers cloned
        // rows: cloneNode copies attributes but not JS event handlers.
        clear.onclick = function (e) {
            e.preventDefault();
            e.stopPropagation();
            clearFileInput(input);
        };
    }

    // The picked-file row sits immediately after its input. Single uploads ship
    // it in the markup (hidden); repeatable rows get it created on demand.
    function pickedBoxFor(input) {
        var next = input.nextElementSibling;
        if (next && next.classList.contains('file-picked')) {
            var existingClear = next.querySelector('.file-clear');
            if (existingClear) {
                bindFileClear(existingClear, input);
            }
            return next;
        }

        var box = document.createElement('div');
        box.className = 'file-picked';
        box.hidden = true;

        var name = document.createElement('span');
        name.className = 'file-name';

        var clear = document.createElement('button');
        clear.type = 'button';
        clear.className = 'file-clear';
        clear.textContent = 'Remover';
        bindFileClear(clear, input);

        box.appendChild(name);
        box.appendChild(clear);
        input.after(box);
        return box;
    }

    function clearFileInput(input) {
        input.value = '';
        var box = input.nextElementSibling;
        if (!box || !box.classList.contains('file-picked')) {
            return;
        }
        box.hidden = true;
        var name = box.querySelector('.file-name');
        if (name) {
            name.textContent = '';
        }
    }

    function renderPickedFiles(input) {
        var box = pickedBoxFor(input);
        var name = box.querySelector('.file-name');
        var files = input.files;
        if (!files || files.length === 0) {
            box.hidden = true;
            if (name) {
                name.textContent = '';
            }
            return;
        }
        var names = [];
        for (var i = 0; i < files.length; i++) {
            names.push(files[i].name);
        }
        if (name) {
            name.textContent = names.join(' · ');
        }
        box.hidden = false;
    }

    // Wire the Remover buttons that ship in the server-rendered markup.
    form.querySelectorAll('.file-picked').forEach(function (box) {
        var input = box.previousElementSibling;
        if (!input || !input.matches || !input.matches('input[type=file]')) {
            return;
        }
        var clear = box.querySelector('.file-clear');
        if (clear) {
            bindFileClear(clear, input);
        }
    });

    form.addEventListener('change', function (e) {
        var input = e.target;
        if (!input || !input.matches || !input.matches('input[type=file]')) {
            return;
        }
        var files = input.files || [];
        for (var i = 0; i < files.length; i++) {
            if (files[i].size > MAX_FILE_BYTES) {
                showError('A imagem "' + files[i].name + '" tem ' + formatMb(files[i].size) +
                    ' MB e passa do limite de 15 MB. Escolha uma imagem menor.');
                clearFileInput(input);
                return;
            }
        }
        renderPickedFiles(input);
    });

    // Any selected file over the per-file or total ceiling blocks submission.
    function findOversizedSelection() {
        var inputs = form.querySelectorAll('input[type=file]');
        var total = 0;
        for (var i = 0; i < inputs.length; i++) {
            var files = inputs[i].files || [];
            for (var j = 0; j < files.length; j++) {
                if (files[j].size > MAX_FILE_BYTES) {
                    return { kind: 'file', name: files[j].name, size: files[j].size };
                }
                total += files[j].size;
            }
        }
        if (total > MAX_TOTAL_BYTES) {
            return { kind: 'total', size: total };
        }
        return null;
    }

    // ---- Status helpers --------------------------------------------------

    function showStatus(type, html) {
        statusEl.hidden = false;
        statusEl.className = 'form-status form-status--' + type;
        statusEl.innerHTML = html;
        statusEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function showError(msg) {
        var div = document.createElement('div');
        div.textContent = msg;
        showStatus('error', '');
        statusEl.appendChild(div);
        statusEl.hidden = false;
    }

    function showSuccess(data) {
        var preview = data.preview_url || '';
        var html = '<strong>Alterações salvas.</strong>';
        if (preview) {
            html += ' <a href="' + preview + '" target="_blank" rel="noopener">Ver prévia</a>';
        }
        showStatus('success', html);
    }

    function showCreateSuccess() {
        var wrap = document.createElement('div');
        wrap.className = 'intake-confirmation';
        wrap.innerHTML =
            '<div class="confirm-icon">&#10003;</div>' +
            '<h2>Recebemos suas informações!</h2>' +
            '<p>Nossa equipe vai montar sua página, revisar o conteúdo e publicar. ' +
            'Se precisarmos de algo, entraremos em contato.</p>' +
            '<a href="/" class="btn-submit">Voltar ao site</a>';
        form.replaceWith(wrap);
    }

    // ---- Submit ----------------------------------------------------------

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        // Required-field validation (all of them, not just the first).
        var required = form.querySelectorAll('[required]');
        for (var r = 0; r < required.length; r++) {
            var field = required[r];
            if (field.disabled) {
                continue;
            }
            if (!field.value || !field.value.trim()) {
                showError('Preencha os campos obrigatórios marcados com * antes de enviar.');
                field.focus();
                return;
            }
        }

        var oversized = findOversizedSelection();
        if (oversized) {
            if (oversized.kind === 'file') {
                showError('A imagem "' + oversized.name + '" tem ' + formatMb(oversized.size) +
                    ' MB e passa do limite de 15 MB. Escolha uma imagem menor.');
            } else {
                showError('O total de fotos (' + formatMb(oversized.size) +
                    ' MB) é grande demais para enviar de uma vez. Envie menos fotos.');
            }
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Enviando...';
        }

        var fd = new FormData(form);

        fetch(form.dataset.action, {
            method: 'POST',
            body: fd
        })
            .then(function (res) {
                if (res.status === 413) {
                    return {
                        success: false,
                        error: 'O envio é grande demais. Reduza o tamanho ou a quantidade de fotos e tente novamente.'
                    };
                }
                return res.json().catch(function () {
                    return { success: false, error: 'Resposta inválida do servidor.' };
                });
            })
            .then(function (data) {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = submitLabel;
                }
                if (data && data.success) {
                    if (form.dataset.mode === 'create') {
                        showCreateSuccess();
                    } else {
                        showSuccess(data);
                    }
                } else {
                    showError((data && data.error) || 'Erro ao enviar. Tente novamente.');
                }
            })
            .catch(function () {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = submitLabel;
                }
                showError('Falha de conexão. Verifique sua internet e tente novamente.');
            });
    });
})();
