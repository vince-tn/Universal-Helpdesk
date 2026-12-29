<div class="sky" data-sky aria-hidden="true">
    <div class="scene scene-cosmos">
        <div class="nebula"></div>
        <div class="galaxy"></div>
        <div class="stars stars-far"></div>
        <div class="stars stars-near"></div>
        <i class="twinkle" style="top:26.1%;left:16.5%;animation-delay:-4.6s;animation-duration:4.5s"></i><i class="twinkle" style="top:31.6%;left:39.6%;animation-delay:-2.6s;animation-duration:3.7s"></i><i class="twinkle" style="top:22.6%;left:73.4%;animation-delay:-3s;animation-duration:5.7s"></i><i class="twinkle" style="top:13.3%;left:75.9%;animation-delay:-4.9s;animation-duration:4.8s"></i><i class="twinkle" style="top:19.3%;left:70.5%;animation-delay:-4.6s;animation-duration:4.6s"></i><i class="twinkle" style="top:70.3%;left:65.3%;animation-delay:-0s;animation-duration:5.7s"></i><i class="twinkle" style="top:68.2%;left:60.2%;animation-delay:-0.8s;animation-duration:7s"></i><i class="twinkle" style="top:85.9%;left:87%;animation-delay:-4.3s;animation-duration:6.8s"></i><i class="twinkle" style="top:80.5%;left:77.9%;animation-delay:-1.8s;animation-duration:5s"></i>
        <i class="meteor"></i>
        <div class="sky-dim"></div>
    </div>
    <div class="scene scene-planet">
        <div class="stars stars-far"></div>
        <div class="stars stars-near"></div>
        <div class="far-moon"></div>
        <div class="sun"></div>
        <div class="earth"><div class="earth-land"></div><div class="earth-clouds"></div><div class="earth-shade"></div></div>
        <i class="flare"></i>
        <div class="sky-dim"></div>
    </div>
    <div class="scene scene-city">
        <div class="stars stars-far"></div>
        <div class="city-moon"></div>
        <i class="plane"></i>
        <div class="city city-far"></div>
        <div class="city city-mid"></div>
        <div class="city-haze"></div>
        <div class="city city-near"></div>
        <div class="sky-dim"></div>
    </div>
    <div class="scene scene-aurora">
        <div class="stars stars-far"></div>
        <div class="stars stars-near"></div>
        <div class="aurora aurora-1"></div>
        <div class="aurora aurora-2"></div>
        <div class="aurora aurora-3"></div>
        <div class="ridge ridge-far"></div>
        <div class="ridge ridge-near"></div>
        <div class="sky-dim"></div>
    </div>
</div>
<script>
(function () {
    var sky = document.querySelector('[data-sky]');
    if (!sky) return;
    var scenes = [].slice.call(sky.querySelectorAll('.scene'));
    var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var i = Math.floor(Math.random() * scenes.length);
    try {
        var last = parseInt(sessionStorage.getItem('sky-scene'), 10);
        if (last === i) i = (i + 1) % scenes.length;
    } catch (e) {}
    function remember() { try { sessionStorage.setItem('sky-scene', String(i)); } catch (e) {} }
    scenes[i].classList.add('is-shown', 'is-on');
    remember();
    if (still || scenes.length < 2) return;
    function next() {
        var prev = scenes[i];
        i = (i + 1) % scenes.length;
        var now = scenes[i];
        now.classList.add('is-shown');
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                now.classList.add('is-on');
                prev.classList.remove('is-on');
            });
        });
        setTimeout(function () { if (!prev.classList.contains('is-on')) prev.classList.remove('is-shown'); }, 2600);
        remember();
    }
    setInterval(function () { if (!document.hidden) next(); }, 30000);
})();
</script>
