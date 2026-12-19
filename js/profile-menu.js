document.addEventListener('DOMContentLoaded', function() {
    const trigger = document.getElementById('profile-menu-button');
    const menu = document.getElementById('profile-menu');

    if (!trigger || !menu) return;

    function setOpen(open) {
        trigger.setAttribute('aria-expanded', String(open));
        menu.hidden = !open;
    }

    trigger.addEventListener('click', function() {
        setOpen(trigger.getAttribute('aria-expanded') !== 'true');
    });

    document.addEventListener('click', function(event) {
        if (!trigger.contains(event.target) && !menu.contains(event.target)) setOpen(false);
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && trigger.getAttribute('aria-expanded') === 'true') {
            setOpen(false);
            trigger.focus();
        }
    });
});