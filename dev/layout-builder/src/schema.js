/**
 * TZ Portfolio – Article layout schema v2.
 *
 * layout  = { version: 2, rows: Row[] }
 * Row     = { id, type: 'row', name, settings: RowSettings, columns: Column[] }
 * Column  = { id, type: 'column', width: Widths, settings: ColumnSettings, items: (Element|Row)[] }
 * Element = { id, type: 'element', element: 'title' | 'addon[:layout]', settings: ElementSettings }
 *
 * Widths are UIkit widths per breakpoint (mobile first, '' = inherit from the smaller one):
 *   { xs, s, m, l, xl } with values '1-1' … '5-6', 'auto', 'expand', 'small' … '2xlarge'.
 * Visibility is stored as hidden flags per breakpoint: { xs, s, m, l, xl }.
 */

export const SCHEMA_VERSION = 2;

export const BREAKPOINTS = [
    { key: 'xs', label: 'Mobile', short: 'XS', min: 0, preview: 390, icon: 'phone' },
    { key: 's', label: 'Small', short: 'S', min: 640, preview: 720, icon: 'tablet' },
    { key: 'm', label: 'Medium', short: 'M', min: 960, preview: 1024, icon: 'tabletH' },
    { key: 'l', label: 'Large', short: 'L', min: 1200, preview: 1280, icon: 'laptop' },
    { key: 'xl', label: 'X-Large', short: 'XL', min: 1600, preview: 1600, icon: 'desktop' },
];
export const BP_KEYS = BREAKPOINTS.map(b => b.key);

/** Fractions UIkit supports, ordered by size. */
export const FRACTIONS = ['1-6', '1-5', '1-4', '1-3', '2-5', '1-2', '3-5', '2-3', '3-4', '4-5', '5-6', '1-1'];
export const FIXED_WIDTHS = { small: 150, medium: 300, large: 450, xlarge: 600, '2xlarge': 750 };
export const SPECIAL_WIDTHS = ['auto', 'expand'];

export const fracValue = f => {
    const [a, b] = String(f).split('-').map(Number);
    return b ? a / b : NaN;
};
export const fracLabel = f => {
    if (FRACTIONS.includes(f)) return f === '1-1' ? 'Full' : f.replace('-', '/');
    if (f === 'auto') return 'Auto';
    if (f === 'expand') return 'Fill';
    if (f in FIXED_WIDTHS) return f === '2xlarge' ? '2XL' : f[0].toUpperCase() + f.slice(1);
    return f;
};
export const nearestFraction = v => FRACTIONS.reduce((best, f) =>
    Math.abs(fracValue(f) - v) < Math.abs(fracValue(best) - v) ? f : best, FRACTIONS[0]);

/** Bootstrap 12-col → UIkit fraction (same table as UIkitHelper::$mapCol). */
const BOOT_TO_UK = { 1: '1-6', 2: '1-5', 3: '1-4', 4: '1-3', 5: '2-5', 6: '1-2', 7: '3-5', 8: '2-3', 9: '3-4', 10: '4-5', 11: '5-6', 12: '1-1' };

/** Width that applies at a breakpoint, walking down to smaller ones. */
export function effectiveWidth(widths, bp) {
    const i = BP_KEYS.indexOf(bp);
    for (let k = i; k >= 0; k--) {
        const v = widths?.[BP_KEYS[k]];
        if (v) return { value: v, from: BP_KEYS[k], inherited: k !== i };
    }
    return { value: '1-1', from: null, inherited: true };
}

export const emptyHidden = () => ({ xs: false, s: false, m: false, l: false, xl: false });
export const emptyWidths = () => ({ xs: '', s: '', m: '', l: '', xl: '' });

let seq = 0;
export const uid = p => p + '_' + Date.now().toString(36).slice(-4) + (seq++).toString(36) + Math.random().toString(36).slice(2, 5);

export function createRow(name = '', widths = ['1-1']) {
    return {
        id: uid('r'), type: 'row', name,
        settings: {
            container: '', gap: '', align: '', match: false,
            htmlId: '', class: '',
            background: '', color: '', link: '', linkHover: '', margin: '', padding: '',
            hidden: emptyHidden(),
        },
        columns: widths.map(w => createColumn(w)),
    };
}

/** A width given for a new column applies from the Medium breakpoint up; phones stack. */
export function createColumn(w = '1-1', items = []) {
    const width = emptyWidths();
    if (w && w !== '1-1') width.m = w; else width.xs = '1-1';
    return { id: uid('c'), type: 'column', width, settings: { flow: 'stack', class: '', hidden: emptyHidden() }, items };
}

export function createElement(element) {
    return { id: uid('e'), type: 'element', element, settings: { class: '', hidden: emptyHidden() } };
}

/** Fresh ids for a copied subtree. */
export function cloneNode(node) {
    const copy = JSON.parse(JSON.stringify(node));
    const walk = n => {
        n.id = uid(n.type[0]);
        (n.columns || []).forEach(walk);
        (n.items || []).forEach(walk);
    };
    walk(copy);
    return copy;
}

/* ------------------------------------------------------------------ */
/* Migration v1 → v2                                                   */
/* ------------------------------------------------------------------ */

const V1_BP = { xs: 'xs', sm: 's', md: 'm', lg: 'l', xl: 'xl' };

const isTransparent = c => !c || /^rgba\(\s*\d+\s*,\s*\d+\s*,\s*\d+\s*,\s*0\s*\)$/i.test(String(c).trim());

/** Turn v1 "hidden-xs visible-lg …" tokens into hidden flags; unknown tokens stay as classes. */
function parseVisibility(str) {
    const hidden = emptyHidden();
    const rest = [];
    const visible = [];
    String(str || '').split(/\s+/).filter(Boolean).forEach(tok => {
        let m;
        if ((m = tok.match(/^hidden-(xs|sm|md|lg|xl)$/))) hidden[V1_BP[m[1]]] = true;
        else if ((m = tok.match(/^visible-(xs|sm|md|lg|xl)$/))) visible.push(V1_BP[m[1]]);
        else rest.push(tok);
    });
    if (visible.includes('l')) visible.push('xl'); // v1 "lg" meant "lg and up"
    if (visible.length) BP_KEYS.forEach(k => { if (!visible.includes(k)) hidden[k] = true; });
    // v1 "lg" meant "lg and up": carry a hidden lg on to xl.
    if (hidden.l && !visible.length) hidden.xl = true;
    return { hidden, classes: rest.join(' ') };
}

const mapWidth = v => {
    if (v === '' || v === null || v === undefined) return '';
    return BOOT_TO_UK[v] || String(v);
};

function migrateRowV1(r) {
    const row = createRow(r.name || '', []);
    const vis = parseVisibility(r.responsive);
    const container = { container: 'default', 'container-fluid': 'expand' }[r.containertype] || '';
    Object.assign(row.settings, {
        container,
        class: [r.class, vis.classes].filter(Boolean).join(' ').trim(),
        hidden: vis.hidden,
        background: isTransparent(r.backgroundcolor) ? '' : r.backgroundcolor,
        color: isTransparent(r.textcolor) ? '' : r.textcolor,
        link: isTransparent(r.linkcolor) ? '' : r.linkcolor,
        linkHover: isTransparent(r.linkhovercolor) ? '' : r.linkhovercolor,
        margin: r.margin || '',
        padding: r.padding || '',
    });
    row.columns = mergeStackedColumns((r.children || []).map(migrateColumnV1));
    return row;
}

function migrateColumnV1(c) {
    const col = createColumn('', []);
    col.width = {
        xs: mapWidth(c['col-xs']), s: mapWidth(c['col-sm']),
        m: mapWidth(c['col-md']), l: mapWidth(c['col-lg']), xl: mapWidth(c['col-xl']),
    };
    const vis = parseVisibility(c.responsiveclass);
    // UIkit has no offsets; v1 printed them as plain classes, so keep them as classes.
    const offsets = ['xs', 'sm', 'md', 'lg']
        .filter(k => c[`col-${k}-offset`])
        .map(k => `offset-${k}-${c[`col-${k}-offset`]}`);
    col.settings.class = [c.customclass, vis.classes, ...offsets].filter(Boolean).join(' ').trim();
    col.settings.hidden = vis.hidden;
    if (c.type && c.type !== 'none') col.items.push(createElement(c.type));
    (c.children || []).forEach(child => col.items.push(migrateRowV1(child)));
    return col;
}

/**
 * v1 needed one full-width column per element to stack them (e.g. date, author, hits…).
 * Consecutive columns like that become one column holding the elements in order.
 */
function mergeStackedColumns(cols) {
    const plain = c => BP_KEYS.every(k => !c.width[k] || c.width[k] === '1-1')
        && !c.settings.class && BP_KEYS.every(k => !c.settings.hidden[k])
        && c.items.every(i => i.type === 'element');
    const out = [];
    cols.forEach(c => {
        const prev = out[out.length - 1];
        if (prev && plain(prev) && plain(c)) prev.items.push(...c.items);
        else out.push(c);
    });
    out.forEach(c => { if (plain(c)) c.width = { ...emptyWidths(), xs: '1-1' }; });
    return out;
}

/** Accept v1 (array), v2 (object) or JSON strings of either. */
export function normalizeLayout(input) {
    let data = input;
    if (typeof data === 'string') {
        try { data = data.trim() ? JSON.parse(data) : null; } catch (e) { throw new Error('Not valid JSON: ' + e.message); }
    }
    if (!data) return { version: SCHEMA_VERSION, rows: [] };
    if (Array.isArray(data)) return { version: SCHEMA_VERSION, rows: data.map(migrateRowV1), migratedFrom: 1 };
    if (data.version === SCHEMA_VERSION && Array.isArray(data.rows)) return data;
    throw new Error('Unknown layout format');
}

/** Serialise without editor-only keys. */
export function serialize(layout) {
    const { migratedFrom, ...rest } = layout;
    return JSON.stringify(rest);
}
