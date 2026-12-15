const clock = document.querySelector('#clock');
if (clock) {
    const serverTime = Number(clock.dataset.epoch);
    const loaded = Date.now();
    const jst = new Intl.DateTimeFormat('ja-JP', {
        timeZone: 'Asia/Tokyo',
        hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
    });
    const initialDay = Math.floor((serverTime + 9 * 3600000) / 86400000);
    const hand = document.querySelector('#second-hand');

    function refreshClock() {
        // Use elapsed time from the rendered server clock. Only a POST records a punch.
        const time = serverTime + (Date.now() - loaded);
        if (Math.floor((time + 9 * 3600000) / 86400000) !== initialDay) {
            window.location.reload();
            return;
        }
        const formatted = jst.format(time);
        clock.firstElementChild.textContent = formatted.slice(0, 5);
        clock.lastElementChild.textContent = formatted.slice(-2);
        clock.dateTime = new Date(time).toISOString();
        hand.setAttribute('transform', 'rotate(' + Number(formatted.slice(-2)) * 6 + ' 150 150)');
    }

    setInterval(refreshClock, 1000);
    document.addEventListener('visibilitychange', refreshClock);
}

window.addEventListener('pageshow', event => {
    if (event.persisted) window.location.reload();
});

const invalid = document.querySelector('[aria-invalid="true"]');
if (invalid) invalid.focus();
