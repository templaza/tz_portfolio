/**
 * TZ Portfolio - Carousel module (no dependencies).
 *
 * <div class="tp-mod-carousel" data-tp-carousel='{"items":1,"responsive":[[992,3],[0,1]],...}'>
 *   <div class="tp-mod-carousel__track"><div class="tp-mod-carousel__item">...</div>...</div>
 *   <div class="tp-mod-carousel__nav"><button class="tp-mod-carousel__prev"></button><button class="tp-mod-carousel__next"></button></div>
 *   <div class="tp-mod-carousel__dots"></div>
 * </div>
 *
 * The track is a native scroll container with scroll snapping: touch scrolling works without script,
 * the script adds the buttons, dots, autoplay and mouse drag.
 */
(function (window, document) {
    'use strict';

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function Carousel(root) {
        this.root = root;
        this.track = root.querySelector('.tp-mod-carousel__track');
        this.items = Array.prototype.slice.call(this.track.children);
        this.options = Object.assign({
            items: 1, responsive: [], margin: 0, stagePadding: 0, loop: false, autoplay: false, timeout: 5000,
            hoverPause: false, nav: true, dots: true, slideBy: 1, center: false, autoWidth: false, autoHeight: false,
            mouseDrag: true, touchDrag: true, speed: 250, rtl: false
        }, JSON.parse(root.getAttribute('data-tp-carousel') || '{}'));
        this.text = JSON.parse(root.getAttribute('data-tp-carousel-text') || '{}');
        this.index = 0;
        this.timer = null;
        this.paused = false;

        if (reduceMotion) {
            this.options.speed = 0;
        }

        this.setup();
    }

    Carousel.prototype.setup = function () {
        var self = this, o = this.options;

        this.root.style.setProperty('--tp-carousel-gap', o.margin + 'px');
        this.root.style.setProperty('--tp-carousel-padding', o.stagePadding + 'px');
        this.root.classList.toggle('tp-mod-carousel--center', !!o.center);
        this.root.classList.toggle('tp-mod-carousel--auto-width', !!o.autoWidth);
        this.root.classList.toggle('tp-mod-carousel--auto-height', !!o.autoHeight);
        this.root.classList.toggle('tp-mod-carousel--no-touch', !o.touchDrag);

        this.prev = this.root.querySelector('.tp-mod-carousel__prev');
        this.next = this.root.querySelector('.tp-mod-carousel__next');
        this.dots = this.root.querySelector('.tp-mod-carousel__dots');

        if (this.prev) {
            this.prev.addEventListener('click', function () { self.go(self.index - o.slideBy, true); });
        }
        if (this.next) {
            this.next.addEventListener('click', function () { self.go(self.index + o.slideBy, true); });
        }

        this.track.addEventListener('keydown', function (e) {
            var back = o.rtl ? 'ArrowRight' : 'ArrowLeft', forward = o.rtl ? 'ArrowLeft' : 'ArrowRight';
            if (e.key === back || e.key === forward) {
                e.preventDefault();
                self.go(self.index + (e.key === forward ? o.slideBy : -o.slideBy), true);
            }
        });

        var scrollTimer;
        this.track.addEventListener('scroll', function () {
            window.clearTimeout(scrollTimer);
            scrollTimer = window.setTimeout(function () {
                if (!self.animating) {
                    self.index = self.nearest();
                    self.update();
                }
            }, 80);
        }, {passive: true});

        if (o.mouseDrag) {
            this.setupDrag();
        }

        if (o.autoplay) {
            if (o.hoverPause) {
                this.root.addEventListener('mouseenter', function () { self.paused = true; });
                this.root.addEventListener('mouseleave', function () { self.paused = false; });
            }
            this.root.addEventListener('focusin', function () { self.paused = true; });
            this.root.addEventListener('focusout', function () { self.paused = false; });
            this.timer = window.setInterval(function () {
                if (!self.paused && !document.hidden) {
                    self.go(self.index + o.slideBy, false);
                }
            }, o.timeout);
        }

        var resizeTimer;
        window.addEventListener('resize', function () {
            window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(function () { self.layout(); }, 100);
        });

        this.layout();
        this.root.classList.add('tp-mod-carousel--ready');
    };

    /** Items per screen from the "responsive" option (widest screen first) */
    Carousel.prototype.perView = function () {
        var width = window.innerWidth, rows = this.options.responsive, i;
        for (i = 0; i < rows.length; i++) {
            if (width >= rows[i][0]) {
                return Math.max(1, rows[i][1]);
            }
        }
        return Math.max(1, this.options.items);
    };

    Carousel.prototype.layout = function () {
        this.view = this.options.autoWidth ? 1 : Math.min(this.perView(), this.items.length);
        this.root.style.setProperty('--tp-carousel-items', this.view);
        this.max = this.options.center ? this.items.length - 1 : Math.max(0, this.items.length - this.view);
        this.buildDots();
        this.go(Math.min(this.index, this.max), false, true);
    };

    Carousel.prototype.buildDots = function () {
        var self = this, o = this.options, pages, i, dot;
        if (!this.dots) {
            return;
        }
        pages = Math.ceil(this.max / o.slideBy) + 1;
        this.dots.innerHTML = '';
        this.dots.hidden = pages < 2;
        for (i = 0; i < pages; i++) {
            dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'tp-mod-carousel__dot';
            dot.setAttribute('aria-label', (this.text.goto || '%s').replace('%s', i + 1));
            dot.addEventListener('click', (function (page) {
                return function () { self.go(Math.min(page * o.slideBy, self.max), true); };
            })(i));
            this.dots.appendChild(dot);
        }
    };

    /** Distance (px, scroll direction) from the aligned position of the track to the item */
    Carousel.prototype.offset = function (item) {
        var t = this.track.getBoundingClientRect(), r = item.getBoundingClientRect(), pad = this.options.stagePadding;
        if (this.options.center) {
            return (r.left + r.width / 2) - (t.left + t.width / 2);
        }
        return this.options.rtl ? (r.right - (t.right - pad)) : (r.left - (t.left + pad));
    };

    Carousel.prototype.nearest = function () {
        var best = 0, min = Infinity, self = this;
        this.items.forEach(function (item, i) {
            var d = Math.abs(self.offset(item));
            if (d < min) {
                min = d;
                best = i;
            }
        });
        return Math.min(best, this.max);
    };

    Carousel.prototype.go = function (index, user, instant) {
        var o = this.options;

        if (index > this.max) {
            index = o.loop || !user ? 0 : this.max;
        } else if (index < 0) {
            index = o.loop ? this.max : 0;
        }
        this.index = index;

        var item = this.items[index];
        if (item) {
            // The browser stops at the end of the track when the last items cannot reach its start
            this.scrollBy(this.offset(item), instant ? 0 : o.speed, this.track.scrollLeft);
        }
        this.update();
    };

    Carousel.prototype.scrollBy = function (delta, duration, start) {
        var track = this.track, self = this, begin = null;

        if (!delta) {
            return;
        }
        if (!duration) {
            track.style.scrollSnapType = 'none';
            track.scrollLeft = start + delta;
            track.style.scrollSnapType = '';
            return;
        }

        this.animating = true;
        track.style.scrollSnapType = 'none';
        track.style.scrollBehavior = 'auto';

        function step(now) {
            if (begin === null) {
                begin = now;
            }
            var p = Math.min(1, (now - begin) / duration);
            // easeInOutQuad
            var eased = p < 0.5 ? 2 * p * p : 1 - Math.pow(-2 * p + 2, 2) / 2;
            track.scrollLeft = start + delta * eased;
            if (p < 1) {
                window.requestAnimationFrame(step);
            } else {
                track.style.scrollSnapType = '';
                track.style.scrollBehavior = '';
                self.animating = false;
            }
        }
        window.requestAnimationFrame(step);
    };

    Carousel.prototype.update = function () {
        var o = this.options, self = this;

        if (this.prev) {
            this.prev.disabled = !o.loop && this.index <= 0;
        }
        if (this.next) {
            this.next.disabled = !o.loop && this.index >= this.max;
        }
        if (this.dots) {
            var page = Math.min(Math.ceil(this.index / o.slideBy), this.dots.children.length - 1);
            Array.prototype.forEach.call(this.dots.children, function (dot, i) {
                dot.classList.toggle('tp-active', i === page);
                dot.setAttribute('aria-current', i === page ? 'true' : 'false');
            });
        }
        if (o.autoHeight) {
            var height = 0;
            this.items.forEach(function (item, i) {
                if (i >= self.index && i < self.index + self.view) {
                    height = Math.max(height, item.offsetHeight);
                }
            });
            if (height) {
                this.track.style.height = height + 'px';
            }
        }
    };

    Carousel.prototype.setupDrag = function () {
        var self = this, track = this.track, down = false, moved = false, startX = 0, startScroll = 0;

        track.addEventListener('pointerdown', function (e) {
            if (e.pointerType !== 'mouse' || e.button !== 0) {
                return;
            }
            down = true;
            moved = false;
            startX = e.clientX;
            startScroll = track.scrollLeft;
            track.style.scrollSnapType = 'none';
        });
        track.addEventListener('pointermove', function (e) {
            if (!down) {
                return;
            }
            var dx = e.clientX - startX;
            if (Math.abs(dx) > 5) {
                moved = true;
                track.classList.add('tp-mod-carousel__track--dragging');
            }
            track.scrollLeft = startScroll - dx;
        });
        function end() {
            if (!down) {
                return;
            }
            down = false;
            track.classList.remove('tp-mod-carousel__track--dragging');
            track.style.scrollSnapType = '';
            if (moved) {
                self.go(self.nearest(), true);
            }
        }
        track.addEventListener('pointerup', end);
        track.addEventListener('pointerleave', end);
        // A drag does not open the link under the mouse
        track.addEventListener('click', function (e) {
            if (moved) {
                e.preventDefault();
                e.stopPropagation();
                moved = false;
            }
        }, true);
        track.addEventListener('dragstart', function (e) { e.preventDefault(); });
    };

    function init(context) {
        Array.prototype.forEach.call((context || document).querySelectorAll('[data-tp-carousel]'), function (root) {
            if (!root.tpCarousel) {
                root.tpCarousel = new Carousel(root);
            }
        });
    }

    window.TZ_Portfolio = window.TZ_Portfolio || {};
    window.TZ_Portfolio.carousel = {init: init};

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { init(); });
    } else {
        init();
    }
})(window, document);
