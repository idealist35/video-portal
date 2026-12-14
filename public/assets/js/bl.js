(function () {
    var field = document.querySelector('[data-bl-autofocus]');
    if (field && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        field.focus();
    }
})();

(function () {
    var timer = document.querySelector('[data-bl-otp-seconds]');
    if (!timer) {
        return;
    }
    var deadline = Date.now() + parseInt(timer.getAttribute('data-bl-otp-seconds'), 10) * 1000;
    var interval = setInterval(tick, 1000);
    function tick() {
        var left = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        timer.querySelector('[data-bl-countdown]').textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
        if (left === 0) {
            clearInterval(interval);
            timer.querySelector('[data-bl-timer-text]').hidden = true;
            document.querySelector('[data-bl-resend]').hidden = false;
        }
    }
    tick();
}());
