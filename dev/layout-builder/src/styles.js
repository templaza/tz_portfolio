export const CSS = /* css */`
:host{
  --tpp-font: system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;
  --tpp-panel:#fff; --tpp-surface:#eef1f6; --tpp-paper:#fff; --tpp-line:#dde2ea; --tpp-line-2:#c9d0db;
  --tpp-ink:#1b2333; --tpp-muted:#5f6b7d; --tpp-faint:#8a94a6;
  --tpp-accent:#2563eb; --tpp-accent-ink:#fff; --tpp-accent-soft:#e7eefe; --tpp-row:#334155;
  --tpp-wire:#e8ecf2; --tpp-wire-2:#d3dae4; --tpp-danger:#d92d20; --tpp-drop:#16a34a;
  --tpp-radius:8px; --tpp-height: max(620px, calc(100vh - 220px));
  display:block; container-type:inline-size; color:var(--tpp-ink); font:14px/1.45 var(--tpp-font);
}
:host([theme=dark]){
  --tpp-panel:#1a2030; --tpp-surface:#10141d; --tpp-paper:#1f2636; --tpp-line:#2b3446; --tpp-line-2:#3a455b;
  --tpp-ink:#e7eaf0; --tpp-muted:#a2acbd; --tpp-faint:#7c8699;
  --tpp-accent:#6b9bff; --tpp-accent-ink:#0b1220; --tpp-accent-soft:#1d2a47; --tpp-row:#c7d0de;
  --tpp-wire:#283043; --tpp-wire-2:#36415a; --tpp-danger:#ff6b5e; --tpp-drop:#4ade80;
}
*{box-sizing:border-box;min-width:0}
button,input,select{font:inherit;color:inherit}
.i{flex:none;display:block}
.app{display:grid;grid-template-columns:264px minmax(0,1fr) 300px;grid-template-rows:auto auto minmax(0,1fr);height:var(--tpp-height);
  border:1px solid var(--tpp-line);border-radius:var(--tpp-radius);overflow:hidden;background:var(--tpp-panel);position:relative}

/* ---------- top bar ---------- */
.bar{grid-column:1/-1;grid-row:2;display:flex;align-items:center;gap:8px;padding:8px 10px;border-bottom:1px solid var(--tpp-line);background:var(--tpp-panel);flex-wrap:wrap}
.bar .sp{flex:1}
.btn{display:inline-flex;align-items:center;gap:6px;height:34px;padding:0 10px;border:1px solid var(--tpp-line);border-radius:6px;background:var(--tpp-panel);cursor:pointer;white-space:nowrap}
.btn:hover{border-color:var(--tpp-line-2);background:var(--tpp-surface)}
.btn:disabled{opacity:.4;cursor:default;background:var(--tpp-panel)}
.btn.icon{width:34px;padding:0;justify-content:center}
.btn.primary{background:var(--tpp-accent);border-color:var(--tpp-accent);color:var(--tpp-accent-ink)}
.btn.ghost{border-color:transparent;background:none}
.btn.ghost:hover{background:var(--tpp-surface)}
.btn.danger:hover{color:var(--tpp-danger)}
:focus-visible{outline:2px solid var(--tpp-accent);outline-offset:2px}
.seg{display:inline-flex;border:1px solid var(--tpp-line);border-radius:7px;padding:2px;gap:2px;background:var(--tpp-surface)}
.seg button{display:inline-flex;align-items:center;gap:6px;height:30px;padding:0 10px;border:0;border-radius:5px;background:none;cursor:pointer;color:var(--tpp-muted)}
.seg button[aria-pressed=true]{background:var(--tpp-panel);color:var(--tpp-ink);box-shadow:0 1px 2px rgba(15,23,42,.12)}
.seg button .px{font-size:11px;color:var(--tpp-faint)}
.bp-hint{font-size:12px;color:var(--tpp-muted);white-space:nowrap}
.bp-hint b{color:var(--tpp-ink);font-weight:600}
.drawer-btn{display:none}

/* ---------- side panels ---------- */
.side{grid-row:3;background:var(--tpp-panel);display:flex;flex-direction:column;min-height:0}
.lib{border-right:1px solid var(--tpp-line)}
.insp{border-left:1px solid var(--tpp-line)}
.tabs{display:flex;border-bottom:1px solid var(--tpp-line);padding:0 8px}
.tabs button{flex:1;display:flex;align-items:center;justify-content:center;gap:6px;height:40px;border:0;background:none;cursor:pointer;color:var(--tpp-muted);border-bottom:2px solid transparent;margin-bottom:-1px}
.tabs button[aria-selected=true]{color:var(--tpp-ink);border-bottom-color:var(--tpp-accent);font-weight:600}
.scroll{overflow:auto;flex:1;min-height:0;padding:12px}
.search{display:flex;align-items:center;gap:8px;height:36px;border:1px solid var(--tpp-line);border-radius:6px;padding:0 10px;color:var(--tpp-faint);margin-bottom:12px}
.search input{border:0;outline:0;background:none;flex:1;height:100%;font-size:14px;color:var(--tpp-ink)}
.grp{margin:0 0 16px}
.grp h4{margin:0 0 8px;font-size:12px;font-weight:600;color:var(--tpp-muted)}
.presets{display:grid;grid-template-columns:repeat(4,1fr);gap:6px}
.preset{display:flex;gap:2px;height:30px;padding:4px;border:1px solid var(--tpp-line);border-radius:5px;background:var(--tpp-panel);cursor:grab}
.preset span{background:var(--tpp-wire-2);border-radius:2px}
.preset:hover{border-color:var(--tpp-accent)}.preset:hover span{background:var(--tpp-accent);opacity:.55}
.els{display:grid;grid-template-columns:1fr 1fr;gap:6px}
.el{display:flex;user-select:none;align-items:center;gap:8px;padding:8px;border:1px solid var(--tpp-line);border-radius:6px;background:var(--tpp-panel);cursor:grab;text-align:left;font-size:13px;line-height:1.2;position:relative;min-height:40px}
.el:hover{border-color:var(--tpp-accent);color:var(--tpp-accent)}
.el .i{color:var(--tpp-muted)}.el:hover .i{color:inherit}
.el.used::after{content:"";position:absolute;top:6px;right:6px;width:6px;height:6px;border-radius:50%;background:var(--tpp-drop)}
.legend{font-size:12px;color:var(--tpp-faint);display:flex;align-items:center;gap:6px;margin-top:-4px}
.legend i{width:6px;height:6px;border-radius:50%;background:var(--tpp-drop)}

/* layers */
.tree{list-style:none;margin:0;padding:0;font-size:13px}
.tree ul{list-style:none;margin:0;padding:0 0 0 14px;border-left:1px dashed var(--tpp-line);margin-left:9px}
.node{display:flex;align-items:center;gap:6px;height:30px;padding:0 6px;border-radius:5px;cursor:pointer;color:var(--tpp-ink);width:100%;border:0;background:none;text-align:left}
.node:hover{background:var(--tpp-surface)}
.node[aria-current=true]{background:var(--tpp-accent-soft);color:var(--tpp-accent)}
.node .i{color:var(--tpp-faint)}.node[aria-current=true] .i{color:inherit}
.node .t{flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.node .w{font-size:11px;color:var(--tpp-faint)}
.node.dim{opacity:.55}

/* ---------- canvas ---------- */
.stage{grid-row:3;background:var(--tpp-surface);overflow:auto;min-height:0;position:relative;
  background-image:radial-gradient(var(--tpp-line) 1px,transparent 1px);background-size:16px 16px}
.paper{margin:20px auto 40px;background:var(--tpp-paper);border-radius:6px;box-shadow:0 1px 2px rgba(15,23,42,.06),0 8px 24px rgba(15,23,42,.06);
  padding:28px 24px;transition:max-width .25s ease;min-height:calc(100% - 60px);position:relative}
.paper-cap{position:absolute;top:-18px;left:0;font-size:11px;color:var(--tpp-faint)}
.rows{display:flex;flex-direction:column;gap:14px;min-height:120px}
.row{position:relative;border:1px dashed transparent;border-radius:6px;padding:10px;transition:border-color .12s}
.row:hover{border-color:var(--tpp-line-2)}
.row.sel{border:1px solid var(--tpp-row);box-shadow:0 0 0 1px var(--tpp-row)}
.row.styled>.rbody{background:var(--row-bg);color:var(--row-fg);border-radius:4px}
.rhead{position:absolute;left:-1px;top:-24px;height:24px;display:none;align-items:center;gap:2px;padding:0 4px 0 2px;border-radius:5px 5px 0 0;background:var(--tpp-row);color:var(--tpp-panel);font-size:12px;z-index:3}
.row:hover>.rhead,.row.sel>.rhead{display:flex}
.rhead button{display:grid;place-items:center;width:22px;height:22px;border:0;background:none;color:inherit;border-radius:4px;cursor:pointer;opacity:.85}
.rhead button:hover{opacity:1;background:rgba(255,255,255,.16)}
.rhead .grab{cursor:grab}
.rhead .nm{padding:0 6px 0 2px;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600}
.grid{display:flex;flex-wrap:wrap;margin-left:calc(var(--gap) * -1);row-gap:var(--gap)}
.grid.al-middle{align-items:center}.grid.al-bottom{align-items:flex-end}
.col{position:relative;padding-left:var(--gap);display:flex}
.col.expand{flex:1}
.cin{position:relative;flex:1;border:1px dashed var(--tpp-line-2);border-radius:5px;padding:8px;display:flex;flex-direction:column;gap:6px;min-height:44px;transition:border-color .12s,background .12s}
.col.inline .cin{flex-direction:row;flex-wrap:wrap;align-items:center;gap:6px 8px}
.col:hover>.cin{border-color:var(--tpp-faint)}
.col.sel>.cin{border:1px solid var(--tpp-accent);box-shadow:0 0 0 1px var(--tpp-accent);background:color-mix(in srgb,var(--tpp-accent-soft) 45%,transparent)}
.cbadge{position:absolute;right:6px;top:-9px;font-size:11px;line-height:16px;padding:0 6px;border-radius:8px;background:var(--tpp-paper);border:1px solid var(--tpp-line-2);color:var(--tpp-muted);z-index:2;display:flex;gap:4px;align-items:center}
.cbadge.inh{font-style:italic;color:var(--tpp-faint)}
.col.sel .cbadge{border-color:var(--tpp-accent);color:var(--tpp-accent)}
.cempty{flex:1;display:grid;place-items:center;font-size:12px;color:var(--tpp-faint);border-radius:4px;min-height:38px;text-align:center;padding:4px}
.handle{position:absolute;right:-7px;top:50%;width:10px;height:36px;margin-top:-18px;border-radius:5px;background:var(--tpp-paper);border:1px solid var(--tpp-line-2);cursor:ew-resize;z-index:4;opacity:0;transition:opacity .12s;touch-action:none}
.handle::after{content:"";position:absolute;left:3px;top:9px;bottom:9px;width:2px;border-left:1px solid var(--tpp-faint);border-right:1px solid var(--tpp-faint)}
.col:hover>.cin>.handle,.col.sel>.cin>.handle,.handle.on{opacity:1}
.handle:hover,.handle.on{border-color:var(--tpp-accent);background:var(--tpp-accent)}
.handle:hover::after,.handle.on::after{border-color:var(--tpp-accent-ink)}
.addcol{position:absolute;right:-12px;top:50%;margin-top:-11px;width:22px;height:22px;border-radius:50%;border:1px solid var(--tpp-line-2);background:var(--tpp-paper);display:none;place-items:center;cursor:pointer;color:var(--tpp-muted);z-index:4}
.row.sel>.grid>.col:last-child>.cin>.addcol{display:grid}
.row.sel>.grid>.col:last-child>.cin>.handle{display:none}
.addcol:hover{color:var(--tpp-accent);border-color:var(--tpp-accent)}
.hidden-here{opacity:.42;background-image:repeating-linear-gradient(135deg,transparent 0 6px,var(--tpp-wire) 6px 7px)}
.hid-tag{display:inline-flex;align-items:center;gap:4px;font-size:11px;color:var(--tpp-muted);background:var(--tpp-paper);border:1px solid var(--tpp-line);border-radius:8px;padding:0 6px;position:absolute;left:8px;top:-9px;z-index:2;line-height:16px;font-style:normal}

/* elements as wireframes */
.it{position:relative;border-radius:5px;border:1px solid transparent;cursor:pointer;padding:6px;background:var(--tpp-paper)}
.it:hover{border-color:var(--tpp-line-2)}
.it.sel{border-color:var(--tpp-accent);box-shadow:0 0 0 1px var(--tpp-accent)}
.it.drag{opacity:.35}
.ilab{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--tpp-muted);margin-bottom:6px}
.ilab .t{flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.itools{display:none;gap:2px;margin:-3px -3px -3px 0}
.it:hover .itools,.it.sel .itools{display:flex}
.itools button{display:grid;place-items:center;width:22px;height:22px;border:0;border-radius:4px;background:none;color:var(--tpp-muted);cursor:pointer}
.itools button:hover{background:var(--tpp-surface);color:var(--tpp-ink)}
.itools button.danger:hover{color:var(--tpp-danger)}
.w{display:block;background:var(--tpp-wire);border-radius:3px}
.w-media{aspect-ratio:16/6;max-height:150px;width:100%;display:grid;place-items:center;color:var(--tpp-wire-2);background:linear-gradient(160deg,var(--tpp-wire),var(--tpp-wire-2))}
.w-media .i{color:var(--tpp-paper);opacity:.9}
.w-title{height:14px;width:72%;background:var(--tpp-wire-2);border-radius:3px}
.w-title+.w-title{width:46%;margin-top:6px}
.w-line{height:7px;margin-top:6px}.w-line:first-child{margin-top:0}
.w-pills{display:flex;gap:6px;flex-wrap:wrap}.w-pills span{height:16px;width:52px;border-radius:8px;background:var(--tpp-wire)}
.w-kv{display:grid;grid-template-columns:1fr 2fr;gap:5px 10px}.w-kv span{height:7px;background:var(--tpp-wire);border-radius:3px}.w-kv span:nth-child(odd){background:var(--tpp-wire-2)}
.w-author{display:flex;gap:10px;align-items:center}.w-author b{width:34px;height:34px;border-radius:50%;background:var(--tpp-wire-2);flex:none}.w-author div{flex:1}
.w-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}.w-cards span{aspect-ratio:4/3;background:var(--tpp-wire);border-radius:3px}
.w-btn{display:inline-block;width:110px;height:24px;border-radius:4px;background:var(--tpp-wire-2)}
.w-icons{display:flex;gap:6px;justify-content:flex-end}.w-icons span{width:22px;height:22px;border-radius:4px;background:var(--tpp-wire)}
.w-addon{border:1px dashed var(--tpp-wire-2);border-radius:4px;height:42px;display:grid;place-items:center;color:var(--tpp-faint);font-size:12px}
.it.meta{display:inline-flex;align-items:center;gap:6px;padding:4px 8px;font-size:12px;color:var(--tpp-muted);border:1px solid var(--tpp-line);border-radius:12px;background:var(--tpp-paper);align-self:flex-start;max-width:100%}
.it.meta .t{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.it.meta.sel{border-color:var(--tpp-accent);color:var(--tpp-accent)}
.it.meta .itools{margin:0 -4px 0 0}
.it.row-item{padding:0;border:0;background:none;cursor:default}
.nested{border:1px dashed var(--tpp-line-2);border-radius:5px;padding:30px 8px 8px}
.nested>.rhead{display:flex;top:-1px;border-radius:5px 0 5px 0;background:var(--tpp-wire-2);color:var(--tpp-ink)}
.nested.sel>.rhead,.nested:hover>.rhead{background:var(--tpp-row);color:var(--tpp-panel)}

/* empty canvas + drop indicator */
.empty{border:2px dashed var(--tpp-line-2);border-radius:8px;padding:36px 20px;text-align:center;color:var(--tpp-muted)}
.empty h3{margin:0 0 6px;font-size:16px;color:var(--tpp-ink)}
.empty p{margin:0 0 16px}
.empty .presets{max-width:360px;margin:0 auto}
.ind{position:absolute;pointer-events:none;background:var(--tpp-drop);border-radius:2px;z-index:20;display:none;box-shadow:0 0 0 2px color-mix(in srgb,var(--tpp-drop) 25%,transparent)}
.ind::before{content:attr(data-label);position:absolute;left:0;top:-20px;font-size:11px;white-space:nowrap;background:var(--tpp-drop);color:#fff;padding:1px 6px;border-radius:4px}
.ind.v::before{top:-22px;left:-4px}
.size-tip{position:fixed;z-index:30;pointer-events:none;background:var(--tpp-ink);color:var(--tpp-panel);font-size:12px;padding:3px 8px;border-radius:4px;display:none}

/* ---------- inspector ---------- */
.crumbs{display:flex;align-items:center;gap:2px;flex-wrap:wrap;padding:10px 12px;border-bottom:1px solid var(--tpp-line);font-size:12px;color:var(--tpp-muted)}
.crumbs button{border:0;background:none;padding:2px 4px;border-radius:4px;cursor:pointer;color:inherit;max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.crumbs button:hover{background:var(--tpp-surface);color:var(--tpp-ink)}
.crumbs button:last-child{color:var(--tpp-ink);font-weight:600}
.ihead{display:flex;align-items:center;gap:8px;padding:12px 12px 0}
.ihead h3{margin:0;font-size:15px;flex:1;display:flex;gap:8px;align-items:center}
.ihead h3 .i{color:var(--tpp-accent)}
.f{margin:0 0 14px}
.f>label,.f>.lbl{display:block;font-size:12px;font-weight:600;color:var(--tpp-muted);margin-bottom:6px}
.f .help{font-size:12px;color:var(--tpp-faint);margin-top:4px}
.in{width:100%;height:34px;border:1px solid var(--tpp-line);border-radius:6px;background:var(--tpp-panel);padding:0 10px;font-size:14px}
select.in{padding-right:4px}
.in:focus{border-color:var(--tpp-accent);outline:0;box-shadow:0 0 0 3px var(--tpp-accent-soft)}
.pair{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.wtable{display:grid;grid-template-columns:auto 1fr;gap:6px 8px;align-items:center}
.wtable .bpn{display:flex;align-items:center;gap:6px;font-size:12px;color:var(--tpp-muted);width:74px}
.wtable .bpn.cur{color:var(--tpp-accent);font-weight:600}
.wtable select.inh{color:var(--tpp-faint);font-style:italic}
.chips{display:flex;flex-wrap:wrap;gap:6px}
.chip{display:inline-flex;align-items:center;gap:6px;height:30px;padding:0 10px;border:1px solid var(--tpp-line);border-radius:15px;background:var(--tpp-panel);cursor:pointer;font-size:12px}
.chip[aria-pressed=true]{background:var(--tpp-accent-soft);border-color:var(--tpp-accent);color:var(--tpp-accent)}
.chip.off[aria-pressed=true]{background:color-mix(in srgb,var(--tpp-danger) 10%,transparent);border-color:var(--tpp-danger);color:var(--tpp-danger)}
.color{display:flex;gap:6px;align-items:center}
.color input[type=color]{width:34px;height:34px;padding:2px;border:1px solid var(--tpp-line);border-radius:6px;background:var(--tpp-panel);flex:none;cursor:pointer}
.sw{display:flex;align-items:center;justify-content:space-between;gap:8px}
.toggle{position:relative;width:38px;height:22px;border-radius:11px;background:var(--tpp-wire-2);border:0;cursor:pointer;flex:none}
.toggle::after{content:"";position:absolute;left:3px;top:3px;width:16px;height:16px;border-radius:50%;background:#fff;transition:transform .15s}
.toggle[aria-checked=true]{background:var(--tpp-accent)}.toggle[aria-checked=true]::after{transform:translateX(16px)}
.ipresets{display:grid;grid-template-columns:repeat(4,1fr);gap:6px}
.ipresets .preset{cursor:pointer;height:28px}
.ipresets .preset[aria-pressed=true]{border-color:var(--tpp-accent)}.ipresets .preset[aria-pressed=true] span{background:var(--tpp-accent);opacity:.7}
.sec{border-top:1px solid var(--tpp-line);margin:4px -12px 14px;padding:12px 12px 0}
.sec h5{margin:0 0 10px;font-size:13px}
.noinsp{padding:24px 16px;color:var(--tpp-muted);text-align:center}
.noinsp .i{margin:0 auto 10px;color:var(--tpp-faint)}
.noinsp h3{margin:0 0 6px;color:var(--tpp-ink);font-size:15px}
.keys{margin:16px 0 0;padding:0;list-style:none;text-align:left;font-size:12px}
.keys li{display:flex;justify-content:space-between;padding:6px 0;border-top:1px solid var(--tpp-line)}
kbd{font:11px/1 var(--tpp-font);border:1px solid var(--tpp-line-2);border-bottom-width:2px;border-radius:4px;padding:3px 5px;background:var(--tpp-surface)}
.iactions{display:flex;gap:6px;padding:12px;border-top:1px solid var(--tpp-line)}
.iactions .btn{flex:1;justify-content:center}

/* ---------- dialog + toast ---------- */
dialog{border:1px solid var(--tpp-line);border-radius:10px;padding:0;width:min(760px,92vw);background:var(--tpp-panel);color:var(--tpp-ink);box-shadow:0 20px 60px rgba(0,0,0,.25)}
dialog::backdrop{background:rgba(15,23,42,.45)}
.dh{display:flex;align-items:center;gap:8px;padding:12px 14px;border-bottom:1px solid var(--tpp-line)}
.dh h3{margin:0;font-size:15px;flex:1}
.db{padding:14px}
dialog textarea{width:100%;height:46vh;font:12px/1.5 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;border:1px solid var(--tpp-line);border-radius:6px;padding:10px;background:var(--tpp-surface);color:var(--tpp-ink);resize:vertical}
.df{display:flex;gap:8px;justify-content:flex-end;padding:0 14px 14px;align-items:center}
.df .msg{flex:1;font-size:12px;color:var(--tpp-danger)}
.toast{position:absolute;left:50%;bottom:16px;transform:translateX(-50%);background:var(--tpp-ink);color:var(--tpp-panel);border-radius:8px;padding:8px 8px 8px 14px;display:none;align-items:center;gap:12px;z-index:40;font-size:13px;box-shadow:0 8px 24px rgba(0,0,0,.2)}
.toast.on{display:flex}
.toast button{border:0;background:rgba(255,255,255,.14);color:inherit;border-radius:5px;padding:5px 10px;cursor:pointer;font-weight:600}
.banner{grid-column:1/-1;grid-row:1;display:flex;gap:10px;align-items:center;padding:8px 12px;background:var(--tpp-accent-soft);color:var(--tpp-ink);font-size:13px;border-bottom:1px solid var(--tpp-line)}
.banner .sp{flex:1}

/* ---------- narrow hosts ---------- */
.scrim{display:none}
@container (max-width: 1100px){
  .app{grid-template-columns:minmax(0,1fr) 290px}
  .lib{position:absolute;left:0;top:var(--barh,51px);bottom:0;width:280px;z-index:30;box-shadow:8px 0 24px rgba(0,0,0,.15);transform:translateX(-105%);transition:transform .2s}
  .app.lib-open .lib{transform:none}
  .drawer-btn{display:inline-flex}
  .bp-hint{display:none}
}
@container (max-width: 760px){
  .app{grid-template-columns:minmax(0,1fr)}
  .insp{position:absolute;right:0;top:var(--barh,51px);bottom:0;width:min(320px,92%);z-index:30;box-shadow:-8px 0 24px rgba(0,0,0,.15);transform:translateX(105%);transition:transform .2s}
  .app.insp-open .insp{transform:none}
  .seg button .px,.seg button .lb{display:none}
  .paper{padding:20px 14px;margin:20px 10px 30px}
}
@media (prefers-reduced-motion:reduce){*{transition:none!important;animation:none!important}}
`;
