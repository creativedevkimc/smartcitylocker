<?php
/**
 * File:        footer.php
 * Description: Shared page footer — closing main tag, copyright footer,
 *              Bootstrap JS, filter-form auto-submit, searchable-select
 *              autocomplete, and delete-confirmation modal.
 * Author:      Group 13 — IS226 Web Information Systems
 * Project:     Smart City Transit Locker Network
 */
?>
    </main>
    <footer class="text-center" role="contentinfo">
        <small>&copy; <?= date('Y') ?> Smart City Transit Locker Network. Group 13. IS226 Web Information Systems.</small>
    </footer>
    <script src="<?= BASE_URL ?>/js/bootstrap.bundle.min.js"></script>
    <script>
    /* ---- helper: wrap an input with a clear (X) button ---- */
    function slWrapClear(input, onClear) {
        var wrap = document.createElement('div');
        wrap.className = 'sl-filter-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'sl-filter-clear';
        btn.innerHTML = '&#10005;';
        btn.setAttribute('aria-label', 'Clear');
        btn.tabIndex = -1;
        wrap.appendChild(btn);

        function toggle() {
            var hasVal = input.value && input.value.length > 0;
            btn.classList.toggle('sl-visible', hasVal);
        }
        toggle();
        input.addEventListener('input', toggle);
        // Also check after a short delay (for browser autofill / pre-populated values)
        setTimeout(toggle, 100);
        btn.addEventListener('click', function() {
            input.value = '';
            toggle();
            if (onClear) onClear();
            input.focus();
        });
        return { wrap: wrap, btn: btn, toggle: toggle };
    }

    /* ---- Filter-form: convert selects to autocomplete, add X to text inputs ---- */
    (function() {
        document.querySelectorAll('.filter-form form').forEach(function(frm) {

            // --- Text inputs: add X icon, auto-submit while typing (debounced) ---
            var textTimer = null;
            frm.querySelectorAll('input[type="text"]').forEach(function(inp) {
                var helper = slWrapClear(inp, function() {
                    clearTimeout(textTimer);
                    frm.submit();
                });
                inp.addEventListener('input', function() {
                    clearTimeout(textTimer);
                    textTimer = setTimeout(function() { frm.submit(); }, 600);
                });
                inp.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') { e.preventDefault(); clearTimeout(textTimer); frm.submit(); }
                });
            });

            // --- Selects: keep as native dropdowns with auto-submit on change ---
            frm.querySelectorAll('select').forEach(function(sel) {
                sel.addEventListener('change', function() { frm.submit(); });
            });
        });
    })();

    /* ---------- Searchable Select (non-filter forms, 5+ options) ---------- */
    (function() {
        // Fixed-choice selects that should never become searchable text inputs
        var fixedFields = ['status', 'shift_schedule', 'rental_type', 'new_status', 'issue_type', 'priority', 'end_datetime'];
        document.querySelectorAll('select.form-select').forEach(function(sel) {
            if (sel.options.length < 5) return;
            if (sel.closest('.filter-form')) return;
            if (sel.classList.contains('d-none-initial')) return;
            if (fixedFields.indexOf(sel.name) !== -1) return;

            var wrap = document.createElement('div');
            wrap.className = 'sl-autocomplete';
            /* position:relative already set via .sl-autocomplete class */
            sel.parentNode.insertBefore(wrap, sel);

            var input = document.createElement('input');
            input.type = 'text';
            input.className = sel.className.replace('form-select', 'form-control') + ' sl-ac-input';
            input.placeholder = '\u2014 Type to search \u2014';
            input.setAttribute('autocomplete', 'off');
            if (sel.required) input.required = true;

            var list = document.createElement('div');
            list.className = 'sl-ac-list';

            var items = [];
            for (var i = 0; i < sel.options.length; i++) {
                var o = sel.options[i];
                items.push({ value: o.value, text: o.textContent.trim(), selected: o.selected });
                if (o.selected && o.value) input.value = o.textContent.trim();
            }

            sel.classList.add('d-none-initial');
            wrap.appendChild(input);
            wrap.appendChild(list);
            wrap.appendChild(sel);

            // Add X clear button
            var clearHelper = slWrapClear(input, function() {
                sel.value = '';
                sel.dispatchEvent(new Event('change', { bubbles: true }));
            });

            function render(filter) {
                list.innerHTML = '';
                var count = 0;
                items.forEach(function(it) {
                    if (!it.value) return;
                    if (filter && it.text.toLowerCase().indexOf(filter.toLowerCase()) === -1) return;
                    var div = document.createElement('div');
                    div.className = 'sl-ac-item';
                    div.textContent = it.text;
                    div.setAttribute('data-val', it.value);
                    div.addEventListener('mousedown', function(e) {
                        e.preventDefault();
                        input.value = it.text;
                        sel.value = it.value;
                        list.classList.remove('sl-ac-open');
                        clearHelper.toggle();
                        sel.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                    list.appendChild(div);
                    count++;
                });
                list.classList.toggle('sl-ac-open', count > 0);
            }

            var blurTimer = null;
            input.addEventListener('focus', function() {
                if (blurTimer) { clearTimeout(blurTimer); blurTimer = null; }
                render(input.value);
            });
            input.addEventListener('input', function() { render(input.value); });
            input.addEventListener('blur', function() {
                blurTimer = setTimeout(function() { list.classList.remove('sl-ac-open'); blurTimer = null; }, 200);
            });
        });
    })();

    /* ---------- Delete confirmation modal ---------- */
    (function() {
        var deleteUrl = '';
        document.addEventListener('DOMContentLoaded', function() {
            var modalEl = document.getElementById('deleteConfirmModal');
            if (!modalEl) return;
            var modal = new bootstrap.Modal(modalEl);
            var msgEl = modalEl.querySelector('.sl-delete-msg');
            var confirmBtn = modalEl.querySelector('.sl-delete-confirm');

            document.addEventListener('click', function(e) {
                var link = e.target.closest('.btn-delete');
                if (!link) return;
                e.preventDefault();
                deleteUrl = link.getAttribute('href');
                var name = link.getAttribute('data-name') || 'this record';
                msgEl.textContent = 'Are you sure you want to delete ' + name + '?';
                modal.show();
            });

            confirmBtn.addEventListener('click', function() {
                if (deleteUrl) window.location.href = deleteUrl;
            });
        });
    })();
    </script>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteConfirmLabel"><i class="bi bi-exclamation-triangle"></i> Confirm Delete</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="sl-delete-msg mb-0">Are you sure you want to delete this record?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger sl-delete-confirm"><i class="bi bi-trash"></i> Yes, Delete</button>
                </div>
            </div>
        </div>
    </div>

    </body>
</html>
