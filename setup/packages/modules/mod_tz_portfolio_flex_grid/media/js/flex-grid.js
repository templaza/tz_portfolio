/**
 * TZ Portfolio - Flex Grid module.
 *
 * Layouts (option "type"): grid (with the styles 1 to 5), vertical_masonry and horizontal_masonry.
 * The filter fades the items that do not match. The lightbox uses fancyBox of TZ Portfolio when it is loaded.
 */
(function (window, document) {
    'use strict';

    function items(container) {
        return Array.prototype.filter.call(container.children, function (el) {
            return el.classList.contains('tp-mod-flex-grid__item');
        });
    }

    function span(el, column, row) {
        if (!el) {
            return;
        }
        el.style.gridColumnEnd = column ? 'span ' + column : '';
        el.style.gridRowEnd = row ? 'span ' + row : '';
    }

    function columnSpan(el, column) {
        if (el) {
            el.style.gridColumnEnd = 'span ' + column;
        }
    }

    function show(el, visible) {
        if (el) {
            el.style.display = visible ? '' : 'none';
        }
    }

    function columnsOf(container, width) {
        var w = container.clientWidth;
        return (w - w % width) / width;
    }

    /* Grid styles: make some items bigger so the grid has no hole ------------------------------------ */

    var gridStyles = {
        // One big item (second) over the remaining columns
        2: function (container, width) {
            var list = items(container), count = list.length, cols = columnsOf(container, width), rows;
            span(list[1]);
            show(list[count - 1], true);
            if (count < 9 || cols < 4 || count - cols < 3) {
                return;
            }
            rows = (count - (cols + 1)) / 2;
            if (rows < Math.round(rows)) {
                rows = Math.round(rows) - 1;
                show(list[count - 1], false);
            } else {
                rows = Math.round(rows);
            }
            span(list[1], cols - 2, rows);
        },

        // Tall items on every other column
        3: function (container, width) {
            var list = items(container), count = list.length, cols = columnsOf(container, width);
            list.forEach(function (el) {
                el.style.gridRowEnd = '';
                show(el, true);
            });
            if (count < 6 || cols < 3) {
                return;
            }
            var tall = Math.round(cols / 2), rest = count - tall, restCols = cols - tall,
                extra = rest % restCols, rows = (rest - extra) / restCols, done = 0;
            if (rows === 1) {
                return;
            }
            list.forEach(function (el, i) {
                if (done < tall && i % 2 === 0) {
                    el.style.gridRowEnd = 'span ' + rows;
                    done++;
                }
                if (i >= count - extra) {
                    show(el, false);
                }
            });
        },

        4: function (container, width) {
            mosaic(container, width, false);
        },

        5: function (container, width) {
            mosaic(container, width, true);
        }
    };

    // Styles 4 and 5: one or two 2x2 items, the last items fill or are hidden. "first" = style 5.
    function mosaic(container, width, first) {
        var list = items(container), count = list.length, cols = columnsOf(container, width),
            big = first ? 0 : 1, rows = 2, bigs = 1, cells, left, over, i;

        list.forEach(function (el) {
            span(el);
            show(el, true);
        });
        if (count === 3 && cols === 2) {
            span(list[big], 1, 2);
        }
        if (count === 3 && cols === 3) {
            span(list[big], 2, 2);
        }
        if (count < 3 || cols < 3 || cols >= count) {
            return;
        }

        while ((count >= 6 || cols < 4) && (rows * cols <= count || rows * cols - count <= cols)) {
            rows++;
        }
        if (rows * cols >= 12 && count >= 6) {
            bigs = 2;
        }
        cells = rows * cols - 6 * bigs;
        left = count - 3 * bigs;
        over = left - cells;

        // Which items are big: [first big, second big]
        function place(second, tall) {
            var firstIndex = first ? 0 : (cols % 3 === 0 || count < 6 || (tall && cols === 7) ? 1 : 2);
            if (first && cols === 3) {
                second = 4;
            } else if (first) {
                second = (cols % 3 === 0 || count < 6 || (tall && cols === 7)) ? 2 : 3;
            }
            span(list[firstIndex], 2, 2);
            if (bigs === 2) {
                if (tall) {
                    span(list[second], 2, 2);
                } else {
                    columnSpan(list[second], 2);
                }
            }
        }

        if (count < 8 && 2 * left < cells) {
            rows = 2;
            while ((count >= 6 || cols < 4) && (rows * cols <= count || rows * cols < count + 4)) {
                rows++;
            }
            cells = bigs === 2 ? rows * cols - 10 : rows * cols - 6;
            over = left - cells;
            place(3, false);
        } else {
            if (cols > 6) {
                cells = rows * cols - (6 * bigs + 2 * (cols - 6));
                left = count - (3 * bigs + 2 * (cols - 6));
                if (2 * left < cells && rows > 2) {
                    rows--;
                    cells = rows * cols - (6 * bigs + 2 * (cols - 6));
                    left = count - (3 * bigs + 2 * (cols - 6));
                    over = left - cells;
                } else if (2 * left < cells) {
                    return;
                }
            }
            if (cols === 5) {
                left = count - (3 * bigs + 3);
                cells = rows * cols - (6 * bigs + 3);
            }
            while (left > cols && cells > cols) {
                left -= cols;
                cells -= cols;
            }
            place(3, true);
        }

        if (over < 0) {
            if (2 * left >= cells) {
                for (i = 1; i <= left && left + i <= cells; i++) {
                    columnSpan(list[count - i], 2);
                }
            } else if (left === -1 && cells === 0) {
                columnSpan(list[count - 1], 2);
            } else {
                for (i = 1; i <= left; i++) {
                    show(list[count - i], false);
                }
            }
        }
        for (i = 0; i < over; i++) {
            show(list[count - i - 1], false);
        }
    }

    /* Vertical masonry: items go down the columns in turn ----------------------------------------- */

    function verticalMasonry(root, container, columns) {
        var heights = new Array(columns).fill(0), c, br;

        items(container).forEach(function (el, i) {
            var column = i % columns, media = el.querySelector('.tp-mod-flex-grid__media'), img,
                cs = window.getComputedStyle(el);
            el.style.order = column;
            heights[column] += el.getBoundingClientRect().height + parseFloat(cs.marginTop) + parseFloat(cs.marginBottom);

            // The image covers the item
            if (media && (img = media.querySelector('img'))) {
                media.style.backgroundImage = 'url("' + (img.currentSrc || img.src) + '")';
                media.classList.add('tp-mod-flex-grid__media--cover');
            }
        });

        // Breaks force a new column after the items of each column
        for (c = 0; c < columns - 1; c++) {
            br = document.createElement('span');
            br.className = 'tp-mod-flex-grid__break';
            br.setAttribute('aria-hidden', 'true');
            br.style.order = c;
            container.appendChild(br);
        }

        function resize() {
            var cs = window.getComputedStyle(container),
                extra = parseFloat(cs.paddingTop) + parseFloat(cs.paddingBottom)
                    + parseFloat(cs.borderTopWidth) + parseFloat(cs.borderBottomWidth);
            container.style.height = window.innerWidth >= 992
                ? (Math.ceil(Math.max.apply(Math, heights) + extra) + 1) + 'px' : '';
        }
        resize();
        window.addEventListener('resize', resize);
    }

    /* Filter --------------------------------------------------------------------------------------- */

    function filter(root) {
        var buttons = root.querySelectorAll('.tp-mod-flex-grid__filter-button'),
            list = root.querySelectorAll('.tp-mod-flex-grid__item');

        Array.prototype.forEach.call(buttons, function (button) {
            button.addEventListener('click', function () {
                var value = button.getAttribute('data-value');
                Array.prototype.forEach.call(buttons, function (b) {
                    b.classList.toggle('tp-active', b === button);
                    b.setAttribute('aria-pressed', b === button ? 'true' : 'false');
                });
                Array.prototype.forEach.call(list, function (el) {
                    var groups = (el.getAttribute('data-filter') || '').split(',');
                    el.classList.toggle('tp-mod-flex-grid__item--faded', value !== '*' && groups.indexOf(value) === -1);
                });
            });
        });
    }

    /* Lightbox (fancyBox 3 of TZ Portfolio) --------------------------------------------------------- */

    function lightbox(root, buttons) {
        var gallery = [];

        Array.prototype.forEach.call(root.querySelectorAll('.tp-mod-flex-grid__media'), function (media) {
            var img = media.querySelector('img');
            if (img) {
                gallery.push({src: img.currentSrc || img.src, id: media.getAttribute('data-id'), opts: {thumb: img.src}});
            }
        });

        root.addEventListener('click', function (e) {
            var button = e.target.closest('.tp-mod-flex-grid__lightbox'), $ = window.jQuery, index = 0;
            if (!button || !$ || !$.fancybox || !gallery.length) {
                return;
            }
            e.preventDefault();
            gallery.forEach(function (entry, i) {
                if (entry.id === button.getAttribute('data-id')) {
                    index = i;
                }
            });
            $.fancybox.open(gallery, {
                loop: true,
                buttons: buttons,
                thumbs: {autoStart: window.innerWidth >= 768}
            }, index);
        });
    }

    function init(root) {
        var options = JSON.parse(root.getAttribute('data-tp-flex-grid') || '{}'),
            container = root.querySelector('.tp-mod-flex-grid__items');

        if (!container) {
            return;
        }

        filter(root);

        if (options.lightbox) {
            lightbox(root, options.lightbox);
        }

        if (options.type === 'vertical_masonry') {
            verticalMasonry(root, container, Math.max(1, options.columns || 3));
        } else if (options.type === 'grid' && gridStyles[options.style]) {
            var layout = function () { gridStyles[options.style](container, options.width || 400); }, timer;
            layout();
            window.addEventListener('resize', function () {
                window.clearTimeout(timer);
                timer = window.setTimeout(layout, 100);
            });
        }
    }

    function start() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-tp-flex-grid]'), function (root) {
            if (!root.tpFlexGrid) {
                root.tpFlexGrid = true;
                init(root);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})(window, document);
