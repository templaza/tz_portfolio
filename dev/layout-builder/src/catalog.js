/**
 * Element catalog. In Joomla the list comes from AddonHelper::getContentTypes()
 * (passed to the element as JSON); this is the fallback used when nothing is given.
 */
export const DEFAULT_ELEMENTS = [
    { value: 'media', text: 'Media', group: 'content' },
    { value: 'title', text: 'Title', group: 'content' },
    { value: 'introtext', text: 'Intro text', group: 'content' },
    { value: 'fulltext', text: 'Full text', group: 'content' },
    { value: 'extrafields', text: 'Extra fields', group: 'content' },
    { value: 'tags', text: 'Tags', group: 'content' },
    { value: 'project_link', text: 'Project link', group: 'content' },
    { value: 'icons', text: 'Icons (print, email)', group: 'content' },
    { value: 'author_about', text: 'About the author', group: 'content' },
    { value: 'related', text: 'Related articles', group: 'content' },
    { value: 'created_date', text: 'Created date', group: 'meta' },
    { value: 'published_date', text: 'Published date', group: 'meta' },
    { value: 'modified_date', text: 'Modified date', group: 'meta' },
    { value: 'author', text: 'Author', group: 'meta' },
    { value: 'category', text: 'Category', group: 'meta' },
    { value: 'parent_category', text: 'Parent category', group: 'meta' },
    { value: 'hits', text: 'Hits', group: 'meta' },
];

export const GROUPS = [
    { key: 'content', label: 'Content' },
    { key: 'meta', label: 'Article info' },
    { key: 'addon', label: 'Add-ons' },
];

export const META_TYPES = new Set(['created_date', 'published_date', 'modified_date', 'author', 'category', 'parent_category', 'hits', 'vote']);

/** Normalise the list the PHP side sends ({value,text} objects, maybe nested arrays). */
export function normalizeCatalog(list) {
    if (!Array.isArray(list) || !list.length) return DEFAULT_ELEMENTS;
    const known = new Map(DEFAULT_ELEMENTS.map(e => [e.value, e]));
    const out = [];
    list.flat(2).forEach(e => {
        if (!e || !e.value || e.value === 'none') return;
        const base = known.get(e.value);
        out.push({ value: e.value, text: e.text || base?.text || e.value, group: e.group || base?.group || 'addon' });
    });
    return out;
}

export const ROW_PRESETS = [
    { key: '1', label: '1 column', widths: ['1-1'] },
    { key: '2', label: '2 columns', widths: ['1-2', '1-2'] },
    { key: '3', label: '3 columns', widths: ['1-3', '1-3', '1-3'] },
    { key: '4', label: '4 columns', widths: ['1-4', '1-4', '1-4', '1-4'] },
    { key: '2-1', label: '2/3 + 1/3', widths: ['2-3', '1-3'] },
    { key: '1-2', label: '1/3 + 2/3', widths: ['1-3', '2-3'] },
    { key: '3-1', label: '3/4 + 1/4', widths: ['3-4', '1-4'] },
    { key: '1-1-2', label: '1/4 + 1/4 + 1/2', widths: ['1-4', '1-4', '1-2'] },
];
