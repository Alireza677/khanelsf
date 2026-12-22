import { calculate, number } from './editorial-calculators.mjs';

const root = document.querySelector('[data-editorial-root]');
if (root) {
    const endpoint = root.dataset.articlesUrl;
    const storage = root.dataset.storageKey;
    let saved = [];
    try { const data = JSON.parse(localStorage.getItem(storage) || '[]'); saved = Array.isArray(data) ? [...new Set(data.filter(id => Number.isSafeInteger(id) && id > 0))].slice(0,100) : []; } catch {}
    const persist = () => { try { localStorage.setItem(storage, JSON.stringify(saved)); } catch {} sync(); };
    const sync = () => {
        root.querySelectorAll('[data-bookmark]').forEach(button => button.setAttribute('aria-pressed', String(saved.includes(Number(button.dataset.bookmark)))));
        root.querySelectorAll('[data-saved-count]').forEach(node => { node.textContent = String(saved.length); });
    };
    const request = async (params, signal) => {
        const url = new URL(endpoint, location.origin);
        Object.entries(params).forEach(([key,value]) => {
            if (Array.isArray(value)) value.forEach(v => url.searchParams.append(key+'[]',v));
            else if (value !== '' && value != null) url.searchParams.set(key, value);
        });
        const response = await fetch(url, { signal, headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!response.ok) throw new Error('request_failed');
        return response.json();
    };
    // Only escaped, server-rendered King HTML enters these slots. User text uses textContent.
    const render = (node, html, append=false) => { if (!append) node.replaceChildren(); node.insertAdjacentHTML('beforeend', html); sync(); };
    const empty = node => { node.replaceChildren(); const p=document.createElement('p'); p.textContent='مطلبی یافت نشد.'; node.append(p); };
    let returnFocus;
    const show = async id => {
        const dialog = root.querySelector('#'+id);
        if (!dialog) return;
        root.querySelectorAll('dialog[open]').forEach(d => d.close());
        returnFocus = document.activeElement;
        dialog.showModal();
        if (id === 'ei-search') dialog.querySelector('input').focus();
        if (id === 'ei-saved') {
            const slot = dialog.querySelector('[data-saved-results]');
            if (!saved.length) { empty(slot); return; }
            try { const data = await request({ids:saved}); saved = data.ids; persist(); render(slot,data.html); }
            catch { slot.textContent='دریافت مطالب ممکن نشد؛ دوباره تلاش کنید.'; }
        }
    };
    root.addEventListener('click', event => {
        const open = event.target.closest('[data-open-dialog]');
        if (open) show(open.dataset.openDialog);
        const close = event.target.closest('[data-close-dialog]');
        if (close) close.closest('dialog').close();
        const bookmark = event.target.closest('[data-bookmark]');
        if (bookmark) {
            const id=Number(bookmark.dataset.bookmark); saved=saved.includes(id) ? saved.filter(v=>v!==id) : [...saved,id].slice(-100); persist();
            if(bookmark.closest('#ei-saved') && !saved.includes(id)) {bookmark.closest('.stream-item')?.remove();if(!saved.length)empty(root.querySelector('[data-saved-results]'));}
        }
        const tool = event.target.closest('[data-tool-link]');
        if (tool) root.querySelector('[data-calc-tool="'+tool.dataset.toolLink+'"]')?.click();
        if(event.target.closest('#ei-menu a[href]')) root.querySelector('#ei-menu').close();
        if(event.target.closest('a[href]') || !event.target.closest('.ei-nav-group')) root.querySelectorAll('.primary-nav details[open]').forEach(details=>details.open=false);
    });
    root.querySelectorAll('dialog').forEach(dialog => {
        dialog.addEventListener('close', () => returnFocus?.focus());
        dialog.addEventListener('click', event => { if (event.target===dialog) { const r=dialog.getBoundingClientRect(); if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom) dialog.close(); } });
    });
    document.addEventListener('keydown', event => {
        if ((event.ctrlKey||event.metaKey) && event.key.toLowerCase()==='k') { event.preventDefault(); show('ei-search'); }
        if (event.key==='Escape') {
            const dialog=root.querySelector('dialog[open]');
            if(dialog){event.preventDefault();dialog.close();}
            let trigger;
            root.querySelectorAll('details.ei-nav-group[open]').forEach(d=>{trigger ??= d.querySelector('summary');d.open=false;});
            if(!dialog)trigger?.focus();
        }
    });
    root.querySelectorAll('[data-tabs]').forEach(group => {
        const tabs = [...group.querySelectorAll('[data-tab]')];
        const select = tab => {
            tabs.forEach(t=>{ const active=t===tab; t.setAttribute('aria-selected',String(active));t.tabIndex=active?0:-1;t.classList.toggle('is-active',active); });
            group.querySelectorAll('[data-tab-panel]').forEach(panel=>panel.hidden=panel.id!==tab.getAttribute('aria-controls'));
        };
        tabs.forEach((tab,index)=>{
            tab.addEventListener('click',()=>select(tab));
            tab.addEventListener('keydown',event=>{
                let i;
                if (['ArrowLeft','ArrowDown'].includes(event.key)) i=(index+1)%tabs.length;
                if (['ArrowRight','ArrowUp'].includes(event.key)) i=(index+tabs.length-1)%tabs.length;
                if (event.key==='Home') i=0;
                if (event.key==='End') i=tabs.length-1;
                if (i!==undefined) {event.preventDefault();select(tabs[i]);tabs[i].focus();}
            });
        });
    });
    let searchTimer, searchAbort;
    root.querySelector('[data-search-input]')?.addEventListener('input',event=>{
        clearTimeout(searchTimer); searchAbort?.abort();
        const q=event.target.value.trim(); const slot=root.querySelector('[data-search-results]');
        if (!q) {slot.replaceChildren();return;}
        searchTimer=setTimeout(async()=>{
            searchAbort=new AbortController();
            try { const data=await request({q},searchAbort.signal);render(slot,data.html); }
            catch(error) {if(error.name!=='AbortError') slot.textContent='جستجو در دسترس نیست؛ از دکمه جستجو استفاده کنید.';}
        },250);
    });
    root.querySelectorAll('[data-latest]').forEach(section=>{
        let page=1, category='', abort;
        const more=section.querySelector('[data-load-more]'),slot=section.querySelector('[data-stream]'),status=section.querySelector('[data-stream-status]');
        const load=async(reset)=>{
            abort?.abort(); abort=new AbortController(); const current=abort;
            more.disabled=true; status.textContent='در حال دریافت…';
            try {const data=await request({page:reset?1:page+1,category},current.signal);render(slot,data.html,!reset);page=reset?1:page+1;more.hidden=!data.has_more;status.textContent='';}
            catch(error){if(error.name!=='AbortError') status.textContent='دریافت ممکن نشد؛ دوباره تلاش کنید.';}
            finally {if(current===abort) more.disabled=false;}
        };
        more.addEventListener('click',()=>load(false));
        section.querySelectorAll('[data-filter]').forEach(button=>button.addEventListener('click',()=>{
            category=button.dataset.filter;
            section.querySelectorAll('[data-filter]').forEach(b=>{b.classList.toggle('is-active',b===button);b.setAttribute('aria-pressed',String(b===button));});
            load(true);
        }));
    });
    root.querySelectorAll('[data-calculator]').forEach(form=>{
        const run=()=>{
            const fields=[...form.querySelectorAll('[data-calc-input]')];
            fields.forEach(input=>input.setAttribute('aria-invalid', String(number(input.value,Number(input.dataset.min),Number(input.dataset.max),form.dataset.calculator==='steel' && input.name==='quantity')===null)));
            const result=calculate(form.dataset.calculator,fields.map(input=>input.value));
            const output=form.querySelector('output');
            if(result===null){output.textContent='تمام ورودی‌ها باید عدد معتبر و در محدوده مجاز باشند.';output.setAttribute('data-invalid','true');}
            else {output.textContent=new Intl.NumberFormat('fa-IR',{maximumFractionDigits:2}).format(result)+' '+({shed:'تومان',heating:'کیلووات',steel:'کیلوگرم'}[form.dataset.calculator]);output.removeAttribute('data-invalid');}
        };
        form.addEventListener('submit',event=>{event.preventDefault();run();form.querySelector('[aria-invalid="true"]')?.focus();});
        form.addEventListener('input',run);
    });
    const mobile=matchMedia('(max-width:767px)');
    root.querySelectorAll('.footer-details').forEach(details=>details.open=!mobile.matches);
    root.querySelectorAll('.ei-nav-group').forEach(details=>details.addEventListener('toggle',()=>{
        if(details.open) details.parentElement.querySelectorAll(':scope > details.ei-nav-group').forEach(other=>{if(other!==details)other.open=false;});
    }));
    sync();
    if(saved.length) request({ids:saved}).then(data=>{saved=data.ids;persist();}).catch(()=>{});
}
