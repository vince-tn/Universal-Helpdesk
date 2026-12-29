<div class="sky" data-sky aria-hidden="true">
    <div class="scene scene-cosmos" data-name="cosmos" data-dark-only>
        <div class="nebula"></div>
        <div class="galaxy"></div>
        <div class="stars stars-far"></div>
        <div class="stars stars-near"></div>
        <i class="twinkle" style="top:66.4%;left:27.1%;animation-delay:-0.2s;animation-duration:3.6s"></i><i class="twinkle" style="top:78%;left:76%;animation-delay:-3.1s;animation-duration:6s"></i><i class="twinkle" style="top:12.7%;left:19.2%;animation-delay:-4.1s;animation-duration:5.8s"></i><i class="twinkle" style="top:31.8%;left:70.5%;animation-delay:-4.1s;animation-duration:6.3s"></i><i class="twinkle" style="top:69%;left:75.6%;animation-delay:-3.2s;animation-duration:5.3s"></i><i class="twinkle" style="top:72.1%;left:49.1%;animation-delay:-0.6s;animation-duration:3.8s"></i><i class="twinkle" style="top:37.6%;left:38.5%;animation-delay:-2.5s;animation-duration:4.4s"></i><i class="twinkle" style="top:42.5%;left:66.5%;animation-delay:-2.9s;animation-duration:5.4s"></i><i class="twinkle" style="top:85.8%;left:26.2%;animation-delay:-4.4s;animation-duration:6.4s"></i>
        <i class="meteor"></i>
        <div class="sky-dim"></div>
    </div>
    <div class="scene scene-planet" data-name="orbit">
        <div class="stars stars-far"></div>
        <div class="stars stars-near"></div>
        <div class="far-moon"></div>
        <div class="sun"></div>
        <div class="earth"><div class="earth-land"></div><div class="earth-clouds"></div><div class="earth-shade"></div></div>
        <i class="flare"></i>
        <div class="sky-dim"></div>
    </div>
    <div class="scene scene-city" data-name="city">
        <div class="stars stars-far"></div>
        <div class="city-moon"></div>
        <div class="day-clouds"></div>
        <i class="plane"></i>
        <div class="city city-far"></div>
        <div class="city city-mid"></div>
        <div class="city-haze"></div>
        <div class="city city-near"></div>
        <div class="sky-dim"></div>
    </div>
    <div class="scene scene-aurora" data-name="ridge">
        <div class="stars stars-far"></div>
        <div class="stars stars-near"></div>
        <div class="aurora aurora-1"></div>
        <div class="aurora aurora-2"></div>
        <div class="aurora aurora-3"></div>
        <div class="dawn-sun"></div>
        <div class="day-clouds"></div>
        <div class="ridge ridge-far"></div>
        <div class="ridge ridge-near"></div>
        <div class="sky-dim"></div>
    </div>
</div>
<script>
(function () {
    var sky = document.querySelector('[data-sky]');
    if (!sky) return;
    var root = document.documentElement;
    var all = [].slice.call(sky.querySelectorAll('.scene'));
    var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function light() { return root.getAttribute('data-theme') === 'light'; }
    function pool() { return all.filter(function (el) { return !(light() && el.hasAttribute('data-dark-only')); }); }
    var cur = null;
    function swap(next) {
        var prev = cur;
        cur = next;
        next.classList.add('is-shown');
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                next.classList.add('is-on');
                if (prev && prev !== next) prev.classList.remove('is-on');
            });
        });
        if (prev && prev !== next) {
            setTimeout(function () { if (!prev.classList.contains('is-on')) prev.classList.remove('is-shown'); }, 2600);
        }
        try { sessionStorage.setItem('sky-scene', next.getAttribute('data-name')); } catch (e) {}
    }
    var list = pool();
    var start = Math.floor(Math.random() * list.length);
    try {
        if (list.length > 1 && list[start].getAttribute('data-name') === sessionStorage.getItem('sky-scene')) start = (start + 1) % list.length;
    } catch (e) {}
    cur = list[start];
    cur.classList.add('is-shown', 'is-on');
    try { sessionStorage.setItem('sky-scene', cur.getAttribute('data-name')); } catch (e) {}
    if (window.MutationObserver) {
        new MutationObserver(function () {
            var q = pool();
            if (q.indexOf(cur) < 0) swap(q[0]);
        }).observe(root, { attributes: true, attributeFilter: ['data-theme'] });
    }
    if (still || all.length < 2) return;
    setInterval(function () {
        if (document.hidden) return;
        var q = pool();
        swap(q[(q.indexOf(cur) + 1) % q.length]);
    }, 30000);
})();
</script>
