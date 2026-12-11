import { createRow, createColumn, createElement, cloneNode, normalizeLayout } from './schema.js';

/**
 * Holds the layout tree, the selection and an undo history of snapshots.
 * Every mutating method records history (unless inside a transaction) and emits 'change'.
 */
export class Store extends EventTarget {
    constructor(layout) {
        super();
        this.layout = normalizeLayout(layout);
        this.selected = null;
        this.past = [];
        this.future = [];
        this._tx = null;
    }

    /* ---------- history ---------- */
    _snap() { return JSON.stringify(this.layout); }
    _record() {
        if (this._tx !== null) return;
        this.past.push(this._snap());
        if (this.past.length > 150) this.past.shift();
        this.future = [];
    }
    /** Group many mutations (e.g. a resize drag) into one undo step. */
    begin() { if (this._tx === null) { this._record(); this._tx = 1; } }
    end() {
        if (this._tx === null) return;
        this._tx = null;
        if (this.past.length && this.past[this.past.length - 1] === this._snap()) this.past.pop();
        this._emit('commit');
    }
    canUndo() { return this.past.length > 0; }
    canRedo() { return this.future.length > 0; }
    undo() { if (!this.past.length) return; this.future.push(this._snap()); this.layout = JSON.parse(this.past.pop()); this._fixSel(); this._emit('history'); }
    redo() { if (!this.future.length) return; this.past.push(this._snap()); this.layout = JSON.parse(this.future.pop()); this._fixSel(); this._emit('history'); }
    _fixSel() { if (this.selected && !this.find(this.selected)) this.selected = null; }
    _emit(reason, detail = {}) { this.dispatchEvent(new CustomEvent('change', { detail: { reason, ...detail } })); }

    replace(layout) { this._record(); this.layout = normalizeLayout(layout); this.selected = null; this._emit('replace'); }

    /* ---------- lookup ---------- */
    /** Returns { node, list, index, parent } where list is the array holding node. */
    find(id, nodes = this.layout.rows, parent = null) {
        for (let i = 0; i < nodes.length; i++) {
            const n = nodes[i];
            if (n.id === id) return { node: n, list: nodes, index: i, parent };
            const kids = n.columns || n.items;
            if (kids) { const r = this.find(id, kids, n); if (r) return r; }
        }
        return null;
    }
    /** Chain of ancestors from root to the node (inclusive). */
    path(id) {
        const out = [];
        const walk = (nodes) => {
            for (const n of nodes) {
                out.push(n);
                if (n.id === id) return true;
                const kids = n.columns || n.items;
                if (kids && walk(kids)) return true;
                out.pop();
            }
            return false;
        };
        walk(this.layout.rows);
        return out;
    }
    contains(ancestorId, id) { return this.path(id).some(n => n.id === ancestorId); }
    usedElements() {
        const set = new Map();
        const walk = nodes => nodes.forEach(n => {
            if (n.type === 'element') set.set(n.element, (set.get(n.element) || 0) + 1);
            (n.columns || n.items || []).forEach(k => walk([k]));
        });
        walk(this.layout.rows);
        return set;
    }

    /* ---------- selection ---------- */
    select(id) { if (this.selected === id) return; this.selected = id; this._emit('select'); }

    /* ---------- mutations ---------- */
    update(id, fn, { silent = false } = {}) {
        const f = this.find(id); if (!f) return;
        this._record(); fn(f.node); this._emit('update', { id, silent });
    }

    /** target: { list: 'rows' | columnId | rowId(for columns), index } */
    _targetList(t) {
        if (t.container === 'root') return this.layout.rows;
        const f = this.find(t.container); if (!f) return null;
        return f.node.type === 'row' ? f.node.columns : f.node.items;
    }

    insert(node, target, { select = true } = {}) {
        const list = this._targetList(target); if (!list) return;
        this._record();
        list.splice(Math.min(target.index, list.length), 0, node);
        if (select) this.selected = node.id;
        this._emit('insert', { id: node.id });
        return node;
    }

    addElement(element, target) {
        if (target.container === 'root') {
            const row = createRow('', ['1-1']);
            row.columns[0].items.push(createElement(element));
            this.insert(row, target, { select: false });
            this.select(row.columns[0].items[0].id);
            return;
        }
        this.insert(createElement(element), target);
    }

    addRow(widths, target, name = '') {
        const row = createRow(name, widths);
        if (target.container !== 'root') {
            const f = this.find(target.container);
            if (f?.node.type === 'row') {           // dropped on a row's column strip → add columns instead
                this._record();
                this._tx = 1;
                widths.forEach((w, i) => f.node.columns.splice(target.index + i, 0, createColumn(w)));
                this._tx = null;
                this._emit('insert');
                return;
            }
        }
        this.insert(row, target);
    }

    move(id, target) {
        const f = this.find(id); if (!f) return;
        if (target.container !== 'root' && this.contains(id, target.container)) return; // into itself
        const list = this._targetList(target); if (!list) return;
        let index = target.index;
        if (list === f.list && f.index < index) index--;
        if (list === f.list && f.index === index) return;
        this._record();
        f.list.splice(f.index, 1);
        // an element moved to root becomes its own row
        if (target.container === 'root' && f.node.type === 'element') {
            const row = createRow('', ['1-1']); row.columns[0].items.push(f.node);
            list.splice(index, 0, row);
        } else list.splice(index, 0, f.node);
        this.selected = id;
        this._emit('move', { id });
    }

    remove(id) {
        const f = this.find(id); if (!f) return null;
        this._record();
        f.list.splice(f.index, 1);
        if (this.selected && !this.find(this.selected)) this.selected = f.parent?.id || null;
        this._emit('remove', { node: f.node });
        return f.node;
    }

    duplicate(id) {
        const f = this.find(id); if (!f) return;
        const copy = cloneNode(f.node);
        if (copy.type === 'row' && copy.name) copy.name += ' (copy)';
        this._record();
        f.list.splice(f.index + 1, 0, copy);
        this.selected = copy.id;
        this._emit('insert', { id: copy.id });
    }

    nudge(id, dir) {
        const f = this.find(id); if (!f) return;
        const j = f.index + dir;
        if (j < 0 || j >= f.list.length) return;
        this._record();
        [f.list[f.index], f.list[j]] = [f.list[j], f.list[f.index]];
        this._emit('move', { id });
    }

    /** Apply a column preset to a row at a breakpoint, adding or merging columns as needed. */
    applyPreset(rowId, widths, bp) {
        const f = this.find(rowId); if (!f || f.node.type !== 'row') return;
        this._record();
        const cols = f.node.columns;
        while (cols.length < widths.length) cols.push(createColumn('1-1'));
        while (cols.length > widths.length) {
            const extra = cols.pop();
            cols[cols.length - 1].items.push(...extra.items);
        }
        cols.forEach((c, i) => { c.width[bp] = widths[i]; });
        this._emit('update', { id: rowId });
    }
}
