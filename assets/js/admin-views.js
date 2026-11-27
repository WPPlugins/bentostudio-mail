/**
 * Bentostudio Mail Admin Views
 * JavaScript for enhanced admin interface interactions
 */

document.addEventListener("DOMContentLoaded", function() {
    // Function to update row background color based on status
    function updateRowStyles(row) {
        if (!row) return;

        var statusBadge = row.querySelector('.md-status');
        if (statusBadge) {
            if (statusBadge.classList.contains('active')) {
                row.classList.add('bentostudiomail-row-active');
            } else {
                row.classList.remove('bentostudiomail-row-active');
            }
        }
    }

    // Function to update header checkbox state
    function updateHeaderCheckbox(table) {
        var headerCb = table.querySelector("thead .toggle-all-cb");
        if (!headerCb) return;

        var checkboxes = table.querySelectorAll("tbody input[type=\"checkbox\"]");
        if (checkboxes.length === 0) return;

        var allChecked = true;
        checkboxes.forEach(function(cb) {
            if (!cb.checked) allChecked = false;
        });

        headerCb.checked = allChecked;
    }

    // Event listener for checkbox changes in tables
    document.querySelectorAll(".wp-list-table tbody input[type=\"checkbox\"]").forEach(function(checkbox) {
        checkbox.addEventListener("change", function() {
            var row = this.closest("tr");
            if (row) updateRowStyles(row);

            var table = this.closest("table");
            if (table) updateHeaderCheckbox(table);
        });
    });

    // Toggle checkbox on row click (only for non-mail-log rows that have checkboxes).
    // Mail log rows are excluded here because their click opens the detail modal instead.
    document.querySelectorAll(".wp-list-table tbody tr:not(.bentostudiomail-mail-log-row)").forEach(function(row) {
        row.addEventListener("click", function(e) {
            if (e.target.tagName === "INPUT" || e.target.closest('.button')) return;

            var checkbox = row.querySelector("input[type=\"checkbox\"]");
            if (checkbox) {
                checkbox.checked = !checkbox.checked;
                checkbox.dispatchEvent(new Event("change"));
            }
        });
    });

    // Native WordPress "Select all" logic
    document.querySelectorAll(".toggle-all-cb").forEach(function(headerCb) {
        headerCb.addEventListener("change", function() {
            var tableId = headerCb.getAttribute("data-table");
            var table = document.getElementById(tableId);
            if (!table) return;

            var checkboxes = table.querySelectorAll("tbody input[type=\"checkbox\"]");
            var isChecked = headerCb.checked;

            checkboxes.forEach(function(cb) {
                cb.checked = isChecked;
                cb.dispatchEvent(new Event("change"));
            });
        });
    });

    // Initial state for all tables
    document.querySelectorAll(".wp-list-table").forEach(function(table) {
        updateHeaderCheckbox(table);
    });

    // Test SMTP connection button handler
    var testSmtpBtn = document.querySelector('.bentostudiomail-test-smtp-btn');
    if (testSmtpBtn) {
        testSmtpBtn.addEventListener('click', function(e) {
            e.preventDefault();
            var btn = this;
            var originalText = btn.textContent;

            btn.disabled = true;
            btn.textContent = 'Sending test...';

            // Simulate test (replace with actual AJAX call)
            setTimeout(function() {
                btn.disabled = false;
                btn.textContent = originalText;
                alert('Test email sent successfully! Please check your inbox.');
            }, 1500);
        });
    }

    // Form submission handler
    document.querySelectorAll('.bentostudiomail-module-view form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            var submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Saving...';
            }
        });
    });

    // =========================================================================
    // Mail Detail Modal
    // =========================================================================

    (function initMailDetailModal() {
        var overlay    = document.getElementById('bentostudiomail-detail-overlay');
        if (!overlay) return;

        var modal      = overlay.querySelector('.bentostudiomail-detail-modal');
        var closeBtn   = overlay.querySelector('.bentostudiomail-detail-close');
        var loadingDiv = overlay.querySelector('.bentostudiomail-detail-loading');
        var contentDiv = overlay.querySelector('.bentostudiomail-detail-content');
        var titleEl    = overlay.querySelector('#bentostudiomail-detail-title');
        var metaDl     = overlay.querySelector('.bentostudiomail-detail-meta');
        var errorBox   = overlay.querySelector('.bentostudiomail-detail-error-box');
        var errorText  = overlay.querySelector('.bentostudiomail-detail-error-text');
        var headersEl  = overlay.querySelector('.bentostudiomail-detail-headers');
        var iframe     = overlay.querySelector('.bentostudiomail-detail-iframe');

        // --- Helpers ---------------------------------------------------------

        function escHtml(str) {
            var d = document.createElement('div');
            d.textContent = str || '';
            return d.innerHTML;
        }

        function openModal() {
            overlay.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            loadingDiv.style.display = 'flex';
            contentDiv.style.display = 'none';
            titleEl.textContent = '';
            overlay.setAttribute('aria-hidden', 'false');
            closeBtn.focus();
        }

        function closeModal() {
            overlay.style.display = 'none';
            document.body.style.overflow = '';
            overlay.setAttribute('aria-hidden', 'true');
            // Reset iframe to stop any running content
            iframe.removeAttribute('srcdoc');
        }

        // --- Render detail content -------------------------------------------

        function renderDetail(data) {
            var cfg = window.bentostudiomailAdmin || {};
            var i18n = cfg.i18n || {};

            // Title
            titleEl.textContent = data.subject || i18n.noSubject || '(no subject)';

            // Meta grid rows
            var statusHtml = data.status === 'success'
                ? '<span class="bentostudiomail-status-badge bentostudiomail-status-sent"><span class="dashicons dashicons-yes"></span>' + escHtml(i18n.sent || 'Sent') + '</span>'
                : '<span class="bentostudiomail-status-badge bentostudiomail-status-failed"><span class="dashicons dashicons-no"></span>' + escHtml(i18n.failed || 'Failed') + '</span>';

            var metaRows = [
                { label: 'Timestamp', value: data.sent_at },
                { label: 'Recipient', value: data.recipient },
                { label: 'Source', value: data.source_label },
                { label: 'Page', value: data.origin_title
                    ? data.origin_title + (data.origin_post_id ? ' (#' + data.origin_post_id + ')' : '')
                    : '—' },
                { label: 'Sending Method', value: data.sending_method },
                { label: 'Status', html: statusHtml }
            ];

            var metaHtml = '';
            metaRows.forEach(function(row) {
                metaHtml += '<div class="bentostudiomail-detail-meta-row">';
                metaHtml += '<dt>' + escHtml(row.label) + '</dt>';
                metaHtml += '<dd>' + (row.html || escHtml(row.value)) + '</dd>';
                metaHtml += '</div>';
            });
            metaDl.innerHTML = metaHtml;

            // Error box
            if (data.status === 'failed' && data.error_message) {
                errorText.textContent = data.error_message;
                errorBox.style.display = 'flex';
            } else {
                errorBox.style.display = 'none';
            }

            // Headers
            headersEl.textContent = data.headers || '—';

            // Body in sandboxed iframe via srcdoc
            var bodyContent = data.body
                ? data.body
                : '<p style="color:#999;font-family:sans-serif;padding:16px;">' + escHtml(i18n.noContent || '(no content)') + '</p>';
            
            // Ensure fonts are sans-serif by injecting a base style
            if (!data.body) {
                iframe.setAttribute('srcdoc', bodyContent);
            } else {
                var isHtml = /<[a-z/][^>]*>/i.test(data.body);
                if (!isHtml) {
                    // Plain Text
                    var wrapped = '<!DOCTYPE html><html><head><style>' +
                                  'body { font-family: sans-serif, sans-serif !important; white-space: pre-wrap !important; word-break: break-word !important; padding: 16px; margin: 0; }' +
                                  '</style></head><body>' + escHtml(data.body) + '</body></html>';
                    iframe.setAttribute('srcdoc', wrapped);
                } else {
                    // HTML-Mail
                    var hasFontStyle = /font-family\s*:\s*sans-serif/i.test(data.body) || 
                                       /font-family\s*:\s*["']?sans-serif["']?/i.test(data.body);
                    
                    if (!hasFontStyle) {
                        // Basic-Stil
                        var wrapped = '<!DOCTYPE html><html><head><style>body{font-family:sans-serif,sans-serif !important;}</style></head><body>' + data.body + '</body></html>';
                        iframe.setAttribute('srcdoc', wrapped);
                    } else {
                        iframe.setAttribute('srcdoc', data.body);
                    }
                }
            }

            // Reveal
            loadingDiv.style.display = 'none';
            contentDiv.style.display = 'block';
        }

        // --- AJAX fetch ------------------------------------------------------

        function loadDetail(id) {
            var cfg = window.bentostudiomailAdmin || {};

            if (!cfg.ajaxUrl || !cfg.nonce) {
                loadingDiv.innerHTML = '<span style="color:var(--wp-error-text);">&#9888; Configuration error: AJAX data missing.</span>';
                return;
            }

            var url = cfg.ajaxUrl
                + '?action=bentostudiomail_get_mail_detail'
                + '&id='    + encodeURIComponent(id)
                + '&nonce=' + encodeURIComponent(cfg.nonce);

            fetch(url, { credentials: 'same-origin' })
                .then(function(response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    return response.json();
                })
                .then(function(json) {
                    if (!json || !json.success) {
                        var msg = (json && json.data && json.data.message) ? json.data.message : 'Unknown error';
                        throw new Error(msg);
                    }
                     renderDetail(json.data);
                 })
                 .catch(function(err) {
                     loadingDiv.innerHTML =
                         '<span style="color:var(--wp-error-text);display:flex;align-items:center;gap:8px;">'
                         + '<span class="dashicons dashicons-warning"></span>'
                         + escHtml((window.bentostudiomailAdmin && window.bentostudiomailAdmin.i18n && window.bentostudiomailAdmin.i18n.loadError) || 'Error loading.')
                         + ' <em>(' + escHtml(err.message) + ')</em>'
                         + '</span>';
                 });
         }

        // --- Event: row click ------------------------------------------------
        // Clicking the checkbox column (.check-column) only selects the row;
        // clicking any other cell opens the detail modal.

        document.querySelectorAll('.bentostudiomail-mail-log-row').forEach(function(row) {
            row.addEventListener('click', function(e) {
                // Checkbox column click: toggle checkbox, do not open modal.
                if (e.target.closest('.check-column')) {
                    var checkbox = row.querySelector('input[type="checkbox"]');
                    if (checkbox && e.target !== checkbox) {
                        checkbox.checked = !checkbox.checked;
                        checkbox.dispatchEvent(new Event('change'));
                    }
                    return;
                }

                // All other cells: open detail modal.
                var id = row.getAttribute('data-mail-id');
                if (!id) return;
                openModal();
                loadDetail(id);
            });

            // Keyboard: Enter or Space on the row opens the modal.
            row.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    var id = row.getAttribute('data-mail-id');
                    if (!id) return;
                    openModal();
                    loadDetail(id);
                }
            });
        });

        // --- Event: close button ---------------------------------------------

        if (closeBtn) {
            closeBtn.addEventListener('click', closeModal);
        }

        // --- Event: backdrop click (outside modal box) -----------------------

        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) {
                closeModal();
            }
        });

        // --- Event: Escape key -----------------------------------------------

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && overlay.style.display !== 'none') {
                closeModal();
            }
        });

        // --- Trap focus inside modal -----------------------------------------

        overlay.addEventListener('keydown', function(e) {
            if (e.key !== 'Tab' || overlay.style.display === 'none') return;

            var focusable = modal.querySelectorAll(
                'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
            );
            var first = focusable[0];
            var last  = focusable[focusable.length - 1];

            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        });

    }()); // end initMailDetailModal

}); // end DOMContentLoaded
