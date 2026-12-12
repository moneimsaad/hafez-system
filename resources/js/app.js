import './bootstrap';
import * as bootstrap from 'bootstrap';
import flatpickr from 'flatpickr';
import { Arabic } from 'flatpickr/dist/l10n/ar.js';
import 'flatpickr/dist/flatpickr.min.css';

import Alpine from 'alpinejs';

window.Alpine = Alpine;
window.bootstrap = bootstrap;

Alpine.start();

const certificateFitProperties = [
    'font-size',
    'line-height',
    'margin-top',
    'margin-bottom',
    'padding-top',
    'padding-bottom',
];

function resetCertificateFit(sheet) {
    sheet.classList.remove('certificate-sheet--content-fit');
    sheet.querySelector('.certificate-sheet__meta')?.style.removeProperty('--certificate-footer-lift');
    sheet.querySelectorAll('.certificate-sheet__body-content > *').forEach((element) => {
        certificateFitProperties.forEach((property) => {
            element.style.removeProperty(`--certificate-fit-${property.replaceAll('-', '-')}`);
        });
    });
}

function fitCertificateFooter(sheet) {
    const footer = sheet.querySelector('.certificate-sheet__meta');
    if (!footer) return;

    footer.style.removeProperty('--certificate-footer-lift');

    const sheetBounds = sheet.getBoundingClientRect();
    const footerItems = [...footer.querySelectorAll('img, p, small, strong')]
        .filter((element) => element.getClientRects().length > 0);
    if (footerItems.length === 0) return;

    const frame = getComputedStyle(sheet, '::before');
    const insetBottom = parseFloat(frame.bottom) || 0;
    const borderBottom = parseFloat(frame.borderBottomWidth) || 0;
    const safeBottom = sheetBounds.bottom - insetBottom - borderBottom - 8;
    const contentBottom = Math.max(...footerItems.map((element) => element.getBoundingClientRect().bottom));
    const requiredLift = Math.max(0, contentBottom - safeBottom);

    if (requiredLift > 0) footer.style.setProperty('--certificate-footer-lift', `${requiredLift.toFixed(2)}px`);
}

function fitCertificateContent(sheet) {
    const body = sheet.querySelector('.certificate-sheet__body');
    const content = sheet.querySelector('.certificate-sheet__body-content');
    const footer = sheet.querySelector('.certificate-sheet__meta');
    if (!body || !content || !footer) return false;

    resetCertificateFit(sheet);
    fitCertificateFooter(sheet);

    const textBlocks = [...content.children];
    const baseStyles = textBlocks.map((element) => {
        const style = getComputedStyle(element);
        return {
            fontSize: parseFloat(style.fontSize),
            lineHeight: parseFloat(style.lineHeight) || parseFloat(style.fontSize) * 1.2,
            marginTop: parseFloat(style.marginTop) || 0,
            marginBottom: parseFloat(style.marginBottom) || 0,
            paddingTop: parseFloat(style.paddingTop) || 0,
            paddingBottom: parseFloat(style.paddingBottom) || 0,
        };
    });
    const gap = Math.max(18, parseFloat(getComputedStyle(sheet).fontSize) * 1.25);
    const initialBody = body.getBoundingClientRect();
    const initialFooter = footer.getBoundingClientRect();
    if (initialBody.bottom + gap <= initialFooter.top) return false;

    sheet.classList.add('certificate-sheet--content-fit');
    const availableHeight = footer.getBoundingClientRect().top - body.getBoundingClientRect().top - gap;
    if (availableHeight <= 0) return true;

    const applyScale = (scale) => {
        textBlocks.forEach((element, index) => {
            const base = baseStyles[index];
            element.style.setProperty('--certificate-fit-font-size', `${base.fontSize * scale}px`);
            element.style.setProperty('--certificate-fit-line-height', `${base.lineHeight * scale}px`);
            element.style.setProperty('--certificate-fit-margin-top', `${base.marginTop * scale}px`);
            element.style.setProperty('--certificate-fit-margin-bottom', `${base.marginBottom * scale}px`);
            element.style.setProperty('--certificate-fit-padding-top', `${base.paddingTop * scale}px`);
            element.style.setProperty('--certificate-fit-padding-bottom', `${base.paddingBottom * scale}px`);
        });

        return body.getBoundingClientRect().height;
    };

    if (applyScale(1) <= availableHeight) return true;

    let low = 0.55;
    let high = 1;
    for (let iteration = 0; iteration < 12; iteration += 1) {
        const midpoint = (low + high) / 2;
        if (applyScale(midpoint) <= availableHeight) low = midpoint;
        else high = midpoint;
    }
    applyScale(low);

    return true;
}

function refreshCertificateContentFit() {
    document.querySelectorAll('.certificate-sheet').forEach(fitCertificateContent);
}

function prepareCertificatePrintLayout() {
    document.querySelectorAll('.certificate-sheet').forEach((sheet) => {
        sheet.classList.add('certificate-sheet--print-measuring');
    });
    refreshCertificateContentFit();
}

function restoreCertificateScreenLayout() {
    document.querySelectorAll('.certificate-sheet--print-measuring').forEach((sheet) => {
        sheet.classList.remove('certificate-sheet--print-measuring');
    });
    refreshCertificateContentFit();
}

document.fonts.ready.then(() => requestAnimationFrame(refreshCertificateContentFit));
window.addEventListener('resize', () => requestAnimationFrame(refreshCertificateContentFit));
window.addEventListener('beforeprint', prepareCertificatePrintLayout);
window.addEventListener('afterprint', restoreCertificateScreenLayout);

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-localized-time]').forEach((element) => {
        const instant = new Date(element.dateTime);
        if (Number.isNaN(instant.getTime())) return;
        const dateOnly = element.dataset.dateOnly === 'true';
        const options = dateOnly
            ? {year: 'numeric', month: '2-digit', day: '2-digit'}
            : {year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23'};
        const formatter = new Intl.DateTimeFormat(undefined, options);
        element.textContent = formatter.format(instant);
        const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
        const label = element.nextElementSibling?.matches('[data-localized-timezone]')
            ? element.nextElementSibling
            : null;
        if (label) label.textContent = timezone;
        element.title = `UTC: ${instant.toISOString()}`;
    });
    const homeHeaderNav = document.querySelector('#homeHeaderNav');
    if (homeHeaderNav) {
        const homeHeaderToggle = document.querySelector('[aria-controls="homeHeaderNav"]');
        homeHeaderNav.addEventListener('show.bs.collapse', () => homeHeaderToggle?.setAttribute('aria-label', 'إغلاق قائمة التنقل'));
        homeHeaderNav.addEventListener('hide.bs.collapse', () => homeHeaderToggle?.setAttribute('aria-label', 'فتح قائمة التنقل'));
        homeHeaderNav.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.matchMedia('(max-width: 991.98px)').matches && homeHeaderNav.classList.contains('show')) {
                    bootstrap.Collapse.getOrCreateInstance(homeHeaderNav).hide();
                }
            });
        });
    }

    const homeHeader = document.querySelector('.home-header');
    if (homeHeader) {
        const syncHeaderScroll = () => {
            homeHeader.classList.toggle('is-scrolled', window.scrollY > 12);
            const maxScroll = document.documentElement.scrollHeight - window.innerHeight;
            const progress = maxScroll > 0 ? Math.min(1, Math.max(0, window.scrollY / maxScroll)) : 0;
            homeHeader.style.setProperty('--scroll-progress', progress.toFixed(4));
        };
        syncHeaderScroll();
        window.addEventListener('scroll', syncHeaderScroll, {passive: true});
        window.addEventListener('resize', syncHeaderScroll, {passive: true});
    }

    if (document.body.classList.contains('home-page')) {

        const revealItems = [...document.querySelectorAll('.home-reveal')];
        if (revealItems.length > 0) {
            if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                const observer = new IntersectionObserver((entries, obs) => {
                    entries.forEach((entry) => {
                        if (!entry.isIntersecting) return;
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    });
                }, {threshold: 0.08, rootMargin: '0px 0px -30px 0px'});
                revealItems.forEach((item) => observer.observe(item));
            } else {
                revealItems.forEach((item) => item.classList.add('is-visible'));
            }
        }

        if (window.matchMedia('(hover: hover)').matches) {
            document.querySelectorAll('.home-audience-card, .home-feature-card, .home-comparison-card--after, .home-competition-card').forEach((card) => {
                card.addEventListener('pointermove', (event) => {
                    const rect = card.getBoundingClientRect();
                    card.style.setProperty('--mx', `${event.clientX - rect.left}px`);
                    card.style.setProperty('--my', `${event.clientY - rect.top}px`);
                });
            });
        }
    }

    document.querySelectorAll('[data-validation-summary]').forEach((summary) => {
        const scope = summary.closest('form') || document;
        const inlineMessages = new Set([...scope.querySelectorAll('.invalid-feedback, [data-field-error]')]
            .map((element) => element.textContent.trim())
            .filter(Boolean));
        const list = summary.querySelector('[data-validation-summary-list]');
        list?.querySelectorAll('li').forEach((item) => {
            if (inlineMessages.has(item.textContent.trim())) item.remove();
        });

        if (list && list.children.length === 0) summary.remove();
    });

    document.querySelectorAll('form[data-focus-first-invalid]').forEach((form) => {
        form.querySelectorAll('input, select, textarea').forEach((field) => {
            if (field.matches('[data-password-confirmation]')) return;

            const clearCorrectedServerError = () => {
                if (field.getAttribute('aria-invalid')?.trim() !== 'true' || !field.validity.valid) return;

                field.classList.remove('is-invalid');
                field.setAttribute('aria-invalid', 'false');

                const errors = [...form.querySelectorAll('[data-field-error-for]')]
                    .filter((error) => error.dataset.fieldErrorFor === field.id);
                errors.forEach((error) => {
                    const message = error.textContent.trim();
                    form.querySelectorAll('[data-validation-summary-list] li').forEach((item) => {
                        if (item.textContent.trim() === message) item.remove();
                    });
                    error.remove();
                });

                const describedBy = (field.getAttribute('aria-describedby') || '')
                    .split(/\s+/)
                    .filter((id) => !errors.some((error) => error.id === id));
                field.setAttribute('aria-describedby', describedBy.join(' '));
            };

            field.addEventListener('input', clearCorrectedServerError);
            field.addEventListener('change', clearCorrectedServerError);
        });
    });

    document.querySelectorAll('form[data-focus-first-invalid]').forEach((form) => {
        const invalidFields = [...form.querySelectorAll('.is-invalid, [aria-invalid="true"]')];
        invalidFields.forEach((field) => field.closest('details')?.setAttribute('open', ''));
        const invalid = invalidFields.find((field) => {
                if (!field.matches('input, select, textarea, button, [tabindex]:not([tabindex="-1"])') || field.disabled || field.type === 'hidden') return false;
                const visibleField = field._flatpickr?.altInput || field;
                return visibleField.getClientRects().length > 0 && getComputedStyle(visibleField).visibility !== 'hidden';
            });

        if (!invalid) {
            const summary = form.querySelector('[data-validation-summary]');
            if (summary) requestAnimationFrame(() => summary.focus({preventScroll: false}));
            return;
        }
        const target = invalid._flatpickr?.altInput || invalid;
        requestAnimationFrame(() => {
            target.scrollIntoView({behavior: 'smooth', block: 'center', inline: 'nearest'});
            target.focus({preventScroll: true});
        });
    });

    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    const appShell = document.body;
    if (sidebarToggle && window.matchMedia('(min-width: 992px)').matches) {
        const collapsed = localStorage.getItem('hafez-sidebar-collapsed') === 'true';
        appShell.classList.toggle('hafez-sidebar-collapsed', collapsed);
        sidebarToggle.classList.toggle('is-collapsed', collapsed);
        sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
        sidebarToggle.addEventListener('click', () => {
            const next = !appShell.classList.contains('hafez-sidebar-collapsed');
            appShell.classList.toggle('hafez-sidebar-collapsed', next);
            sidebarToggle.classList.toggle('is-collapsed', next);
            localStorage.setItem('hafez-sidebar-collapsed', String(next));
            sidebarToggle.setAttribute('aria-expanded', String(!next));
        });
    }

    document.querySelectorAll('[data-hafez-date]').forEach((element) => {
        const datetime = element.dataset.hafezDate === 'datetime';
        const picker = flatpickr(element, {
            locale: Arabic,
            enableTime: datetime,
            time_24hr: true,
            dateFormat: datetime ? 'Y-m-d\\TH:i' : 'Y-m-d',
            altInput: true,
            altFormat: datetime ? 'd/m/Y - H:i' : 'd/m/Y',
            allowInput: true,
        });

        if (picker.altInput) {
            picker.altInput.id = `${element.id}-display`;
            picker.altInput.setAttribute('aria-describedby', element.getAttribute('aria-describedby') || '');
            picker.altInput.setAttribute('autocomplete', 'off');
            [...(element.labels || [])].forEach((label) => { label.htmlFor = picker.altInput.id; });
        }
    });

    const confirmationDialog = document.querySelector('[data-hafez-confirm-dialog]');
    if (confirmationDialog?.showModal) {
        const title = confirmationDialog.querySelector('[data-hafez-confirm-title]');
        const message = confirmationDialog.querySelector('[data-hafez-confirm-message]');
        const cancelButton = confirmationDialog.querySelector('[data-hafez-confirm-cancel]');
        const acceptButton = confirmationDialog.querySelector('[data-hafez-confirm-accept]');
        let resolveConfirmation = null;
        let returnFocus = null;

        window.hafezConfirm = ({title: dialogTitle = 'هل تريد المتابعة؟', message: dialogMessage, confirmLabel = 'تأكيد', tone = 'success'} = {}) => new Promise((resolve) => {
            if (confirmationDialog.open) {
                resolve(false);
                return;
            }

            returnFocus = document.activeElement;
            resolveConfirmation = resolve;
            title.textContent = dialogTitle;
            message.textContent = dialogMessage || '';
            acceptButton.textContent = confirmLabel;
            acceptButton.className = `btn btn-${tone}`;
            confirmationDialog.showModal();
            cancelButton.focus();
        });

        const finishConfirmation = (accepted) => {
            if (!confirmationDialog.open) return;
            confirmationDialog.close(accepted ? 'confirm' : 'cancel');
        };

        cancelButton.addEventListener('click', () => finishConfirmation(false));
        acceptButton.addEventListener('click', () => finishConfirmation(true));
        confirmationDialog.addEventListener('close', () => {
            resolveConfirmation?.(confirmationDialog.returnValue === 'confirm');
            resolveConfirmation = null;
            returnFocus?.focus?.();
            returnFocus = null;
        });

        document.addEventListener('submit', async (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) return;

            if (form.dataset.confirmSubmitted === 'true') {
                event.preventDefault();
                return;
            }
            if (form.dataset.confirmAccepted === 'true') {
                delete form.dataset.confirmAccepted;
                form.dataset.confirmSubmitted = 'true';
                return;
            }

            event.preventDefault();
            if (form.dataset.confirmPending === 'true') return;
            form.dataset.confirmPending = 'true';
            const confirmed = await window.hafezConfirm({
                title: form.dataset.confirmTitle || 'تأكيد الإجراء',
                message: form.dataset.confirm,
                confirmLabel: form.dataset.confirmLabel || 'تأكيد',
                tone: form.dataset.confirmTone || 'danger',
            });
            delete form.dataset.confirmPending;
            if (!confirmed) return;

            form.dataset.confirmAccepted = 'true';
            if (event.submitter?.matches('[data-submit-loading]')) {
                event.submitter.disabled = true;
            }
            if (event.submitter) form.requestSubmit(event.submitter);
            else form.requestSubmit();
        }, true);

        document.addEventListener('click', async (event) => {
            const button = event.target.closest('[data-confirm-action]');
            if (!(button instanceof HTMLButtonElement)) return;
            const form = button.form;
            if (!form) return;
            event.preventDefault();
            if (button.dataset.confirmPending === 'true' || button.dataset.confirmSubmitted === 'true') return;

            button.dataset.confirmPending = 'true';
            const confirmed = await window.hafezConfirm({
                title: button.dataset.confirmTitle || 'تأكيد الإجراء',
                message: button.dataset.confirmAction,
                confirmLabel: button.dataset.confirmLabel || 'تأكيد',
                tone: button.dataset.confirmTone || 'danger',
            });
            delete button.dataset.confirmPending;
            if (!confirmed) return;

            button.dataset.confirmSubmitted = 'true';
            form.requestSubmit(button);
        }, true);
    }

    document.querySelectorAll('form[data-hafez-submit]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const button = event.submitter || form.querySelector('button[type="submit"]');
            if (!button || button.disabled || button.dataset.noLoading === 'true') {
                return;
            }

            // Disabled submit buttons are omitted from the native form payload.
            // Preserve the clicked action (e.g. select-all/clear-all) before
            // disabling it for the loading state.
            if (button.name) {
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = button.name;
                actionInput.value = button.value;
                form.appendChild(actionInput);
            }

            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.dataset.originalLabel = button.innerHTML;
            button.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>${button.dataset.loadingText || 'جاري الحفظ...'}`;
        });
    });

    document.querySelectorAll('form[data-auth-submit]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const button = event.submitter;
            if (!button || button.dataset.noLoading === 'true' || button.disabled) {
                return;
            }

            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.dataset.originalLabel = button.innerHTML;
            button.innerHTML = `<span class="spinner-border spinner-border-sm ms-1" role="status" aria-hidden="true"></span>${button.dataset.loadingText || form.dataset.loadingText || 'جاري المتابعة...'}`;
        });
    });

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.dataset.passwordTarget);
        const label = button.querySelector('[data-password-toggle-label]');
        if (!input) return;

        button.addEventListener('click', () => {
            const isVisible = input.type === 'password';
            input.type = isVisible ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(isVisible));
            button.setAttribute('aria-label', isVisible
                ? (button.dataset.hideLabel || 'إخفاء كلمة المرور')
                : (button.dataset.showLabel || 'إظهار كلمة المرور'));
            if (label) {
                label.textContent = isVisible
                    ? (button.dataset.hideLabel || 'إخفاء')
                    : (button.dataset.showLabel || 'إظهار');
            }
        });
    });

    document.querySelectorAll('[data-password-form]').forEach((form) => {
        const password = form.querySelector('[data-password-role="primary"]');
        const confirmation = form.querySelector('[data-password-confirmation]');
        const feedback = form.querySelector('[data-password-match-error]');
        if (!password || !confirmation) return;

        const updateMatchState = () => {
            const mismatch = confirmation.value !== '' && password.value !== confirmation.value;
            confirmation.setCustomValidity(mismatch ? 'تأكيد كلمة المرور غير مطابق.' : '');
            const serverError = feedback?.dataset.serverError === 'true';
            confirmation.classList.toggle('is-invalid', mismatch || serverError);
            confirmation.setAttribute('aria-invalid', String(mismatch || serverError));
            if (feedback) {
                feedback.hidden = !(mismatch || serverError);
            }
        };

        const handlePasswordInput = () => {
            if (feedback?.dataset.serverError === 'true') {
                delete feedback.dataset.serverError;
                feedback.classList.remove('d-block');
            }
            updateMatchState();
        };

        password.addEventListener('input', handlePasswordInput);
        confirmation.addEventListener('input', handlePasswordInput);
        form.addEventListener('submit', updateMatchState);
        updateMatchState();
    });

    document.querySelectorAll('.hafez-otp-flow__code').forEach((input) => {
        const arabicDigits = '٠١٢٣٤٥٦٧٨٩';
        const persianDigits = '۰۱۲۳۴۵۶۷۸۹';
        const normalizeDigits = (value) => value
            .replace(/[٠-٩]/g, (digit) => String(arabicDigits.indexOf(digit)))
            .replace(/[۰-۹]/g, (digit) => String(persianDigits.indexOf(digit)))
            .replace(/\D/g, '')
            .slice(0, 4);

        const focusInput = () => {
            if (document.activeElement === document.body || document.activeElement === document.documentElement) {
                window.requestAnimationFrame(() => input.focus());
            }
        };

        input.addEventListener('input', () => {
            const previousValue = input.value;
            input.value = normalizeDigits(input.value);
            if (input.value !== previousValue) {
                input.classList.remove('is-invalid');
                input.setAttribute('aria-invalid', 'false');
            }
        });

        input.addEventListener('keydown', (event) => {
            if (event.ctrlKey || event.metaKey || event.altKey
                || ['Backspace', 'Delete', 'Tab', 'Enter', 'ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)
                || /^[0-9٠-٩۰-۹]$/.test(event.key)) {
                return;
            }

            event.preventDefault();
        });

        focusInput();
    });

    document.querySelectorAll('[data-otp-resend]').forEach((button) => {
        const availableAt = Number(button.dataset.resendAvailableAt || 0);
        const label = button.querySelector('[data-resend-label]');
        const status = document.querySelector('[data-otp-resend-status]');
        const update = () => {
            const remaining = Math.max(0, availableAt - Math.floor(Date.now() / 1000));
            button.disabled = remaining > 0;
            if (label) {
                label.textContent = remaining > 0 ? `إرسال رمز جديد بعد ${remaining} ث` : 'إرسال رمز جديد';
            }
            if (status && remaining === 0) {
                status.textContent = 'يمكنك الآن طلب رمز تحقق جديد.';
            }
            return remaining;
        };

        if (update() > 0) {
            const timer = window.setInterval(() => {
                if (update() === 0) {
                    window.clearInterval(timer);
                }
            }, 1000);
        }
    });

    document.querySelectorAll('[data-autosave-row]').forEach((row) => {
        const inputs = [...row.querySelectorAll('[data-score-index]')];
        const status = row.querySelector('[data-row-status]');
        const error = row.querySelector('[data-row-error]');
        const edit = row.querySelector('[data-row-edit]');
        const cancel = row.querySelector('[data-row-cancel]');
        let timer = null;
        let controller = null;
        let sequence = 0;
        let saved = inputs.map((input) => input.value);
        const setLocked = (locked) => inputs.forEach((input) => { input.readOnly = locked; });
        const setStatus = (label, style) => { status.textContent = label; status.className = `badge text-bg-${style}`; };
        const clearFieldErrors = () => inputs.forEach((input) => { input.classList.remove('is-invalid'); const target = input.nextElementSibling; if (target?.dataset.scoreError !== undefined) target.textContent = ''; });
        const validate = () => {
            clearFieldErrors();
            const values = inputs.map((input) => input.value.trim());
            if (values.every((value) => value === '')) return {state: 'empty', values};
            let invalid = false;
            inputs.forEach((input, index) => {
                const value = values[index];
                const min = Number(input.dataset.min ?? input.min ?? 0);
                const max = Number(input.dataset.max ?? input.max);
                let message = '';
                if (value !== '') {
                    const number = Number(value);
                    if (!Number.isFinite(number)) message = 'يرجى إدخال درجة صحيحة.';
                    else if (number < min) message = `الدرجة لا يمكن أن تقل عن ${min}.`;
                    else if (Number.isFinite(max) && number > max) message = `الدرجة يجب ألا تتجاوز ${max}.`;
                }
                if (message) { invalid = true; input.classList.add('is-invalid'); const target = input.nextElementSibling; if (target?.dataset.scoreError !== undefined) target.textContent = message; }
            });
            if (invalid) return {state: 'invalid', values};
            if (values.some((value) => value === '')) return {state: 'incomplete', values};
            return {state: 'valid', values};
        };
        const save = async (requestSequence) => {
            const result = validate();
            if (requestSequence !== sequence || result.state !== 'valid' || result.values.join('|') === saved.join('|')) return;
            if (controller) controller.abort();
            controller = new AbortController();
            setStatus('جاري الحفظ...', 'info'); error.textContent = ''; setLocked(true);
            const scores = {}; inputs.forEach((input) => { scores[input.dataset.scoreIndex] = { score: input.value }; });
            try {
                const response = await fetch(row.dataset.autosaveUrl, { method: 'PATCH', signal: controller.signal, headers: {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content || ''}, body: JSON.stringify({registration_id: row.dataset.registrationId, scores}) });
                if (response.status === 422) { const payload = await response.json(); throw {validation: payload.errors || {}}; }
                if (!response.ok) throw new Error();
                if (requestSequence !== sequence) return;
                const wasSaved = row.dataset.saved === 'true';
                saved = inputs.map((input) => input.value); row.dataset.saved = 'true'; setStatus('تم الحفظ', 'success'); error.textContent = ''; edit.disabled = false; edit.classList.remove('d-none'); cancel.classList.add('d-none'); setLocked(true);
                if (!wasSaved) {
                    const completed = document.querySelector('#bulk-completed-count');
                    const remaining = document.querySelector('#bulk-remaining-count');
                    if (completed && remaining) { completed.textContent = String(Number(completed.textContent) + 1); remaining.textContent = String(Math.max(0, Number(remaining.textContent) - 1)); }
                }
            } catch (exception) {
                if (exception.name === 'AbortError' || requestSequence !== sequence) return;
                setLocked(false); setStatus(exception.validation ? 'يرجى مراجعة الدرجات' : 'خطأ في الحفظ', 'danger'); error.textContent = exception.validation ? 'يرجى مراجعة القيم.' : 'تعذر حفظ التقييم. حاول مرة أخرى.';
                inputs.forEach((input) => { const key = `scores.${input.dataset.scoreIndex}.score`; input.classList.toggle('is-invalid', Boolean(exception.validation?.[key])); const target = input.nextElementSibling; if (target?.dataset.scoreError !== undefined) target.textContent = exception.validation?.[key]?.[0] || ''; });
            } finally {
                if (requestSequence === sequence && status.textContent === 'جاري الحفظ...') { setLocked(false); setStatus('خطأ في الحفظ', 'danger'); error.textContent = 'تعذر حفظ التقييم. حاول مرة أخرى.'; }
            }
        };
        inputs.forEach((input) => input.addEventListener('input', () => {
            clearTimeout(timer); sequence += 1; if (controller) controller.abort();
            const result = validate();
            if (result.state === 'empty') setStatus('غير مقيم', 'warning');
            else if (result.state === 'incomplete') setStatus('غير مكتمل', 'warning');
            else if (result.state === 'invalid') setStatus('يرجى مراجعة الدرجات', 'danger');
            else if (result.values.join('|') !== saved.join('|')) { setStatus('جاري الحفظ...', 'info'); const requestSequence = sequence; timer = setTimeout(() => save(requestSequence), 700); }
        }));
        edit?.addEventListener('click', () => { setLocked(false); edit.classList.add('d-none'); cancel.classList.remove('d-none'); status.textContent = 'جاري التعديل'; });
        cancel?.addEventListener('click', () => { inputs.forEach((input, index) => { input.value = saved[index]; }); setLocked(true); edit.classList.remove('d-none'); cancel.classList.add('d-none'); status.textContent = 'تم الحفظ'; error.textContent = ''; });
    });

    document.querySelectorAll('[data-certificate-export]').forEach((button) => {
        button.addEventListener('click', async () => {
            const sheet = document.querySelector('.certificate-sheet');
            const status = button.parentElement?.querySelector('[data-certificate-export-status]');
            const certificateNumber = button.dataset.certificateNumber || '';
            const displayCopy = button.dataset.certificateDisplayCopy === 'true';
            const safeName = certificateNumber.replace(/[^A-Za-z0-9_-]/g, '') + (displayCopy ? '-display-copy' : '');
            if (!sheet || !safeName) {
                if (status) status.textContent = 'تعذر تجهيز بيانات الشهادة للتنزيل.';
                return;
            }

            button.disabled = true;
            if (status) status.textContent = 'يتم تجهيز الشهادة بجودة عالية...';
            let canvas;
            try {
                const [{default: html2canvas}, {jsPDF}] = await Promise.all([
                    import('html2canvas'),
                    import('jspdf'),
                ]);

                await document.fonts.ready;
                const textWalker = document.createTreeWalker(sheet, NodeFilter.SHOW_TEXT);
                const textElements = new Set();
                let textNode;
                while ((textNode = textWalker.nextNode())) {
                    if (textNode.nodeValue?.trim()) textElements.add(textNode.parentElement);
                }
                const fontRequests = new Map();
                for (const node of textElements) {
                    const style = getComputedStyle(node);
                    const request = `${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;
                    if (!fontRequests.has(request)) fontRequests.set(request, node.textContent || 'شهادة حافظ');
                }
                await Promise.all([...fontRequests].map(([font, sample]) => document.fonts.load(font, sample)));

                await Promise.all([...sheet.querySelectorAll('img')].map(async (image) => {
                    if (image.complete && image.naturalWidth > 0) {
                        await image.decode?.().catch(() => {});
                        return;
                    }
                    await new Promise((resolve, reject) => {
                        image.addEventListener('load', resolve, {once: true});
                        image.addEventListener('error', reject, {once: true});
                    });
                }));
                await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));

                const sheetWidth = 1120;
                const sheetHeight = sheetWidth / 1.414;
                canvas = await html2canvas(sheet, {
                    backgroundColor: '#ffffff',
                    scale: 3508 / sheetWidth,
                    width: sheetWidth,
                    height: sheetHeight,
                    windowWidth: 1280,
                    windowHeight: 1000,
                    useCORS: true,
                    allowTaint: false,
                    imageTimeout: 15000,
                    logging: false,
                    onclone: (clonedDocument) => {
                        const clonedSheet = clonedDocument.querySelector('.certificate-sheet');
                        if (!clonedSheet) return;
                        resetCertificateFit(clonedSheet);
                        Object.assign(clonedSheet.style, {
                            width: `${sheetWidth}px`,
                            minWidth: `${sheetWidth}px`,
                            maxWidth: `${sheetWidth}px`,
                            height: `${sheetHeight}px`,
                            minHeight: '0',
                            maxHeight: `${sheetHeight}px`,
                            aspectRatio: '1.414 / 1',
                            boxSizing: 'border-box',
                            overflow: 'visible',
                            margin: '0 auto',
                        });
                        const arabicText = /[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF]/u;
                        const textWalker = clonedDocument.createTreeWalker(clonedSheet, NodeFilter.SHOW_TEXT);
                        const textElements = new Set();
                        let textNode;
                        while ((textNode = textWalker.nextNode())) {
                            if (textNode.nodeValue?.trim()) textElements.add(textNode.parentElement);
                        }
                        textElements.forEach((node) => {
                            const text = node.textContent || '';
                            if (!arabicText.test(text)) return;
                            node.style.setProperty('letter-spacing', '0', 'important');
                            node.style.setProperty('word-spacing', 'normal', 'important');
                            node.style.setProperty('direction', 'rtl', 'important');
                        });
                        clonedSheet.querySelectorAll('*').forEach((node) => {
                            if (arabicText.test(node.textContent || '')) {
                                node.style.setProperty('letter-spacing', '0', 'important');
                                node.style.setProperty('word-spacing', 'normal', 'important');
                            }
                        });
                        clonedSheet.querySelectorAll('.certificate-sheet__number strong').forEach((node) => {
                            node.style.setProperty('white-space', 'normal', 'important');
                            node.style.setProperty('overflow-wrap', 'anywhere', 'important');
                            node.style.setProperty('word-break', 'break-word', 'important');
                        });
                        fitCertificateContent(clonedSheet);
                    },
                });

                const pdf = new jsPDF({orientation: 'landscape', unit: 'mm', format: 'a4', compress: true});
                const pageWidth = pdf.internal.pageSize.getWidth();
                const pageHeight = pdf.internal.pageSize.getHeight();
                const ratio = Math.min(pageWidth / canvas.width, pageHeight / canvas.height);
                const imageWidth = canvas.width * ratio;
                const imageHeight = canvas.height * ratio;
                const image = canvas.toDataURL('image/jpeg', 0.98);
                pdf.addImage(image, 'JPEG', (pageWidth - imageWidth) / 2, (pageHeight - imageHeight) / 2, imageWidth, imageHeight, undefined, 'FAST');
                pdf.save(`${safeName}.pdf`);
                if (status) status.textContent = 'تم تنزيل الشهادة.';
            } catch (error) {
                console.error('Certificate PDF export failed.', error);
                if (status) status.textContent = 'تعذر إنشاء PDF. أعد المحاولة أو استخدم الطباعة.';
            } finally {
                if (canvas) {
                    canvas.width = 0;
                    canvas.height = 0;
                }
                button.disabled = false;
            }
        });
    });
});
