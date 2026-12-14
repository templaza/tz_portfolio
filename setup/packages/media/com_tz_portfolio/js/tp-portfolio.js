/**
 * TZ Portfolio - masonry, filter and sort for card grids (no dependencies).
 *
 * Markup:
 *   <div data-tp-filter=".js-tp-portfolio">                  filter root, value = selector of the grid
 *     <ul class="tp-pills">
 *       <li class="tp-active" data-tp-filter-control=""><a href="#">All</a></li>
 *       <li data-tp-filter-control="[data-filter-tag~='3']"><a href="#">Design</a></li>
 *     </ul>
 *     <ul class="tp-pills">
 *       <li data-tp-sort="data-date" data-tp-order="desc"><a href="#">Date</a></li>
 *     </ul>
 *     <div class="js-tp-portfolio tp-grid tp-cols-2@m" data-tp-masonry="pack|next">…items…</div>
 *   </div>
 *
 * Events (bubbling, on the filter root): "tp:filter" after a control was used.
 * API: window.TZ_Portfolio.grid.init(root), .layout(grid), .filter(root)
 * Also: [data-tp-toggle="#id"] buttons show / hide their target (mod_tz_portfolio_categories).
 */
(function (window, document) {
    'use strict';

    var TZ_Portfolio = window.TZ_Portfolio = window.TZ_Portfolio || {};

    /* Masonry ------------------------------------------------------------ */

    function layout(grid) {
        if (!grid || !grid.classList.contains('tp-masonry--ready')) {
            return;
        }
        var style = window.getComputedStyle(grid);
        var gap = parseFloat(style.columnGap) || 0;
        // "next" puts item n in column n mod columns, like UIkit's masonry: next.
        // "pack" leaves the column to the grid, which picks the shortest one.
        var next = grid.getAttribute('data-tp-masonry') === 'next';
        var columns = next ? Math.max(1, style.gridTemplateColumns.split(' ').length) : 0;
        var items = Array.prototype.filter.call(grid.children, function (item) {
            return !item.hidden;
        });
        // Read every height before writing any span, so the grid is laid
        // out once and not once per item. offsetHeight ignores transforms,
        // so an item still running the tp-anim-in scale gets its real height.
        var heights = items.map(function (item) {
            return item.offsetHeight;
        });
        items.forEach(function (item, i) {
            item.style.gridRowEnd = 'span ' + Math.max(1, Math.ceil(heights[i] + gap));
            item.style.gridColumnStart = next ? String(i % columns + 1) : '';
        });
        // The last row has no gap below it
        grid.style.marginBottom = (-gap) + 'px';
    }

    function initMasonry(grid) {
        if (grid.tpMasonry) {
            return;
        }
        grid.tpMasonry = true;
        grid.classList.add('tp-masonry--ready');

        var frame = 0;
        var schedule = function () {
            if (!frame) {
                frame = window.requestAnimationFrame(function () {
                    frame = 0;
                    layout(grid);
                });
            }
        };

        if ('ResizeObserver' in window) {
            var observer = new ResizeObserver(schedule);
            observer.observe(grid);
            Array.prototype.forEach.call(grid.children, function (item) {
                observer.observe(item);
            });
            // Items added later (load more, infinite scroll)
            new MutationObserver(function (mutations) {
                mutations.forEach(function (m) {
                    Array.prototype.forEach.call(m.addedNodes, function (node) {
                        if (node.nodeType === 1) {
                            observer.observe(node);
                        }
                    });
                });
                schedule();
            }).observe(grid, {childList: true});
        } else {
            window.addEventListener('resize', schedule);
            window.addEventListener('load', schedule);
        }
        schedule();
    }

    /* Filter and sort ---------------------------------------------------- */

    function controls(root) {
        return {
            filter: root.querySelector('[data-tp-filter-control].tp-active'),
            sort: root.querySelector('[data-tp-sort].tp-active')
        };
    }

    function compare(attr, order) {
        var dir = order === 'desc' ? -1 : 1;
        return function (a, b) {
            var x = a.getAttribute(attr) || '', y = b.getAttribute(attr) || '';
            var nx = parseFloat(x), ny = parseFloat(y);
            var r = (!isNaN(nx) && !isNaN(ny) && String(nx) === x && String(ny) === y)
                ? nx - ny
                : x.localeCompare(y, undefined, {numeric: true, sensitivity: 'base'});
            return r * dir;
        };
    }

    function apply(root, animate) {
        var grid = root.querySelector(root.getAttribute('data-tp-filter') || '.js-tp-portfolio');
        if (!grid) {
            return;
        }
        var active = controls(root);
        var selector = active.filter ? active.filter.getAttribute('data-tp-filter-control') : '';
        var items = Array.prototype.slice.call(grid.children);

        items.forEach(function (item) {
            var show = true;
            if (selector) {
                try {
                    show = item.matches(selector);
                } catch (e) {
                    show = true;
                }
            }
            if (show && item.hidden && animate) {
                item.classList.remove('tp-anim-in');
                void item.offsetWidth;
                item.classList.add('tp-anim-in');
            }
            item.hidden = !show;
        });

        if (active.sort) {
            var sorted = items.slice().sort(compare(active.sort.getAttribute('data-tp-sort'),
                active.sort.getAttribute('data-tp-order')));
            var changed = sorted.some(function (item, i) { return item !== items[i]; });
            if (changed) {
                sorted.forEach(function (item) {
                    grid.appendChild(item);
                });
                // Our own moves are not "new items"
                if (root.tpObserver) {
                    root.tpObserver.takeRecords();
                }
            }
        }

        layout(grid);
    }

    function initFilter(root) {
        if (root.tpFilter) {
            return;
        }
        root.tpFilter = true;

        // Delegated: controls added later (load more) work too
        root.addEventListener('click', function (event) {
            var control = event.target.closest('[data-tp-filter-control], [data-tp-sort]');
            if (!control || !root.contains(control)) {
                return;
            }
            event.preventDefault();

            var attr = control.hasAttribute('data-tp-sort') ? 'data-tp-sort' : 'data-tp-filter-control';
            root.querySelectorAll('[' + attr + ']').forEach(function (el) {
                el.classList.toggle('tp-active', el === control);
                var link = el.querySelector('a, button');
                if (link) {
                    link.setAttribute('aria-pressed', el === control ? 'true' : 'false');
                }
            });

            apply(root, true);
            root.dispatchEvent(new CustomEvent('tp:filter', {bubbles: true, detail: {control: control}}));
        });

        // Keep the current filter on items added later
        var grid = root.querySelector(root.getAttribute('data-tp-filter') || '.js-tp-portfolio');
        if (grid) {
            root.tpObserver = new MutationObserver(function (mutations) {
                var added = mutations.some(function (m) {
                    return Array.prototype.some.call(m.addedNodes, function (n) {
                        return n.nodeType === 1;
                    });
                });
                if (added) {
                    apply(root, false);
                }
            });
            root.tpObserver.observe(grid, {childList: true});
        }

        if (root.querySelector('[data-tp-sort].tp-active')) {
            apply(root, false);
        }
    }

    function init(scope) {
        scope = scope || document;
        scope.querySelectorAll('.tp-grid[data-tp-masonry]').forEach(initMasonry);
        scope.querySelectorAll('[data-tp-filter]').forEach(initFilter);
    }

    /* Expand / collapse: <button data-tp-toggle="#target" aria-expanded="false"> ------ */

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-tp-toggle]');
        if (!button) {
            return;
        }
        var target = document.querySelector(button.getAttribute('data-tp-toggle'));
        if (!target) {
            return;
        }
        event.preventDefault();
        var open = target.hidden;
        target.hidden = !open;
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    TZ_Portfolio.grid = {init: init, layout: layout, filter: function (root) { apply(root, false); }};

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { init(document); });
    } else {
        init(document);
    }
})(window, document);
