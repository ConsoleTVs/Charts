{{--
    Livewire integration script: runs the chart scripts of charts that a Livewire
    response inserts into an already loaded page.

    Variables: none.
    Output: one <script> that registers, once per page (`window.chartsLivewire`),
    a Livewire 4 `morph.added` hook. The browser does not execute a <script>
    that a DOM morph inserts, so a chart that first appears in a later response
    (an `@if` that becomes true) would stay an empty element. The hook finds the
    `[data-charts]` wrappers of the <x-charts::chart> component in the inserted
    element and replaces each of their scripts with a fresh copy, which does run.
    Re-running a chart script is safe by design (see `charts::init`).
    The hook is registered right away when Livewire is already loaded, else on
    its `livewire:init` event. The package adds this view before `</body>` of
    every full-page response that contains a Livewire component (the way
    Livewire injects its own assets, `Support\LivewireHookInjector`, switch:
    `charts.livewire.inject`), and `<x-charts::chart>` includes it too, so a
    chart that is the FIRST one on the page and arrives late works. Including it
    yourself (`@include('charts::livewire')`) is optional and harmless: the
    guard keeps one registration, and the injector skips a page that has it.
--}}
<script>
    (function () {
        if (window.chartsLivewire) {
            return;
        }
        window.chartsLivewire = true;
        function run(root) {
            var wrappers = root.matches('[data-charts]') ? [root] : [];
            wrappers = wrappers.concat([].slice.call(root.querySelectorAll('[data-charts]')));
            wrappers.forEach(function (wrapper) {
                [].forEach.call(wrapper.querySelectorAll('script'), function (original) {
                    var copy = document.createElement('script');
                    [].forEach.call(original.attributes, function (attribute) {
                        copy.setAttribute(attribute.name, attribute.value);
                    });
                    copy.text = original.textContent;
                    original.replaceWith(copy);
                });
            });
        }
        function register() {
            Livewire.hook('morph.added', function (payload) {
                run(payload.el);
            });
        }
        if (window.Livewire) {
            register();
        } else {
            document.addEventListener('livewire:init', register);
        }
    })();
</script>
