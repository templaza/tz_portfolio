(function ($, window) {
    "use strict";
    // Component tours are available on request only; never open on page load.
    // "steps" can be an array, or a function returning an array. A function is evaluated lazily
    // when the tour is opened, so steps can target elements rendered later (e.g. by AJAX).
    window.tppIntroGuide = function (view, steps, stripped, token) {
        if (typeof introJs === "undefined" || !steps) {
            return;
        }
        var guide = null;

        var buildGuide = function () {
            var tourSteps = typeof steps === "function" ? steps() : steps;

            if (!tourSteps || !tourSteps.length) {
                return null;
            }

            var instance = introJs();
            instance.addSteps(tourSteps);
            instance.onbeforechange(function () {
                $(this._targetElement).addClass("tpp-intro-guide__loaded");
            });
            instance.onbeforeexit(function () {
                $(this._targetElement).removeClass("tpp-intro-guide__loaded");
            });
            instance.onexit(function () {
                $(this._targetElement).removeClass("tpp-intro-guide__loaded");
            });
            return instance;
        };

        if (typeof steps !== "function") {
            guide = buildGuide();
        }

        $("#toolbar-support").show().off("click.tppIntroGuide").on("click.tppIntroGuide", function (event) {
            event.preventDefault();
            var current = typeof steps === "function" ? buildGuide() : guide;
            if (current) {
                current.start();
            }
        });
        return guide;
    };
})(jQuery, window);
