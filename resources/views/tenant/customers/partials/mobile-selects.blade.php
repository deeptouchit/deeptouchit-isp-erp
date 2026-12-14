<script>
(() => {
    if (window.customerMobileSelectsInitialized) return;
    window.customerMobileSelectsInitialized = true;

    const init = () => {
        if (window.innerWidth >= 640) return;
        const selects = document.querySelectorAll('.customer-form select:not([data-mobile-select-ready])');
        if (!selects.length) return;

        const modal = document.createElement('div');
        modal.className = 'customer-mobile-select-modal fixed inset-0 z-[70] hidden items-end bg-slate-900/40 p-3';
        modal.innerHTML = '<div class="w-full max-h-[70vh] overflow-hidden rounded-lg bg-white shadow-2xl"><div class="flex items-center justify-between border-b border-slate-200 px-3 py-2"><span class="text-xs font-bold text-slate-800"></span><button type="button" class="text-slate-400" aria-label="Close"><i class="fas fa-times"></i></button></div><div class="customer-mobile-select-options max-h-[60vh] overflow-y-auto"></div></div>';
        document.body.appendChild(modal);
        let activeSelect = null;
        const close = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); activeSelect = null; };
        modal.querySelector('button').addEventListener('click', close);
        modal.addEventListener('click', (event) => { if (event.target === modal) close(); });

        selects.forEach((select) => {
            select.dataset.mobileSelectReady = '1';
            select.classList.add('customer-mobile-select-native');
            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'customer-mobile-select-trigger w-full h-[36px] px-3 rounded-lg text-left text-xs font-medium bg-slate-50 border border-slate-200 text-slate-800 flex items-center justify-between gap-2';
            trigger.setAttribute('aria-haspopup', 'listbox');
            const label = document.createElement('span');
            label.className = 'truncate';
            const icon = document.createElement('i');
            icon.className = 'fas fa-chevron-down text-[10px] text-slate-400 shrink-0';
            trigger.append(label, icon);
            const sync = () => { label.textContent = select.options[select.selectedIndex]?.textContent?.trim() || ''; };
            const syncValidationState = () => {
                const invalid = select.classList.contains('!border-rose-400');
                trigger.classList.toggle('!border-rose-400', invalid);
                trigger.classList.toggle('!ring-1', invalid);
                trigger.classList.toggle('!ring-rose-200', invalid);
                trigger.classList.toggle('!bg-rose-50\/40', invalid);
                trigger.classList.toggle('!text-rose-900', invalid);
            };
            sync();
            syncValidationState();
            select.addEventListener('change', () => { sync(); syncValidationState(); });
            select.addEventListener('validation-state', syncValidationState);
            trigger.addEventListener('click', () => {
                activeSelect = select;
                modal.querySelector('span').textContent = select.getAttribute('aria-label') || select.name || 'Select';
                const list = modal.querySelector('.customer-mobile-select-options');
                list.innerHTML = '';
                Array.from(select.options).forEach((option) => {
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'block w-full border-b border-slate-100 px-3 py-3 text-left text-sm text-slate-800';
                    item.textContent = option.textContent.trim();
                    if (option.value === select.value) item.classList.add('bg-cyan-50', 'font-semibold', 'text-cyan-800');
                    item.addEventListener('click', () => {
                        select.value = option.value;
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                        close();
                    });
                    list.appendChild(item);
                });
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });
            select.parentNode.insertBefore(trigger, select.nextSibling);
        });
    };
    document.addEventListener('DOMContentLoaded', init, { once: true });
    window.addEventListener('resize', init);
})();
</script>
