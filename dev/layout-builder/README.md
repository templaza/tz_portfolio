# Layout builder source

Source of `<tzp-layout-builder>`, the drag-and-drop article layout builder in
**Template Styles → Edit → Layout**. Plain JavaScript and Web Components, no framework.

```bash
cd dev/layout-builder
npm install
npm run build     # writes media/com_tz_portfolio/js/layout-builder(.min).js
```

This folder is not part of the install package (the manifest only ships `setup/` and `services/`).

| File | What it holds |
| --- | --- |
| `src/schema.js` | Layout schema v2, widths per breakpoint, and the v1 → v2 migration. Keep it in step with `LayoutBuilderHelper.php`. |
| `src/store.js` | Layout tree, selection and undo/redo history. |
| `src/builder.js` | The custom element: library, canvas, inspector, drag and drop, resizing. |
| `src/catalog.js` | Element groups and row presets. |
| `src/styles.js`, `src/icons.js` | Shadow DOM styles and the icon set. |

Strings go through `Joomla.Text._('COM_TZ_PORTFOLIO_LB_<KEY>')`; add new keys to
`languages/admin/en-GB/com_tz_portfolio.ini` (the view registers every `COM_TZ_PORTFOLIO_LB_*` key).

## Schema v2

```json
{ "version": 2, "rows": [ {
  "id": "r_…", "type": "row", "name": "Title",
  "settings": { "container": "", "gap": "", "align": "", "match": false, "htmlId": "", "class": "",
                "background": "", "color": "", "link": "", "linkHover": "", "margin": "", "padding": "",
                "hidden": { "xs": false, "s": false, "m": false, "l": false, "xl": false } },
  "columns": [ {
    "id": "c_…", "type": "column",
    "width": { "xs": "1-1", "s": "", "m": "", "l": "4-5", "xl": "" },
    "settings": { "flow": "stack", "class": "", "hidden": { … } },
    "items": [ { "id": "e_…", "type": "element", "element": "title", "settings": { "class": "", "hidden": { … } } } ]
  } ]
} ] }
```

Widths are UIkit widths (`1-1` … `5-6`, `auto`, `expand`, `small` … `2xlarge`), mobile first: an empty
breakpoint takes the value of the next smaller one. Items are elements or nested rows.
Old layouts (v1, a plain array) are converted when they are read, both here and in PHP.
