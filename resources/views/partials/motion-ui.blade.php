<style>
    @keyframes sicasti-stagger-enter {
        from { opacity: 0; translate: 0 8px; }
        to { opacity: 1; translate: 0 0; }
    }

    [data-motion-stagger-item].motion-stagger-entered {
        animation: sicasti-stagger-enter 220ms ease-out both;
    }

    dialog {
        opacity: 0;
        translate: 0 8px;
        scale: .98;
        transition: opacity 150ms ease-out, translate 150ms ease-out, scale 150ms ease-out, display 150ms allow-discrete, overlay 150ms allow-discrete;
        transition-behavior: allow-discrete;
    }
    dialog[open] {
        opacity: 1;
        translate: 0 0;
        scale: 1;
        transition-duration: 220ms, 220ms, 220ms, 220ms, 220ms;
    }
    dialog::backdrop {
        background-color: rgba(0, 0, 0, .55);
        transition: background-color 150ms ease-out, display 150ms allow-discrete, overlay 150ms allow-discrete;
        transition-behavior: allow-discrete;
    }
    dialog:not([open])::backdrop { background-color: transparent; }
    dialog[open]::backdrop {
        background-color: rgba(0, 0, 0, .55);
        transition-duration: 220ms, 220ms, 220ms;
    }

    @starting-style {
        dialog[open] { opacity: 0; translate: 0 8px; scale: .98; }
        dialog[open]::backdrop { background-color: transparent; }
    }

    @media (max-width: 860px) {
        dialog:not(.dash-dialog):not(.dash-dialog-lg) { translate: 0 20px; }
        dialog[open]:not(.dash-dialog):not(.dash-dialog-lg) { translate: 0 0; }
        @starting-style {
            dialog[open]:not(.dash-dialog):not(.dash-dialog-lg) { translate: 0 20px; }
        }
    }

    @media (prefers-reduced-motion: reduce) {
        [data-motion-stagger-item].motion-stagger-entered { animation: none !important; }
        dialog { opacity: 1; translate: none; scale: 1; transition: none !important; }
        dialog::backdrop { transition: none !important; }
    }
</style>

<script id="sicasti-motion-ui">
    (function () {
        var reducedMotion = window.matchMedia
            ? window.matchMedia('(prefers-reduced-motion: reduce)')
            : { matches: false };
        var rollTargets = '.auth-trust-chip strong, .kpi-angka, .metric-value, .viz-center-num, .viz-legend-val, [data-motion-roll]';
        var initializedRolls = new WeakSet();
        var activeRolls = new Set();
        var staggerObservers = new WeakMap();
        var staggerContainers = new Set();

        function formatNumber(value, template) {
            var digits = String(Math.round(value));
            var separator = template.match(/[.,]/);
            return separator ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, separator[0]) : digits;
        }

        function rollStatistic(element) {
            if (reducedMotion.matches || initializedRolls.has(element)) return;

            var originalText = element.textContent;
            var numberPattern = /\d{1,3}(?:[.,]\d{3})+|\d+/g;
            var matches = [];
            var match;

            while ((match = numberPattern.exec(originalText)) !== null) {
                matches.push({
                    start: match.index,
                    end: match.index + match[0].length,
                    template: match[0],
                    value: parseInt(match[0].replace(/[.,]/g, ''), 10),
                });
            }

            if (!matches.length) return;

            initializedRolls.add(element);
            if (!element.hasAttribute('aria-label')) {
                element.setAttribute('aria-label', originalText.trim());
            }

            var startedAt;
            var animation = { element: element, originalText: originalText, frame: null };
            activeRolls.add(animation);
            function render(timestamp) {
                if (reducedMotion.matches) {
                    element.textContent = originalText;
                    initializedRolls.delete(element);
                    activeRolls.delete(animation);
                    return;
                }
                if (startedAt === undefined) startedAt = timestamp;
                var progress = Math.min(1, (timestamp - startedAt) / 220);
                var rendered = '';
                var cursor = 0;

                matches.forEach(function (number) {
                    rendered += originalText.slice(cursor, number.start);
                    rendered += formatNumber(number.value * progress, number.template);
                    cursor = number.end;
                });
                rendered += originalText.slice(cursor);

                element.textContent = progress === 1 ? originalText : rendered;
                if (progress < 1) {
                    animation.frame = window.requestAnimationFrame(render);
                } else {
                    activeRolls.delete(animation);
                }
            }

            animation.frame = window.requestAnimationFrame(render);
        }

        function refreshStagger(container) {
            var index = 0;

            Array.prototype.forEach.call(container.children, function (item) {
                if (!item.hasAttribute('data-motion-stagger-item')) return;

                if (reducedMotion.matches || item.hidden || window.getComputedStyle(item).display === 'none') {
                    item.classList.remove('motion-stagger-entered');
                    item.style.removeProperty('animation-delay');
                    return;
                }

                item.style.animationDelay = (index * 40) + 'ms';
                index++;
                if (!item.classList.contains('motion-stagger-entered')) {
                    item.classList.add('motion-stagger-entered');
                }
            });
        }

        function watchStaggerContainer(container) {
            if (staggerObservers.has(container)) return;

            var observer = new MutationObserver(function () {
                refreshStagger(container);
            });
            observer.observe(container, {
                attributes: true,
                attributeFilter: ['hidden', 'style'],
                childList: true,
                subtree: true,
            });
            staggerObservers.set(container, observer);
            staggerContainers.add(container);
            refreshStagger(container);
        }

        function initializeMotion(root) {
            if (!root || (root.nodeType !== 1 && root.nodeType !== 9)) return;

            if (root.nodeType === 1 && root.matches('[data-motion-stagger]')) {
                watchStaggerContainer(root);
            }
            if (root.querySelectorAll) {
                root.querySelectorAll('[data-motion-stagger]').forEach(watchStaggerContainer);
            }

            if (root.nodeType === 1 && root.matches(rollTargets)) {
                rollStatistic(root);
            }
            if (root.querySelectorAll) {
                root.querySelectorAll(rollTargets).forEach(rollStatistic);
            }
        }

        initializeMotion(document);

        var contentObserver = new MutationObserver(function (records) {
            records.forEach(function (record) {
                record.addedNodes.forEach(initializeMotion);
            });
        });
        contentObserver.observe(document.body, { childList: true, subtree: true });

        function updateMotionPreference() {
            if (reducedMotion.matches) {
                activeRolls.forEach(function (animation) {
                    window.cancelAnimationFrame(animation.frame);
                    animation.element.textContent = animation.originalText;
                    initializedRolls.delete(animation.element);
                });
                activeRolls.clear();
            }
            staggerContainers.forEach(refreshStagger);
            initializeMotion(document);
        }
        if (reducedMotion.addEventListener) {
            reducedMotion.addEventListener('change', updateMotionPreference);
        } else if (reducedMotion.addListener) {
            reducedMotion.addListener(updateMotionPreference);
        }
    })();
</script>
