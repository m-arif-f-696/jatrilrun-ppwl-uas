import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';

/**
 * Register Alpine directive `x-datepicker`.
 * Uses Flatpickr with custom Jatrilrun design tokens and Indonesian locale.
 *
 * @param {import('alpinejs').Alpine} Alpine
 */
export function registerDatepicker(Alpine) {
    Alpine.directive('datepicker', (el, { expression }, { Alpine, cleanup }) => {
        const altFormat = el.dataset.altFormat || 'j M Y';
        const dateFormat = el.dataset.format || 'Y-m-d';
        const minDate = el.dataset.minDate || null;
        const maxDate = el.dataset.maxDate || null;

        const options = {
            locale: Indonesian,
            dateFormat: dateFormat,
            altInput: true,
            altFormat: altFormat,
            altInputClass: (el.className || '') + ' cursor-pointer',
            disableMobile: true,
            allowInput: false,
            monthSelectorType: 'static', 
            prevArrow: '<svg class="size-4.5" viewBox="0 0 256 256" fill="currentColor"><path d="M165.66,202.34a8,8,0,0,1-11.32,11.32l-80-80a8,8,0,0,1,0-11.32l80-80a8,8,0,0,1,11.32,11.32L91.31,128Z"></path></svg>',
            nextArrow: '<svg class="size-4.5" viewBox="0 0 256 256" fill="currentColor"><path d="M181.66,133.66l-80,80a8,8,0,0,1-11.32-11.32L164.69,128,90.34,53.66a8,8,0,0,1,11.32-11.32l80,80A8,8,0,0,1,181.66,133.66Z"></path></svg>',
            defaultDate: el.value || null,
            onReady: (selectedDates, dateStr, instance) => {
                // Tambahkan footer aksi: "Hapus" dan "Hari ini"
                const footer = document.createElement('div');
                footer.className = 'flatpickr-footer';

                const clearBtn = document.createElement('button');
                clearBtn.type = 'button';
                clearBtn.className = 'flatpickr-footer-btn text-ink-soft hover:text-ink';
                clearBtn.textContent = 'Hapus';
                clearBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    instance.clear();
                    el.value = '';
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                    instance.close();
                });

                const todayBtn = document.createElement('button');
                todayBtn.type = 'button';
                todayBtn.className = 'flatpickr-footer-btn text-brand hover:text-brand-hover font-semibold';
                todayBtn.textContent = 'Hari ini';
                todayBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    instance.setDate(new Date(), true);
                    instance.close();
                });

                footer.appendChild(clearBtn);
                footer.appendChild(todayBtn);
                instance.calendarContainer.appendChild(footer);

                // Sinkronisasi klik label ke flatpickr
                if (el.id) {
                    const label = document.querySelector(`label[for="${el.id}"]`);
                    if (label) {
                        const onLabelClick = (e) => {
                            e.preventDefault();
                            instance.open();
                            if (instance.altInput) {
                                instance.altInput.focus();
                            }
                        };
                        label.addEventListener('click', onLabelClick);
                        cleanup(() => label.removeEventListener('click', onLabelClick));
                    }
                }

                // Sinkronisasi status error (aria-invalid) ke altInput
                if (instance.altInput) {
                    const syncAriaInvalid = () => {
                        const isInvalid = el.getAttribute('aria-invalid') === 'true';
                        if (isInvalid) {
                            instance.altInput.setAttribute('aria-invalid', 'true');
                        } else {
                            instance.altInput.removeAttribute('aria-invalid');
                        }
                    };

                    syncAriaInvalid();

                    const observer = new MutationObserver(() => syncAriaInvalid());
                    observer.observe(el, { attributes: true, attributeFilter: ['aria-invalid'] });
                    cleanup(() => observer.disconnect());
                }
            },
            onChange: (selectedDates, dateStr) => {
                el.value = dateStr;
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            },
        };

        if (minDate) options.minDate = minDate;
        if (maxDate) options.maxDate = maxDate;

        const fp = flatpickr(el, options);

        // Sinkronisasi dengan x-model jika ada
        const modelExpr = expression || el.getAttribute('x-model') || el.getAttribute('x-model.defer') || el.getAttribute('x-model.lazy');
        if (modelExpr) {
            const getModel = Alpine.evaluateLater(el, modelExpr);
            Alpine.effect(() => {
                getModel((val) => {
                    const selected = fp.selectedDates[0];
                    const currentVal = selected ? fp.formatDate(selected, dateFormat) : '';
                    const nextVal = val ?? '';
                    if (nextVal !== currentVal) {
                        fp.setDate(nextVal, false);
                    }
                });
            });
        }

        cleanup(() => {
            fp.destroy();
        });
    });
}

