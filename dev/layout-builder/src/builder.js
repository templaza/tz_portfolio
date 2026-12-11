import { CSS } from './styles.js';
import { icon, hasIcon } from './icons.js';
import { Store } from './store.js';
import { normalizeCatalog, GROUPS, META_TYPES, ROW_PRESETS, DEFAULT_ELEMENTS } from './catalog.js';
import {
    BREAKPOINTS, BP_KEYS, FRACTIONS, FIXED_WIDTHS, SPECIAL_WIDTHS,
    effectiveWidth, fracValue, fracLabel, nearestFraction, createColumn, serialize,
} from './schema.js';

const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const GAPS = { '': 16, small: 8, medium: 24, large: 36, collapse: 0 };
const T = (key, en) => {
    const J = globalThis.Joomla;
    if (J?.Text?._) { const v = J.Text._('COM_TZ_PORTFOLIO_LB_' + key, en); if (v && v !== 'COM_TZ_PORTFOLIO_LB_' + key) return v; }
    return en;
};
const setPath = (obj, path, val) => { const k = path.split('.'); const last = k.pop(); k.reduce((o, p) => o[p], obj)[last] = val; };
const getPath = (obj, path) => path.split('.').reduce((o, p) => o?.[p], obj);
const isTyping = el => el && (el.tagName === 'TEXTAREA' || (el.tagName === 'INPUT' && !['checkbox', 'radio', 'color', 'button'].includes(el.type)));

export class TzpLayoutBuilder extends HTMLElement {
    static formAssociated = true;
    static get observedAttributes() { return ['value', 'elements']; }

    constructor() {
        super();
        this._internals = this.attachInternals ? this.attachInternals() : null;
        this.attachShadow({ mode: 'open' });
        this.bp = 'l';
        this.libTab = 'elements';
        this.query = '';
        this.drag = null;
        this.catalog = normalizeCatalog(null);
    }

    /* ================= lifecycle ================= */
    connectedCallback() {
        if (this.store) return;
        if (this.hasAttribute('elements')) this._readCatalog();
        let initial = this.getAttribute('value') || '';
        let error = null;
        try { this.store = new Store(initial); } catch (e) { error = e.message; this.store = new Store(''); }
        this.bp = this.getAttribute('breakpoint') || 'l';
        this.store.addEventListener('change', e => this._onChange(e.detail));
        this._mount();
        this._sync();
        if (error) this._toast(T('LOAD_ERROR', 'Could not read the saved layout: ') + error);
        this._watchTheme();
        this._keys = e => this._onKey(e);
        document.addEventListener('keydown', this._keys);
    }
    disconnectedCallback() { document.removeEventListener('keydown', this._keys); this._themeObs?.disconnect(); this._ro?.disconnect(); }
    attributeChangedCallback(name, _old, val) {
        if (!this.store) return;
        if (name === 'elements') { this._readCatalog(); this._renderLib(); this._renderCanvas(); }
        if (name === 'value' && val !== this.value) { try { this.store.replace(val); } catch (e) { this._toast(e.message); } }
    }
    _readCatalog() { try { this.catalog = normalizeCatalog(JSON.parse(this.getAttribute('elements'))); } catch { /* keep default */ } }

    /* ================= public API ================= */
    get layout() { return this.store?.layout; }
    set layout(v) { this.store ? this.store.replace(v) : this.setAttribute('value', typeof v === 'string' ? v : JSON.stringify(v)); }
    // Form-associated element API; Joomla's form validator reads element.form, .name and .type on every form control.
    get form() { return this._internals?.form ?? this.closest('form'); }
    get name() { return this.getAttribute('name') || ''; }
    get type() { return this.localName; }
    get validity() { return this._internals?.validity; }
    checkValidity() { return this._internals?.checkValidity?.() ?? true; }
    get value() { return this.store ? serialize(this.store.layout) : (this.getAttribute('value') || ''); }

    _sync() {
        const json = this.value;
        if (this._internals?.setFormValue) this._internals.setFormValue(json);
        else if (this.getAttribute('name')) {
            let input = this.querySelector('input[data-tpp]');
            if (!input) { input = document.createElement('input'); input.type = 'hidden'; input.dataset.tpp = ''; this.appendChild(input); }
            input.name = this.getAttribute('name'); input.value = json;
        }
    }

    /* ================= skeleton ================= */
    _mount() {
        const r = this.shadowRoot;
        r.innerHTML = `<style>${CSS}</style>
        <div class="app" part="app">
          ${this.store.layout.migratedFrom === 1 ? `<div class="banner" id="banner">${icon('check')}<span>${esc(T('MIGRATED', 'This layout was converted from the old format. Check it, then save to keep the new format.'))}</span><span class="sp"></span><button class="btn ghost icon" data-act="close-banner" aria-label="Dismiss">${icon('x')}</button></div>` : ''}
          <div class="bar" id="bar"></div>
          <aside class="side lib" id="lib" aria-label="${esc(T('LIBRARY', 'Elements and layers'))}"></aside>
          <main class="stage" id="stage"><div class="ind" id="ind"></div><div class="paper" id="paper"></div></main>
          <aside class="side insp" id="insp" aria-label="${esc(T('INSPECTOR', 'Settings'))}"></aside>
          <div class="toast" id="toast" role="status"><span></span></div>
        </div>
        <div class="size-tip" id="tip"></div>
        <dialog id="dlg"></dialog>`;
        this.$ = id => r.getElementById(id);
        r.addEventListener('click', e => this._onClick(e));
        r.addEventListener('dblclick', e => this._onDblClick(e));
        r.addEventListener('input', e => this._onInput(e));
        r.addEventListener('change', e => this._onInput(e, true));
        r.addEventListener('focusin', e => { if (isTyping(e.target) && e.target.dataset.f) this.store.begin(); });
        r.addEventListener('focusout', e => { if (isTyping(e.target) && e.target.dataset.f) this.store.end(); });
        r.addEventListener('dragstart', e => this._onDragStart(e));
        r.addEventListener('dragover', e => this._onDragOver(e));
        r.addEventListener('dragleave', e => { if (!e.relatedTarget || !this.shadowRoot.contains(e.relatedTarget)) this._hideInd(); });
        r.addEventListener('drop', e => this._onDrop(e));
        r.addEventListener('dragend', () => this._endDrag());
        r.addEventListener('pointerdown', e => this._onPointerDown(e));
        r.addEventListener('keydown', e => { if ((e.key === 'Enter' || e.key === ' ') && e.target.matches?.('[role=button]')) { e.preventDefault(); e.target.click(); } });
        this._ro = new ResizeObserver(() => { const b = this.$('bar'); b.parentElement.style.setProperty('--barh', b.offsetTop + b.offsetHeight + 'px'); });
        this._ro.observe(this.$('bar'));
        this._renderAll();
    }

    _renderAll() { this._renderBar(); this._renderLib(); this._renderCanvas(); this._renderInspector(); }

    _onChange({ reason, silent }) {
        this._sync();
        this.dispatchEvent(new CustomEvent('change', { bubbles: true, composed: true, detail: { layout: this.store.layout } }));
        if (reason === 'select') { this._renderCanvas(); this._renderLib(); this._renderInspector(); this._openInsp(); return; }
        if (reason === 'commit') return;
        this._renderBar();
        this._renderCanvas();
        this._renderLib();
        if (!silent) this._renderInspector();
    }

    _watchTheme() {
        const root = document.documentElement;
        const mq = matchMedia('(prefers-color-scheme: dark)');
        const apply = () => {
            const v = root.getAttribute('data-color-scheme') || root.getAttribute('data-bs-theme') || root.getAttribute('data-theme');
            const dark = v ? v === 'dark' : mq.matches;
            this.toggleAttribute('theme', true); this.setAttribute('theme', dark ? 'dark' : 'light');
        };
        apply();
        mq.addEventListener?.('change', apply);
        this._themeObs = new MutationObserver(apply);
        this._themeObs.observe(root, { attributes: true, attributeFilter: ['data-color-scheme', 'data-bs-theme', 'data-theme'] });
    }

    /* ================= helpers ================= */
    _el(value) {
        const base = String(value).split(':')[0];
        return this.catalog.find(e => e.value === value) || this.catalog.find(e => e.value === base)
            || DEFAULT_ELEMENTS.find(e => e.value === base) || { value, text: value, group: 'addon' };
    }
    _elLabel(value) {
        const e = this._el(value); const lay = String(value).split(':')[1];
        return e.text + (lay && e.value !== value ? ` · ${lay}` : '');
    }
    _elIcon(value) { const b = String(value).split(':')[0]; return hasIcon(b) ? b : 'addon'; }
    _bpInfo(k = this.bp) { return BREAKPOINTS.find(b => b.key === k); }
    _hiddenHere(node) { return !!node.settings?.hidden?.[this.bp]; }

    /* ================= top bar ================= */
    _renderBar() {
        const s = this.store; const b = this._bpInfo();
        this.$('bar').innerHTML = `
          <button class="btn drawer-btn" data-act="toggle-lib">${icon('blocks')}<span>${esc(T('ELEMENTS', 'Elements'))}</span></button>
          <button class="btn icon" data-act="undo" ${s.canUndo() ? '' : 'disabled'} title="${esc(T('UNDO', 'Undo'))} (Ctrl+Z)" aria-label="Undo">${icon('undo')}</button>
          <button class="btn icon" data-act="redo" ${s.canRedo() ? '' : 'disabled'} title="${esc(T('REDO', 'Redo'))} (Ctrl+Shift+Z)" aria-label="Redo">${icon('redo')}</button>
          <span class="sp"></span>
          <div class="seg" role="group" aria-label="${esc(T('BREAKPOINT', 'Screen size'))}">
            ${BREAKPOINTS.map(x => `<button data-act="bp" data-bp="${x.key}" aria-pressed="${x.key === this.bp}" title="${esc(x.label)} · ${x.min ? '≥' + x.min + 'px' : '<640px'}">${icon(x.icon)}<span class="lb">${x.short}</span></button>`).join('')}
          </div>
          <span class="bp-hint">${esc(T('EDITING', 'Widths apply from'))} <b>${b.min ? b.min + 'px' : '0px'}</b> ${esc(T('UP', 'up'))}</span>
          <span class="sp"></span>
          <button class="btn" data-act="json" title="${esc(T('JSON', 'View or paste layout JSON'))}">${icon('code')}<span>JSON</span></button>`;
    }

    /* ================= library ================= */
    _renderLib() {
        const lib = this.$('lib');
        const scrollTop = lib.querySelector('.scroll')?.scrollTop || 0;
        const tab = this.libTab;
        lib.innerHTML = `
          <div class="tabs" role="tablist">
            <button role="tab" data-act="lib-tab" data-tab="elements" aria-selected="${tab === 'elements'}">${icon('blocks')}${esc(T('ELEMENTS', 'Elements'))}</button>
            <button role="tab" data-act="lib-tab" data-tab="layers" aria-selected="${tab === 'layers'}">${icon('layers')}${esc(T('LAYERS', 'Layers'))}</button>
          </div>
          <div class="scroll">${tab === 'elements' ? this._libElements() : this._libLayers()}</div>`;
        lib.querySelector('.scroll').scrollTop = scrollTop;
        if (this._refocusSearch) { const i = lib.querySelector('input[data-search]'); i.focus(); i.setSelectionRange(i.value.length, i.value.length); this._refocusSearch = false; }
    }
    _libElements() {
        const used = this.store.usedElements();
        const q = this.query.trim().toLowerCase();
        const presets = ROW_PRESETS.map(p => `<div class="preset" draggable="true" data-preset="${p.key}" title="${esc(p.label)}" role="button" tabindex="0">${p.widths.map(w => `<span style="flex:${fracValue(w)}"></span>`).join('')}</div>`).join('');
        const groups = GROUPS.map(g => {
            const items = this.catalog.filter(e => e.group === g.key && (!q || e.text.toLowerCase().includes(q) || e.value.includes(q)));
            if (!items.length) return '';
            return `<div class="grp"><h4>${esc(T('GROUP_' + g.key.toUpperCase(), g.label))}</h4><div class="els">${items.map(e =>
                `<div role="button" tabindex="0" class="el ${used.has(e.value) ? 'used' : ''}" draggable="true" data-new="${esc(e.value)}" title="${esc(used.has(e.value) ? T('IN_USE', 'Already in the layout') + ' · ' : '')}${esc(T('DRAG_OR_CLICK', 'Drag onto the page, or click to add'))}">${icon(this._elIcon(e.value))}<span>${esc(e.text)}</span></div>`).join('')}</div></div>`;
        }).join('');
        return `
          <label class="search">${icon('search')}<input data-search type="search" placeholder="${esc(T('SEARCH', 'Search elements'))}" value="${esc(this.query)}" aria-label="Search elements"></label>
          ${q ? '' : `<div class="grp"><h4>${esc(T('ROWS', 'Rows'))}</h4><div class="presets">${presets}</div></div>`}
          ${groups || `<p class="legend">${esc(T('NO_MATCH', 'No element matches.'))}</p>`}
          <p class="legend"><i></i>${esc(T('USED_LEGEND', 'Already placed on the page'))}</p>`;
    }
    _libLayers() {
        const sel = this.store.selected;
        const li = n => {
            if (n.type === 'row') return `<li><button class="node ${this._hiddenHere(n) ? 'dim' : ''}" data-sel="${n.id}" aria-current="${sel === n.id}">${icon('row', 14)}<span class="t">${esc(n.name || T('ROW', 'Row'))}</span>${this._hiddenHere(n) ? icon('eyeOff', 13) : ''}</button><ul>${n.columns.map(li).join('')}</ul></li>`;
            if (n.type === 'column') {
                const w = effectiveWidth(n.width, this.bp);
                return `<li><button class="node ${this._hiddenHere(n) ? 'dim' : ''}" data-sel="${n.id}" aria-current="${sel === n.id}">${icon('column', 14)}<span class="t">${esc(T('COLUMN', 'Column'))}</span><span class="w">${fracLabel(w.value)}</span></button>${n.items.length ? `<ul>${n.items.map(li).join('')}</ul>` : ''}</li>`;
            }
            return `<li><button class="node ${this._hiddenHere(n) ? 'dim' : ''}" data-sel="${n.id}" aria-current="${sel === n.id}">${icon(this._elIcon(n.element), 14)}<span class="t">${esc(this._elLabel(n.element))}</span>${this._hiddenHere(n) ? icon('eyeOff', 13) : ''}</button></li>`;
        };
        const rows = this.store.layout.rows;
        return rows.length ? `<ul class="tree">${rows.map(li).join('')}</ul>` : `<p class="legend">${esc(T('EMPTY_LAYERS', 'Nothing on the page yet.'))}</p>`;
    }

    /* ================= canvas ================= */
    _renderCanvas() {
        const stage = this.$('stage'); const top = stage.scrollTop;
        const b = this._bpInfo();
        const rows = this.store.layout.rows;
        const paper = this.$('paper');
        paper.style.maxWidth = b.preview + 'px';
        paper.innerHTML = `<span class="paper-cap">${esc(b.label)} · ${b.preview}px ${esc(T('PREVIEW', 'preview'))}</span>
          <div class="rows" data-root>${rows.length ? rows.map(r => this._row(r)).join('') : this._empty()}</div>`;
        stage.scrollTop = top;
    }
    _empty() {
        return `<div class="empty"><h3>${esc(T('EMPTY_TITLE', 'Start your article layout'))}</h3>
          <p>${esc(T('EMPTY_TEXT', 'Pick a row to begin, or drag any element here.'))}</p>
          <div class="presets">${ROW_PRESETS.slice(0, 8).map(p => `<button class="preset" data-act="add-preset" data-preset="${p.key}" title="${esc(p.label)}">${p.widths.map(w => `<span style="flex:${fracValue(w)}"></span>`).join('')}</button>`).join('')}</div></div>`;
    }
    _row(r, nested = false) {
        const s = r.settings; const sel = this.store.selected === r.id;
        const styled = s.background || s.color;
        const style = `--gap:${GAPS[s.gap] ?? 16}px;${s.background ? `--row-bg:${esc(s.background)};` : ''}${s.color ? `--row-fg:${esc(s.color)};` : ''}`;
        const body = s.padding ? ` style="padding:${esc(s.padding)}"` : '';
        return `<section class="row ${nested ? 'nested' : ''} ${sel ? 'sel' : ''} ${styled ? 'styled' : ''} ${this._hiddenHere(r) ? 'hidden-here' : ''}" data-id="${r.id}" data-kind="row" style="${style}">
          <div class="rhead">
            <span class="grab" draggable="true" data-drag="${r.id}" title="${esc(T('DRAG_ROW', 'Drag to move row'))}">${icon('grip', 14)}</span>
            <span class="nm">${esc(r.name || T('ROW', 'Row'))}</span>
            <button data-act="add-col" title="${esc(T('ADD_COLUMN', 'Add column'))}" aria-label="Add column">${icon('plus', 14)}</button>
            <button data-act="dup" title="${esc(T('DUPLICATE', 'Duplicate'))}" aria-label="Duplicate">${icon('copy', 14)}</button>
            <button data-act="del" title="${esc(T('DELETE', 'Delete'))}" aria-label="Delete">${icon('trash', 14)}</button>
          </div>
          ${this._hiddenHere(r) ? `<span class="hid-tag">${icon('eyeOff', 12)}${esc(T('HIDDEN_ON', 'Hidden on'))} ${esc(this._bpInfo().label)}</span>` : ''}
          <div class="rbody"${body}><div class="grid ${s.align ? 'al-' + s.align : ''}" data-cols="${r.id}">${r.columns.map(c => this._col(c)).join('')}</div></div>
        </section>`;
    }
    _col(c) {
        const w = effectiveWidth(c.width, this.bp);
        const sel = this.store.selected === c.id;
        let style = '', cls = '';
        if (FRACTIONS.includes(w.value)) style = `width:${(fracValue(w.value) * 100).toFixed(4)}%`;
        else if (w.value === 'expand') cls = 'expand';
        else if (w.value === 'auto') style = 'width:auto;min-width:120px';
        else if (w.value in FIXED_WIDTHS) style = `width:${FIXED_WIDTHS[w.value]}px;max-width:100%`;
        const label = fracLabel(w.value) + (w.inherited && w.from ? ` · ${BREAKPOINTS.find(b => b.key === w.from).short}` : '');
        return `<div class="col ${cls} ${c.settings.flow === 'inline' ? 'inline' : ''} ${sel ? 'sel' : ''} ${this._hiddenHere(c) ? 'hidden-here' : ''}" data-id="${c.id}" data-kind="col" style="${style}">
          <div class="cin" data-items="${c.id}">
            <span class="cbadge ${w.inherited ? 'inh' : ''}" draggable="true" data-drag="${c.id}" title="${esc(w.inherited ? T('INHERITED', 'Width inherited from a smaller screen') : T('COL_WIDTH', 'Column width on this screen'))} · ${esc(T('DRAG_COL', 'drag to move'))}">${icon('grip', 11)}${esc(label)}</span>
            ${this._hiddenHere(c) ? `<span class="hid-tag">${icon('eyeOff', 12)}${esc(T('HIDDEN', 'Hidden'))}</span>` : ''}
            ${c.items.length ? c.items.map(it => it.type === 'row' ? this._row(it, true) : this._item(it)).join('') : `<div class="cempty">${esc(T('DROP_HERE', 'Drop elements here'))}</div>`}
            <span class="handle" data-handle="${c.id}" title="${esc(T('RESIZE', 'Drag to resize'))}"></span>
            <button class="addcol" data-act="add-col" title="${esc(T('ADD_COLUMN', 'Add column'))}" aria-label="Add column">${icon('plus', 12)}</button>
          </div>
        </div>`;
    }
    _item(it) {
        const sel = this.store.selected === it.id;
        const base = String(it.element).split(':')[0];
        const meta = META_TYPES.has(base);
        const tools = `<span class="itools"><button data-act="dup" title="${esc(T('DUPLICATE', 'Duplicate'))}" aria-label="Duplicate">${icon('copy', 13)}</button><button class="danger" data-act="del" title="${esc(T('DELETE', 'Delete'))}" aria-label="Delete">${icon('trash', 13)}</button></span>`;
        const hid = this._hiddenHere(it) ? 'hidden-here' : '';
        if (meta) return `<div class="it meta ${sel ? 'sel' : ''} ${hid}" data-id="${it.id}" data-kind="el" draggable="true">${icon(this._elIcon(it.element), 13)}<span class="t">${esc(this._elLabel(it.element))}</span>${this._hiddenHere(it) ? icon('eyeOff', 12) : ''}${tools}</div>`;
        return `<div class="it ${sel ? 'sel' : ''} ${hid}" data-id="${it.id}" data-kind="el" draggable="true">
          <div class="ilab">${icon(this._elIcon(it.element), 13)}<span class="t">${esc(this._elLabel(it.element))}</span>${this._hiddenHere(it) ? icon('eyeOff', 12) : ''}${tools}</div>
          ${this._wire(base)}</div>`;
    }
    _wire(type) {
        const lines = (n, last = 60) => Array.from({ length: n }, (_, i) => `<span class="w w-line" style="width:${i === n - 1 ? last : 100}%"></span>`).join('');
        switch (type) {
            case 'media': return `<div class="w w-media">${icon('media', 28)}</div>`;
            case 'title': return `<div class="w-title"></div><div class="w-title"></div>`;
            case 'introtext': return lines(3, 70);
            case 'fulltext': return lines(6, 45);
            case 'extrafields': return `<div class="w-kv">${'<span></span>'.repeat(6)}</div>`;
            case 'tags': return `<div class="w-pills"><span></span><span></span><span style="width:38px"></span></div>`;
            case 'related': return `<div class="w-cards"><span></span><span></span><span></span></div>`;
            case 'author_about': return `<div class="w-author"><b></b><div>${lines(2, 55)}</div></div>`;
            case 'project_link': return `<span class="w-btn"></span>`;
            case 'icons': return `<div class="w-icons"><span></span><span></span></div>`;
            default: return `<div class="w-addon">${esc(T('ADDON_OUTPUT', 'Add-on output'))}</div>`;
        }
    }

    /* ================= inspector ================= */
    _renderInspector() {
        const insp = this.$('insp');
        const id = this.store.selected;
        const f = id && this.store.find(id);
        if (!f) {
            insp.innerHTML = `<div class="scroll"><div class="noinsp">${icon('settings', 28)}<h3>${esc(T('NOTHING_SELECTED', 'Nothing selected'))}</h3>
              <p>${esc(T('SELECT_HINT', 'Click a row, column or element on the page to change its settings.'))}</p>
              <ul class="keys">
                <li><span>${esc(T('UNDO', 'Undo'))}</span><span><kbd>Ctrl</kbd> <kbd>Z</kbd></span></li>
                <li><span>${esc(T('REDO', 'Redo'))}</span><span><kbd>Ctrl</kbd> <kbd>Shift</kbd> <kbd>Z</kbd></span></li>
                <li><span>${esc(T('DUPLICATE', 'Duplicate'))}</span><span><kbd>Ctrl</kbd> <kbd>D</kbd></span></li>
                <li><span>${esc(T('MOVE_UPDOWN', 'Move up / down'))}</span><span><kbd>Alt</kbd> <kbd>↑</kbd> <kbd>↓</kbd></span></li>
                <li><span>${esc(T('DELETE', 'Delete'))}</span><span><kbd>Del</kbd></span></li>
                <li><span>${esc(T('SELECT_PARENT', 'Select parent'))}</span><span><kbd>Esc</kbd></span></li>
              </ul></div></div>`;
            return;
        }
        const n = f.node;
        const scrollTop = insp.querySelector('.scroll')?.scrollTop || 0;
        const crumbs = this.store.path(id).map(p => `<button data-sel="${p.id}">${esc(p.type === 'row' ? (p.name || T('ROW', 'Row')) : p.type === 'column' ? T('COLUMN', 'Column') : this._elLabel(p.element))}</button>`).join(icon('chevron', 12));
        const title = n.type === 'row' ? [icon('row'), T('ROW', 'Row')] : n.type === 'column' ? [icon('column'), T('COLUMN', 'Column')] : [icon(this._elIcon(n.element)), T('ELEMENT', 'Element')];
        const body = n.type === 'row' ? this._inspRow(n) : n.type === 'column' ? this._inspCol(n) : this._inspEl(n);
        insp.innerHTML = `
          <div class="crumbs">${crumbs}<span class="sp" style="flex:1"></span><button data-act="close-insp" aria-label="Close" title="Close">${icon('x', 14)}</button></div>
          <div class="ihead"><h3>${title[0]}${esc(title[1])}</h3></div>
          <div class="scroll" data-node="${n.id}">${body}</div>
          <div class="iactions">
            <button class="btn" data-act="dup" data-target="${n.id}">${icon('copy', 14)}${esc(T('DUPLICATE', 'Duplicate'))}</button>
            <button class="btn danger" data-act="del" data-target="${n.id}">${icon('trash', 14)}${esc(T('DELETE', 'Delete'))}</button>
          </div>`;
        insp.querySelector('.scroll').scrollTop = scrollTop;
    }
    _field(label, html, help = '') { return `<div class="f"><span class="lbl">${esc(label)}</span>${html}${help ? `<div class="help">${esc(help)}</div>` : ''}</div>`; }
    _text(n, path, ph = '') { return `<input class="in" data-f="${path}" value="${esc(getPath(n, path))}" placeholder="${esc(ph)}" spellcheck="false">`; }
    _select(n, path, opts) { const v = getPath(n, path); return `<select class="in" data-f="${path}">${opts.map(([k, l]) => `<option value="${esc(k)}" ${k === v ? 'selected' : ''}>${esc(l)}</option>`).join('')}</select>`; }
    _color(n, path) {
        const v = getPath(n, path) || '';
        const hex = /^#[0-9a-f]{6}$/i.test(v) ? v : '#ffffff';
        return `<div class="color"><input type="color" data-f="${path}" value="${hex}" aria-label="Pick colour"><input class="in" data-f="${path}" value="${esc(v)}" placeholder="${esc(T('NONE', 'None'))}" spellcheck="false"></div>`;
    }
    _visibility(n) {
        return this._field(T('HIDE_ON', 'Hide on'), `<div class="chips">${BREAKPOINTS.map(b => `<button class="chip off" data-hide="${b.key}" aria-pressed="${!!n.settings.hidden[b.key]}">${icon(b.icon, 14)}${b.short}</button>`).join('')}</div>`,
            T('HIDE_HELP', 'Pick the screen sizes where this should not show.'));
    }
    _inspRow(r) {
        const cur = r.columns.map(c => effectiveWidth(c.width, this.bp).value).join(',');
        const presets = ROW_PRESETS.map(p => `<button class="preset" data-act="row-preset" data-preset="${p.key}" aria-pressed="${p.widths.join(',') === cur}" title="${esc(p.label)}">${p.widths.map(w => `<span style="flex:${fracValue(w)}"></span>`).join('')}</button>`).join('');
        const s = r.settings;
        return `
          ${this._field(T('ROW_NAME', 'Name'), this._text(r, 'name', T('ROW_NAME_PH', 'e.g. Header')), T('ROW_NAME_HELP', 'Only shown here, and used for the row\'s default HTML id.'))}
          ${this._field(T('COLUMNS_ON', 'Columns on') + ' ' + this._bpInfo().label, `<div class="ipresets">${presets}</div>`)}
          <div class="sec"><h5>${esc(T('LAYOUT', 'Layout'))}</h5>
            <div class="pair">
              ${this._field(T('CONTAINER', 'Container'), this._select(r, 'settings.container', [['', T('NONE', 'None')], ['small', 'Small'], ['default', 'Default'], ['large', 'Large'], ['xlarge', 'X-Large'], ['expand', 'Full width']]))}
              ${this._field(T('GAP', 'Column gap'), this._select(r, 'settings.gap', [['', 'Default'], ['small', 'Small'], ['medium', 'Medium'], ['large', 'Large'], ['collapse', 'None']]))}
            </div>
            ${this._field(T('V_ALIGN', 'Vertical alignment'), `<div class="seg">${[['', 'Top'], ['middle', 'Middle'], ['bottom', 'Bottom']].map(([k, l]) => `<button data-set="settings.align" data-v="${k}" aria-pressed="${(s.align || '') === k}">${esc(l)}</button>`).join('')}</div>`)}
            <div class="f sw"><span class="lbl" style="margin:0">${esc(T('MATCH', 'Equal column height'))}</span><button class="toggle" role="switch" data-toggle="settings.match" aria-checked="${!!s.match}" aria-label="Equal column height"></button></div>
          </div>
          <div class="sec"><h5>${esc(T('VISIBILITY', 'Visibility'))}</h5>${this._visibility(r)}</div>
          <div class="sec"><h5>${esc(T('STYLE', 'Style'))}</h5>
            ${this._field(T('BACKGROUND', 'Background'), this._color(r, 'settings.background'))}
            ${this._field(T('TEXT_COLOR', 'Text colour'), this._color(r, 'settings.color'))}
            <div class="pair">
              ${this._field(T('LINK', 'Link'), this._color(r, 'settings.link'))}
              ${this._field(T('LINK_HOVER', 'Link hover'), this._color(r, 'settings.linkHover'))}
            </div>
            <div class="pair">
              ${this._field(T('MARGIN', 'Margin'), this._text(r, 'settings.margin', '0 0 20px'))}
              ${this._field(T('PADDING', 'Padding'), this._text(r, 'settings.padding', '20px'))}
            </div>
          </div>
          <div class="sec"><h5>${esc(T('ADVANCED', 'Advanced'))}</h5>
            ${this._field(T('HTML_ID', 'HTML id'), this._text(r, 'settings.htmlId', 'tp-portfolio-template-' + (r.name || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')))}
            ${this._field(T('CSS_CLASS', 'CSS class'), this._text(r, 'settings.class'))}
          </div>`;
    }
    _inspCol(c) {
        const opts = [
            ...FRACTIONS.slice().reverse().map(f => [f, fracLabel(f)]),
            ...SPECIAL_WIDTHS.map(f => [f, fracLabel(f) + (f === 'auto' ? ' (fit content)' : ' (fill space)')]),
            ...Object.keys(FIXED_WIDTHS).map(f => [f, `${fracLabel(f)} (${FIXED_WIDTHS[f]}px)`]),
        ];
        const rows = BREAKPOINTS.map((b, i) => {
            const own = c.width[b.key];
            const inh = i ? effectiveWidth(c.width, BP_KEYS[i - 1]).value : '1-1';
            return `<span class="bpn ${b.key === this.bp ? 'cur' : ''}">${icon(b.icon, 14)}${esc(b.short)}</span>
              <select class="in ${own ? '' : 'inh'}" data-f="width.${b.key}" aria-label="${esc(b.label)} width">
                <option value="">${esc(i ? T('SAME_AS', 'Same as') + ' ' + BREAKPOINTS[i - 1].short + ' (' + fracLabel(inh) + ')' : T('FULL_DEFAULT', 'Full (default)'))}</option>
                ${opts.map(([k, l]) => `<option value="${k}" ${own === k ? 'selected' : ''}>${esc(l)}</option>`).join('')}
              </select>`;
        }).join('');
        return `
          ${this._field(T('WIDTH', 'Width per screen size'), `<div class="wtable">${rows}</div>`, T('WIDTH_HELP', 'Smaller screens pass their width up. Tip: drag the column edge on the page.'))}
          ${this._field(T('FLOW', 'Arrange elements'), `<div class="seg">${[['stack', T('STACK', 'Stacked')], ['inline', T('INLINE', 'In a line')]].map(([k, l]) => `<button data-set="settings.flow" data-v="${k}" aria-pressed="${c.settings.flow === k}">${esc(l)}</button>`).join('')}</div>`, T('FLOW_HELP', 'In a line suits article info such as date, author and hits.'))}
          <div class="sec"><h5>${esc(T('VISIBILITY', 'Visibility'))}</h5>${this._visibility(c)}</div>
          <div class="sec"><h5>${esc(T('ADVANCED', 'Advanced'))}</h5>${this._field(T('CSS_CLASS', 'CSS class'), this._text(c, 'settings.class'))}
            <button class="btn" data-act="add-row-in" style="width:100%;justify-content:center">${icon('plus', 14)}${esc(T('ADD_INNER_ROW', 'Add inner row'))}</button></div>`;
    }
    _inspEl(e) {
        const base = String(e.element).split(':')[0];
        const isAddon = this._el(base).group === 'addon';
        const opts = GROUPS.map(g => {
            const items = this.catalog.filter(x => x.group === g.key);
            return items.length ? `<optgroup label="${esc(T('GROUP_' + g.key.toUpperCase(), g.label))}">${items.map(x => `<option value="${esc(x.value)}" ${x.value === base ? 'selected' : ''}>${esc(x.text)}</option>`).join('')}</optgroup>` : '';
        }).join('');
        return `
          ${this._field(T('ELEMENT_TYPE', 'Shows'), `<select class="in" data-elem>${opts}</select>`)}
          ${isAddon ? this._field(T('ADDON_LAYOUT', 'Add-on layout'), `<input class="in" data-addon-layout value="${esc(String(e.element).split(':')[1] || '')}" placeholder="default">`, T('ADDON_LAYOUT_HELP', 'Leave empty to use the add-on\'s default layout.')) : ''}
          <div class="sec"><h5>${esc(T('VISIBILITY', 'Visibility'))}</h5>${this._visibility(e)}</div>
          <div class="sec"><h5>${esc(T('ADVANCED', 'Advanced'))}</h5>${this._field(T('CSS_CLASS', 'CSS class'), this._text(e, 'settings.class'))}</div>`;
    }

    /* ================= events: click & input ================= */
    _onClick(e) {
        const t = e.target;
        const act = t.closest('[data-act]');
        const app = this.$('stage').closest('.app');
        if (act) return this._act(act.dataset.act, act, e);
        const sel = t.closest('[data-sel]');
        if (sel) { this.store.select(sel.dataset.sel); this._reveal(sel.dataset.sel); return; }
        const newEl = t.closest('[data-new]');
        if (newEl) return this._quickAdd(newEl.dataset.new);
        const preset = t.closest('.lib [data-preset]');
        if (preset) return this._quickAddRow(preset.dataset.preset);
        const hide = t.closest('[data-hide]');
        if (hide) { const k = hide.dataset.hide; return this.store.update(this.store.selected, n => { n.settings.hidden[k] = !n.settings.hidden[k]; }); }
        const set = t.closest('[data-set]');
        if (set) return this.store.update(this.store.selected, n => setPath(n, set.dataset.set, set.dataset.v));
        const tog = t.closest('[data-toggle]');
        if (tog) return this.store.update(this.store.selected, n => setPath(n, tog.dataset.toggle, !getPath(n, tog.dataset.toggle)));
        if (t.closest('#stage')) {
            app.classList.remove('lib-open');
            const node = t.closest('[data-id]');
            if (node) this.store.select(node.dataset.id);
            else if (!t.closest('.handle')) this.store.select(null);
        }
    }
    _onDblClick(e) {
        const row = e.target.closest('.rhead .nm');
        if (row) { this.store.select(row.closest('[data-id]').dataset.id); this._openInsp(); this.$('insp').querySelector('input[data-f=name]')?.focus(); }
    }
    _act(a, el, e) {
        const s = this.store;
        const id = el.dataset.target || el.closest('[data-id]')?.dataset.id || s.selected;
        switch (a) {
            case 'undo': return s.undo();
            case 'redo': return s.redo();
            case 'bp': this.bp = el.dataset.bp; this._renderAll(); return;
            case 'lib-tab': this.libTab = el.dataset.tab; return this._renderLib();
            case 'toggle-lib': return this.$('stage').closest('.app').classList.toggle('lib-open');
            case 'close-insp': this.$('stage').closest('.app').classList.remove('insp-open'); return;
            case 'close-banner': this.$('banner')?.remove(); return;
            case 'json': return this._openJson();
            case 'dup': e.stopPropagation(); return s.duplicate(id);
            case 'del': e.stopPropagation(); return this._delete(id);
            case 'add-preset': return this._quickAddRow(el.dataset.preset);
            case 'row-preset': return s.applyPreset(id, ROW_PRESETS.find(p => p.key === el.dataset.preset).widths, this.bp);
            case 'add-col': { e.stopPropagation(); const rowId = el.closest('[data-kind=row]')?.dataset.id || id; return this._addColumn(rowId); }
            case 'add-row-in': { const f = s.find(id); return s.addRow(['1-2', '1-2'], { container: id, index: f.node.items.length }, ''); }
        }
    }
    _onInput(e, isChange = false) {
        const t = e.target;
        if (t.matches('[data-search]')) { this.query = t.value; this._refocusSearch = true; return this._renderLib(); }
        const id = this.store.selected; if (!id) return;
        if (t.matches('[data-elem]') && isChange) {
            return this.store.update(id, n => { n.element = t.value; });
        }
        if (t.matches('[data-addon-layout]')) {
            if (!isChange) return;
            return this.store.update(id, n => { const b = String(n.element).split(':')[0]; n.element = t.value.trim() ? `${b}:${t.value.trim()}` : b; });
        }
        const path = t.dataset.f; if (!path) return;
        if (t.tagName === 'SELECT') { if (isChange) this.store.update(id, n => setPath(n, path, t.value)); return; }
        if (t.type === 'color') {
            this.store.begin();
            this.store.update(id, n => setPath(n, path, t.value), { silent: true });
            t.nextElementSibling.value = t.value;
            if (isChange) this.store.end();
            return;
        }
        if (!isChange) this.store.update(id, n => setPath(n, path, t.value), { silent: true });
    }

    _onKey(e) {
        if (!this.isConnected || !this.store) return;
        const inside = e.composedPath().includes(this);
        const active = this.shadowRoot.activeElement;
        if (!inside && document.activeElement !== document.body) return;
        if (this.$('dlg').open) return;
        const typing = isTyping(active) || active?.tagName === 'SELECT';
        const mod = e.ctrlKey || e.metaKey;
        const s = this.store;
        if (mod && e.key.toLowerCase() === 'z' && !typing) { e.preventDefault(); e.shiftKey ? s.redo() : s.undo(); return; }
        if (mod && e.key.toLowerCase() === 'y' && !typing) { e.preventDefault(); s.redo(); return; }
        if (typing || !s.selected) return;
        if (e.key === 'Delete' || e.key === 'Backspace') { e.preventDefault(); this._delete(s.selected); }
        else if (mod && e.key.toLowerCase() === 'd') { e.preventDefault(); s.duplicate(s.selected); }
        else if (e.altKey && (e.key === 'ArrowUp' || e.key === 'ArrowLeft')) { e.preventDefault(); s.nudge(s.selected, -1); }
        else if (e.altKey && (e.key === 'ArrowDown' || e.key === 'ArrowRight')) { e.preventDefault(); s.nudge(s.selected, 1); }
        else if (e.key === 'Escape') { const p = s.find(s.selected)?.parent; s.select(p ? p.id : null); }
    }

    /* ================= actions ================= */
    _delete(id) {
        const f = this.store.find(id); if (!f) return;
        const kind = f.node.type === 'row' ? T('ROW', 'Row') : f.node.type === 'column' ? T('COLUMN', 'Column') : this._elLabel(f.node.element);
        this.store.remove(id);
        this._toast(`${kind} ${T('DELETED', 'deleted')}`, true);
    }
    _addColumn(rowId) {
        const f = this.store.find(rowId); if (!f || f.node.type !== 'row') return;
        const cols = f.node.columns; const bp = this.bp;
        const n = cols.length + 1;
        const vals = cols.map(c => effectiveWidth(c.width, bp).value);
        const equal = vals.every(v => v === vals[0]) && FRACTIONS.includes(`1-${n}`);
        this.store.update(rowId, row => {
            const col = createColumn(vals[vals.length - 1] || '1-1');
            row.columns.push(col);
            if (equal && n > 1) row.columns.forEach(c => { c.width[bp] = `1-${n}`; });
        });
    }
    _target() {
        const s = this.store; const f = s.selected && s.find(s.selected);
        if (!f) return { container: 'root', index: s.layout.rows.length };
        if (f.node.type === 'column') return { container: f.node.id, index: f.node.items.length };
        if (f.node.type === 'element') return { container: f.parent.id, index: f.index + 1 };
        if (f.node.type === 'row') return f.parent ? { container: f.parent.id, index: f.index + 1 } : { container: 'root', index: f.index + 1 };
        return { container: 'root', index: s.layout.rows.length };
    }
    _quickAdd(value) { const t = this._target(); this.store.addElement(value, t); this._reveal(this.store.selected); this._flash(T('ADDED', 'Added') + ': ' + this._elLabel(value)); }
    _quickAddRow(key) {
        const p = ROW_PRESETS.find(x => x.key === key);
        const s = this.store; const f = s.selected && s.find(s.selected);
        const t = f?.node.type === 'row' && !f.parent ? { container: 'root', index: f.index + 1 } : { container: 'root', index: s.layout.rows.length };
        s.addRow(p.widths, t); this._reveal(s.selected);
    }
    _reveal(id) {
        requestAnimationFrame(() => this.shadowRoot.querySelector(`#stage [data-id="${id}"]`)?.scrollIntoView({ block: 'nearest', behavior: 'smooth' }));
    }
    _openInsp() { if (this.store.selected) this.$('stage').closest('.app').classList.add('insp-open'); }

    /* ================= drag & drop ================= */
    _onDragStart(e) {
        const t = e.target.closest?.('[draggable=true]') || e.target;
        if (t.dataset.new) this.drag = { mode: 'new-el', element: t.dataset.new };
        else if (t.dataset.preset) this.drag = { mode: 'new-row', widths: ROW_PRESETS.find(p => p.key === t.dataset.preset).widths };
        else if (t.dataset.drag) { const f = this.store.find(t.dataset.drag); this.drag = { mode: 'move', id: t.dataset.drag, kind: f.node.type }; }
        else if (t.dataset.kind === 'el') this.drag = { mode: 'move', id: t.dataset.id, kind: 'element' };
        else return;
        e.dataTransfer.effectAllowed = this.drag.mode === 'move' ? 'move' : 'copy';
        e.dataTransfer.setData('text/plain', 'tpp');
        if (this.drag.mode === 'move') {
            const node = this.shadowRoot.querySelector(`#stage [data-id="${this.drag.id}"]`);
            if (node) { e.dataTransfer.setDragImage(node, 16, 16); requestAnimationFrame(() => node.classList.add('drag')); }
        }
        if (this.drag.mode !== 'move') this.$('stage').closest('.app').classList.remove('lib-open');
    }
    _endDrag() {
        this.drag = null; this._hideInd();
        this.shadowRoot.querySelectorAll('.drag').forEach(n => n.classList.remove('drag'));
    }
    _onDragOver(e) {
        if (!this.drag) return;
        const d = this._dropAt(e);
        if (!d) { this._hideInd(); return; }
        e.preventDefault();
        e.dataTransfer.dropEffect = this.drag.mode === 'move' ? 'move' : 'copy';
        this._showInd(d);
        this._pending = d;
    }
    _onDrop(e) {
        if (!this.drag) return;
        e.preventDefault();
        const d = this._dropAt(e); const g = this.drag;
        this._endDrag();
        if (!d) return;
        const s = this.store;
        if (g.mode === 'new-el') s.addElement(g.element, d.target);
        else if (g.mode === 'new-row') s.addRow(g.widths, d.target);
        else s.move(g.id, d.target);
    }
    /** Work out where a drop would land. Returns { target:{container,index}, line:{x,y,w,h}, label }. */
    _dropAt(e) {
        const g = this.drag; const path = e.composedPath();
        const x = e.clientX, y = e.clientY;
        const kind = g.mode === 'new-el' ? 'element' : g.mode === 'new-row' ? 'row' : g.kind;
        const s = this.store;
        const isDragged = el => g.mode === 'move' && el.dataset.id === g.id;
        const inStage = path.includes(this.$('stage'));
        if (!inStage) return null;

        if (kind === 'column') {
            const grid = path.find(n => n.dataset?.cols);
            if (!grid) return null;
            const cols = [...grid.children].filter(c => !isDragged(c));
            let i = cols.findIndex(c => { const r = c.getBoundingClientRect(); return y < r.bottom && x < r.left + r.width / 2; });
            const ref = i === -1 ? cols[cols.length - 1] : cols[i];
            if (i === -1) i = cols.length;
            const r = ref ? ref.getBoundingClientRect() : grid.getBoundingClientRect();
            const realIndex = this._realIndex(grid.children, cols, i);
            const gap = parseFloat(getComputedStyle(grid.closest('.row')).getPropertyValue('--gap')) || 0;
            return { target: { container: grid.dataset.cols, index: realIndex }, line: { x: (i < cols.length ? r.left + gap / 2 : r.right) - 2, y: r.top, w: 4, h: r.height }, v: true, label: T('MOVE_COLUMN', 'Move column here') };
        }

        // Near the top/bottom edge of a row → insert next to that row.
        const rowEl = path.find(n => n.dataset?.kind === 'row');
        if (rowEl) {
            const r = rowEl.getBoundingClientRect();
            const edge = Math.min(14, r.height / 4);
            if (y - r.top < edge || r.bottom - y < edge || !path.some(n => n.dataset?.items && rowEl.contains(n))) {
                return this._siblingDrop(rowEl, y < r.top + r.height / 2, kind, g);
            }
        }
        // Inside a column → place among its items.
        const cin = path.find(n => n.dataset?.items);
        if (cin) {
            const colId = cin.dataset.items;
            if (g.mode === 'move' && (g.kind === 'row') && s.contains(g.id, colId)) return null;
            const inline = cin.parentElement.classList.contains('inline');
            const all = [...cin.children].filter(c => c.dataset?.id);
            const items = all.filter(c => !isDragged(c));
            let i = items.findIndex(c => {
                const r = c.getBoundingClientRect();
                return inline ? (y < r.top || (y < r.bottom && x < r.left + r.width / 2)) : y < r.top + r.height / 2;
            });
            if (i === -1) i = items.length;
            const cr = cin.getBoundingClientRect();
            let line;
            if (!items.length) line = { x: cr.left + 8, y: cr.top + cr.height / 2 - 2, w: cr.width - 16, h: 4 };
            else if (inline) {
                const ref = items[Math.min(i, items.length - 1)].getBoundingClientRect();
                line = { x: (i < items.length ? ref.left - 5 : ref.right + 3), y: ref.top - 2, w: 3, h: ref.height + 4 };
            } else {
                const ref = items[Math.min(i, items.length - 1)].getBoundingClientRect();
                line = { x: cr.left + 8, y: (i < items.length ? ref.top - 4 : ref.bottom + 1), w: cr.width - 16, h: 3 };
            }
            return { target: { container: colId, index: this._realIndex(all, items, i) }, line, v: inline && items.length, label: kind === 'row' ? T('INNER_ROW', 'Inner row') : T('INTO_COLUMN', 'Into this column') };
        }
        // Empty page or the gap between rows.
        const root = this.shadowRoot.querySelector('[data-root]');
        const rows = [...root.children].filter(c => c.dataset?.id && !isDragged(c));
        if (!rows.length) { const r = root.getBoundingClientRect(); return { target: { container: 'root', index: 0 }, line: { x: r.left, y: r.top + 2, w: r.width, h: 4 }, label: T('NEW_ROW', 'New row') }; }
        let i = rows.findIndex(c => { const r = c.getBoundingClientRect(); return y < r.top + r.height / 2; });
        const ref = rows[i === -1 ? rows.length - 1 : i];
        return this._siblingDrop(ref, i !== -1, kind, g);
    }
    _siblingDrop(rowEl, before, kind, g) {
        const s = this.store; const f = s.find(rowEl.dataset.id); if (!f) return null;
        const container = f.parent ? f.parent.id : 'root';
        if (g.mode === 'move' && container !== 'root' && s.contains(g.id, container)) return null;
        if (g.mode === 'move' && g.id === rowEl.dataset.id) return null;
        const r = rowEl.getBoundingClientRect();
        const index = before ? f.index : f.index + 1;
        const label = container === 'root' ? (kind === 'row' ? T('NEW_ROW', 'New row') : T('NEW_ROW_WITH', 'New row with this element')) : T('INNER_ROW', 'Inner row');
        return { target: { container, index }, line: { x: r.left, y: before ? r.top - 9 : r.bottom + 6, w: r.width, h: 4 }, label };
    }
    _realIndex(all, filtered, i) { return i >= filtered.length ? (filtered.length ? [...all].indexOf(filtered[filtered.length - 1]) + 1 : 0) : [...all].indexOf(filtered[i]); }
    _showInd(d) {
        const ind = this.$('ind'); const st = this.$('stage'); const sr = st.getBoundingClientRect();
        Object.assign(ind.style, { display: 'block', left: d.line.x - sr.left + st.scrollLeft + 'px', top: d.line.y - sr.top + st.scrollTop + 'px', width: d.line.w + 'px', height: d.line.h + 'px' });
        ind.dataset.label = d.label || ''; ind.classList.toggle('v', !!d.v);
    }
    _hideInd() { const i = this.$('ind'); if (i) i.style.display = 'none'; }

    /* ================= resize ================= */
    _onPointerDown(e) {
        const h = e.target.closest?.('[data-handle]'); if (!h || e.button !== 0) return;
        e.preventDefault(); e.stopPropagation();
        const colId = h.dataset.handle; const s = this.store; const bp = this.bp;
        const f = s.find(colId); const row = f.parent; const idx = f.index;
        const next = row.columns[idx + 1];
        const fr = c => fracValue(effectiveWidth(c.width, bp).value);
        const others = row.columns.filter((c, i) => i !== idx && i !== idx + 1).reduce((a, c) => a + (fr(c) || 0), 0);
        const startSum = row.columns.reduce((a, c) => a + (fr(c) || 0), 0);
        const keepSum = next && Math.abs(startSum - 1) < 0.02 && !isNaN(fr(next));
        const tip = this.$('tip'); const root = this.shadowRoot;
        s.begin(); s.select(colId);
        let last = effectiveWidth(f.node.width, bp).value;
        const mark = () => root.querySelector(`[data-handle="${colId}"]`)?.classList.add('on');
        mark();
        const move = ev => {
            const colEl = root.querySelector(`.col[data-id="${colId}"]`); if (!colEl) return;
            const gr = colEl.parentElement.getBoundingClientRect(); const cr = colEl.getBoundingClientRect();
            const w = nearestFraction(Math.max(0.1, Math.min(1, (ev.clientX - cr.left) / gr.width)));
            Object.assign(tip.style, { display: 'block', left: ev.clientX + 14 + 'px', top: ev.clientY + 14 + 'px' });
            tip.textContent = `${fracLabel(w)} · ${this._bpInfo().label}`;
            if (w === last) return;
            last = w;
            s.update(colId, c => { c.width[bp] = w; }, { silent: true });
            if (keepSum) {
                const rest = 1 - others - fracValue(w);
                const nf = FRACTIONS.find(x => Math.abs(fracValue(x) - rest) < 0.01);
                if (nf) s.update(next.id, c => { c.width[bp] = nf; }, { silent: true });
            }
            mark();
        };
        const fin = () => {
            window.removeEventListener('pointermove', move); window.removeEventListener('pointerup', fin); window.removeEventListener('pointercancel', fin);
            tip.style.display = 'none'; s.end(); this._renderInspector();
            root.querySelectorAll('.handle.on').forEach(x => x.classList.remove('on'));
        };
        window.addEventListener('pointermove', move); window.addEventListener('pointerup', fin); window.addEventListener('pointercancel', fin);
    }

    /* ================= dialog & toast ================= */
    _openJson() {
        const dlg = this.$('dlg');
        dlg.innerHTML = `<div class="dh"><h3>${esc(T('JSON_TITLE', 'Layout JSON'))}</h3><button class="btn ghost icon" data-dlg="close" aria-label="Close">${icon('x')}</button></div>
          <div class="db"><textarea spellcheck="false" aria-label="Layout JSON">${esc(JSON.stringify(JSON.parse(this.value), null, 2))}</textarea></div>
          <div class="df"><span class="msg"></span><span style="font-size:12px;color:var(--tpp-faint);margin-right:auto">${esc(T('JSON_HELP', 'Paste a layout in the old (v1) or new (v2) format.'))}</span>
            <button class="btn" data-dlg="copy">${icon('copy', 14)}${esc(T('COPY', 'Copy'))}</button>
            <button class="btn primary" data-dlg="apply">${esc(T('APPLY', 'Apply'))}</button></div>`;
        dlg.onclick = async ev => {
            const b = ev.target.closest('[data-dlg]'); if (!b) { if (ev.target === dlg) dlg.close(); return; }
            const ta = dlg.querySelector('textarea'); const msg = dlg.querySelector('.msg');
            if (b.dataset.dlg === 'close') dlg.close();
            if (b.dataset.dlg === 'copy') { try { await navigator.clipboard.writeText(ta.value); msg.style.color = 'var(--tpp-drop)'; msg.textContent = T('COPIED', 'Copied'); } catch { ta.select(); msg.textContent = T('COPY_FAIL', 'Press Ctrl+C to copy'); } }
            if (b.dataset.dlg === 'apply') { try { this.store.replace(ta.value); dlg.close(); this._toast(T('APPLIED', 'Layout replaced'), true); } catch (err) { msg.style.color = ''; msg.textContent = err.message; } }
        };
        dlg.showModal();
    }
    _toast(text, undo = false) {
        const t = this.$('toast');
        t.innerHTML = `<span>${esc(text)}</span>${undo ? `<button>${esc(T('UNDO', 'Undo'))}</button>` : ''}`;
        t.querySelector('button')?.addEventListener('click', () => { this.store.undo(); t.classList.remove('on'); });
        t.classList.add('on');
        clearTimeout(this._tt); this._tt = setTimeout(() => t.classList.remove('on'), 5000);
    }
    _flash(text) { this._toast(text, true); }
}

if (!customElements.get('tzp-layout-builder')) customElements.define('tzp-layout-builder', TzpLayoutBuilder);
