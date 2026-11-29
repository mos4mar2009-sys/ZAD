(function () {
    'use strict';

    var mqMobile = window.matchMedia('(max-width: 1024px)');

    /* ---------- 1. قائمة الجانب على الموبايل ---------- */

    var sidebar = document.getElementById('admin-sidebar');
    var overlay = document.querySelector('[data-sidebar-overlay]');
    var toggle = document.querySelector('[data-sidebar-toggle]');
    var closeBtn = document.querySelector('[data-sidebar-close]');

    function sidebarIsOpen() {
        return document.body.classList.contains('sidebar-open');
    }

    function setSidebar(open) {
        if (!sidebar) return;

        document.body.classList.toggle('sidebar-open', open);

        if (overlay) {
            overlay.hidden = !open;
        }

        if (toggle) {
            toggle.setAttribute('aria-expanded', String(open));
        }

        if (open) {
            if (mqMobile.matches && closeBtn) {
                closeBtn.focus();
            }
        } else if (toggle && mqMobile.matches) {
            toggle.focus();
        }
    }

    if (toggle) {
        toggle.addEventListener('click', function () {
            setSidebar(!sidebarIsOpen());
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            setSidebar(false);
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function () {
            setSidebar(false);
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && sidebarIsOpen()) {
            setSidebar(false);
        }
    });

    if (sidebar) {
        sidebar.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (mqMobile.matches) {
                    setSidebar(false);
                }
            });
        });
    }

    if (mqMobile.addEventListener) {
        mqMobile.addEventListener('change', function (event) {
            if (!event.matches) {
                document.body.classList.remove('sidebar-open');
                if (overlay) overlay.hidden = true;
                if (toggle) toggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    /* ---------- 2. تأكيد الإجراءات الحساسة ---------- */

    var confirmDialog = document.getElementById('admin-confirm-dialog');
    var confirmMessage = document.getElementById('admin-confirm-message');
    var pendingForm = null;

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.confirmed === '1') {
                return;
            }

            var message = form.getAttribute('data-confirm') || 'هل أنت متأكد من تنفيذ هذا الإجراء؟';

            if (!confirmDialog || typeof confirmDialog.showModal !== 'function') {
                if (!window.confirm(message)) {
                    event.preventDefault();
                }
                return;
            }

            event.preventDefault();
            pendingForm = form;

            if (confirmMessage) {
                confirmMessage.textContent = message;
            }

            if (!confirmDialog.open) {
                confirmDialog.showModal();
            }
        });
    });

    if (confirmDialog) {
        confirmDialog.addEventListener('close', function () {
            if (confirmDialog.returnValue === 'confirm' && pendingForm) {
                var form = pendingForm;
                pendingForm = null;
                form.dataset.confirmed = '1';

                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }

                window.setTimeout(function () {
                    delete form.dataset.confirmed;
                }, 0);
            } else {
                pendingForm = null;
            }
        });
    }

    /* ---------- 3. التنبيهات ---------- */

    document.querySelectorAll('[data-toast]').forEach(function (toast) {
        var timer = null;

        function dismiss() {
            toast.classList.add('is-hiding');
            window.setTimeout(function () {
                toast.remove();
            }, 180);
        }

        function startTimer() {
            timer = window.setTimeout(dismiss, 6000);
        }

        var close = toast.querySelector('[data-toast-close]');

        if (close) {
            close.addEventListener('click', dismiss);
        }

        toast.addEventListener('mouseenter', function () {
            if (timer) window.clearTimeout(timer);
        });

        toast.addEventListener('focusin', function () {
            if (timer) window.clearTimeout(timer);
        });

        startTimer();
    });

    /* ---------- 4. رفع الملفات ---------- */

    function formatBytes(bytes) {
        if (!bytes) return '0 بايت';
        if (bytes >= 1024 * 1024) return (bytes / (1024 * 1024)).toFixed(1) + ' م.ب';
        if (bytes >= 1024) return Math.round(bytes / 1024) + ' ك.ب';
        return bytes + ' بايت';
    }

    document.querySelectorAll('[data-file-input]').forEach(function (input) {
        var zone = input.closest('[data-dropzone]');
        var nameEl = zone ? zone.querySelector('[data-file-name]') : null;
        var maxSize = parseInt(input.getAttribute('data-max-size') || '0', 10);
        var maxLabel = input.getAttribute('data-max-label') || '';

        function resetLabel() {
            if (!nameEl) return;
            nameEl.textContent = 'لم يتم اختيار ملف';
            if (zone) {
                zone.classList.remove('has-file', 'is-error');
            }
        }

        function validateAndShow(file) {
            if (!file) {
                resetLabel();
                return;
            }

            var isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);

            if (!isPdf) {
                if (nameEl) {
                    nameEl.textContent = 'الملف يجب أن يكون PDF فقط.';
                }
                if (zone) {
                    zone.classList.add('is-error');
                    zone.classList.remove('has-file');
                }
                input.value = '';
                return;
            }

            if (maxSize && file.size > maxSize) {
                if (nameEl) {
                    nameEl.textContent = 'حجم الملف أكبر من الحد المسموح (' + maxLabel + ').';
                }
                if (zone) {
                    zone.classList.add('is-error');
                    zone.classList.remove('has-file');
                }
                input.value = '';
                return;
            }

            if (nameEl) {
                nameEl.textContent = file.name + ' · ' + formatBytes(file.size);
            }
            if (zone) {
                zone.classList.add('has-file');
                zone.classList.remove('is-error');
            }
        }

        input.addEventListener('change', function () {
            validateAndShow(input.files && input.files[0]);
        });

        if (zone) {
            ['dragenter', 'dragover'].forEach(function (eventName) {
                zone.addEventListener(eventName, function (event) {
                    event.preventDefault();
                    zone.classList.add('is-dragging');
                });
            });

            ['dragleave', 'dragend'].forEach(function (eventName) {
                zone.addEventListener(eventName, function () {
                    zone.classList.remove('is-dragging');
                });
            });

            zone.addEventListener('drop', function (event) {
                event.preventDefault();
                zone.classList.remove('is-dragging');

                var files = event.dataTransfer && event.dataTransfer.files;

                if (!files || !files.length) return;

                try {
                    input.files = files;
                } catch (error) {
                    /* بعض المتصفحات لا تسمح بتعيين الملفات برمجيًا */
                }

                validateAndShow(files[0]);
            });
        }
    });

    /* ---------- 5. إظهار / إخفاء كلمة المرور ---------- */

    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        var target = document.getElementById(button.getAttribute('data-password-toggle'));

        if (!target) return;

        button.addEventListener('click', function () {
            var show = target.type === 'password';
            target.type = show ? 'text' : 'password';
            button.textContent = show ? 'إخفاء' : 'إظهار';
            button.setAttribute('aria-pressed', String(show));
            button.setAttribute('aria-label', show ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
            target.focus();
        });
    });

    /* ---------- 6. إرسال الفلاتر تلقائيًا ---------- */

    document.querySelectorAll('[data-auto-submit]').forEach(function (select) {
        select.addEventListener('change', function () {
            if (select.form) {
                if (typeof select.form.requestSubmit === 'function') {
                    select.form.requestSubmit();
                } else {
                    select.form.submit();
                }
            }
        });
    });

    /* ---------- 7. عداد أحرف العنوان ---------- */

    document.querySelectorAll('[data-counter-input]').forEach(function (input) {
        var counter = document.querySelector('[data-counter-for="' + input.id + '"]');
        var max = parseInt(input.getAttribute('data-counter-max') || input.maxLength || '0', 10);

        if (!counter || !max) return;

        function update() {
            counter.textContent = input.value.length + ' / ' + max;
        }

        input.addEventListener('input', update);
        update();
    });

    /* ---------- 8. تعطيل زر الحفظ أثناء الإرسال ---------- */

    document.querySelectorAll('form[data-loading-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (event.defaultPrevented) return;

            var button = form.querySelector('[data-loading-btn]');

            if (button) {
                button.disabled = true;
                button.classList.add('is-loading');
                button.setAttribute('aria-busy', 'true');
            }
        });
    });

    /* ---------- 9. تصفية المجلدات حسب المادة ---------- */

    function bindCategoryFilter(categorySelect, targetSelect) {
        if (!categorySelect || !targetSelect) return;

        function applyFilter(resetInvalid) {
            var categoryId = categorySelect.value;

            Array.prototype.forEach.call(targetSelect.options, function (option) {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }

                option.hidden = option.getAttribute('data-category') !== categoryId;
            });

            if (resetInvalid) {
                var selected = targetSelect.options[targetSelect.selectedIndex];

                if (selected && selected.value && selected.hidden) {
                    targetSelect.value = '';
                }
            }
        }

        categorySelect.addEventListener('change', function () {
            applyFilter(true);
        });

        applyFilter(false);
    }

    var categorySelect = document.getElementById('categorySelect');

    bindCategoryFilter(categorySelect, document.getElementById('folderSelect'));
    bindCategoryFilter(categorySelect, document.getElementById('parentSelect'));

    /* ---------- 10. أزرار إضافة مجلد داخل مادة ---------- */

    document.querySelectorAll('[data-add-folder-category]').forEach(function (button) {
        button.addEventListener('click', function () {
            var categoryId = button.getAttribute('data-add-folder-category');
            var select = document.getElementById('categorySelect');
            var form = document.getElementById('add-folder');
            var nameInput = document.getElementById('folder-name');

            if (select) {
                select.value = categoryId;
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }

            if (form) {
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }

            if (nameInput) {
                window.setTimeout(function () {
                    nameInput.focus({ preventScroll: true });
                }, 250);
            }
        });
    });

})();
