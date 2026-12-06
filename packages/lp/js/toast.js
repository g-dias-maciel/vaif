/* VAIF toast notifications — replaces browser alert() across the LP. */
(function () {
    if (window.vaifToast) return;

    var stack = null;

    function ensureStack() {
        if (stack && document.body.contains(stack)) return stack;

        stack = document.createElement('div');
        stack.className = 'vaif-toast-stack';
        stack.setAttribute('aria-live', 'polite');
        stack.setAttribute('aria-atomic', 'false');
        document.body.appendChild(stack);

        return stack;
    }

    function dismiss(toast) {
        toast.classList.remove('is-visible');
        window.setTimeout(function () {
            toast.remove();
        }, 220);
    }

    window.vaifToast = function (message, type) {
        var tone = type === 'error' || type === 'success' ? type : 'info';
        var toast = document.createElement('div');
        toast.className = 'vaif-toast vaif-toast--' + tone;
        toast.setAttribute('role', tone === 'error' ? 'alert' : 'status');

        var text = document.createElement('span');
        text.className = 'vaif-toast__text';
        text.textContent = message;

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'vaif-toast__close';
        close.setAttribute('aria-label', 'Fechar');
        close.textContent = '\u00d7';
        close.addEventListener('click', function () {
            dismiss(toast);
        });

        toast.appendChild(text);
        toast.appendChild(close);
        ensureStack().appendChild(toast);

        window.requestAnimationFrame(function () {
            toast.classList.add('is-visible');
        });

        window.setTimeout(function () {
            dismiss(toast);
        }, tone === 'error' ? 6500 : 4500);
    };

    var style = document.createElement('style');
    style.textContent = [
        '.vaif-toast-stack{position:fixed;top:18px;right:18px;z-index:2147483000;display:flex;flex-direction:column;gap:10px;align-items:flex-end;max-width:min(92vw,420px);pointer-events:none}',
        '.vaif-toast{pointer-events:auto;display:flex;align-items:flex-start;gap:12px;width:100%;padding:14px 14px 14px 16px;border-radius:12px;background:#121212;color:#f2ede4;border:1px solid #222;border-left-width:3px;box-shadow:0 14px 34px rgba(0,0,0,.5);font-family:Montserrat,sans-serif;font-size:.86rem;line-height:1.45;opacity:0;transform:translateY(-8px);transition:opacity .2s ease,transform .2s ease}',
        '.vaif-toast.is-visible{opacity:1;transform:translateY(0)}',
        '.vaif-toast__text{flex:1;min-width:0}',
        '.vaif-toast__close{flex:0 0 auto;background:transparent;border:0;color:#ccc;font-size:1.15rem;line-height:1;padding:0 2px;cursor:pointer}',
        '.vaif-toast__close:hover{color:#fff}',
        '.vaif-toast--info{border-left-color:#D4B04C}',
        '.vaif-toast--success{border-left-color:#4CD4A0}',
        '.vaif-toast--error{border-left-color:#D44C4C}',
        '@media(max-width:600px){.vaif-toast-stack{left:12px;right:12px;top:12px;max-width:none;align-items:stretch}}',
    ].join('');

    document.head.appendChild(style);
})();
