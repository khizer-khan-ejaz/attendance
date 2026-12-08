{{-- Shared styles + behaviour for every <x-emp-combo>. Included once in the layout. --}}
<style>
    .combo-panel{position:absolute;z-index:60;left:0;right:0;top:calc(100% + 4px);background:var(--surface-1);
        border:1px solid var(--border);border-radius:8px;max-height:260px;overflow:auto;box-shadow:var(--shadow-2);}
    .combo-opt{padding:8px 12px;font-size:13px;cursor:pointer;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .combo-opt:hover,.combo-opt.active{background:var(--brand-t);color:var(--brand-c);}
    .combo-opt[hidden]{display:none;}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.combo').forEach(function (combo) {
        if (combo.dataset.comboReady) return;   // guard against double-init
        combo.dataset.comboReady = '1';

        var input  = combo.querySelector('.combo-input');
        var hidden = combo.querySelector('input[type=hidden]');
        var panel  = combo.querySelector('.combo-panel');
        var opts   = Array.prototype.slice.call(panel.querySelectorAll('.combo-opt'));
        var form   = combo.closest('form');
        var lastLabel = input.value;

        function open()  { panel.hidden = false; }
        function close() { panel.hidden = true; }

        function filter(term) {
            term = term.trim().toLowerCase();
            opts.forEach(function (o) {
                o.hidden = term !== '' && o.getAttribute('data-value') !== '' && o.textContent.toLowerCase().indexOf(term) === -1;
            });
        }

        input.addEventListener('focus', function () { input.select(); filter(''); open(); });
        input.addEventListener('input', function () { filter(input.value); open(); });

        opts.forEach(function (o) {
            o.addEventListener('mousedown', function (e) {   // mousedown fires before blur
                e.preventDefault();
                hidden.value = o.getAttribute('data-value');
                input.value  = o.getAttribute('data-label');
                lastLabel    = input.value;
                close();
                // Filter combos apply on select; data-entry combos (data-no-submit) don't.
                if (form && !combo.dataset.noSubmit) form.submit();
            });
        });

        document.addEventListener('click', function (e) {
            if (!combo.contains(e.target)) { input.value = lastLabel; close(); }
        });
    });
});
</script>
