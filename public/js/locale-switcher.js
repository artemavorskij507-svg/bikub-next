(()=>{
    const init=()=>{
        document.querySelectorAll('[data-bkb-locale]').forEach(wrap=>{
            const toggle=wrap.querySelector('[data-locale-toggle]');
            const panel=wrap.querySelector('[data-locale-panel]');
            if(!toggle||!panel)return;
            toggle.addEventListener('click',e=>{
                e.stopPropagation();
                const willOpen=panel.hidden;
                document.querySelectorAll('[data-locale-panel]').forEach(p=>{if(p!==panel)p.hidden=true});
                panel.hidden=!willOpen;
                toggle.setAttribute('aria-expanded',String(willOpen));
            });
            document.addEventListener('click',e=>{
                if(!wrap.contains(e.target)){panel.hidden=true;toggle.setAttribute('aria-expanded','false')}
            });
            document.addEventListener('keydown',e=>{
                if(e.key==='Escape'){panel.hidden=true;toggle.setAttribute('aria-expanded','false')}
            });
        });
    };
    document.addEventListener('DOMContentLoaded',init);
})();
