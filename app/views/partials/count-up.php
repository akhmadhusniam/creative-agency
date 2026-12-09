<script>
// partials/count-up.php — angka statistik (.stat b, .stat-num) naik dari 0 saat pertama terlihat.
// Hanya angka bulat polos (mis. "12", "≤24"); nilai seperti "Rp 1.200.000" dibiarkan apa adanya.
(function () {
  if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  function run() {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        io.unobserve(en.target);
        var c = en.target._count, t0 = performance.now(), done = false;
        var finish = function () { done = true; c.node.nodeValue = c.pre + c.to + c.post; };
        (function tick() {
          if (done) return;
          var p = Math.min(1, Math.max(0, (performance.now() - t0) / 900)), eased = 1 - Math.pow(1 - p, 3);
          c.node.nodeValue = c.pre + Math.round(c.to * eased) + c.post;
          p < 1 ? requestAnimationFrame(tick) : finish();
        })();
        setTimeout(finish, 1000); // rAF bisa tertahan (tab di latar), nilai akhir tetap terjamin
      });
    }, { threshold: 0.4 });
    document.querySelectorAll('.stat b, .stat-num').forEach(function (el) {
      var node = el.firstChild;
      if (!node || node.nodeType !== 3) return;
      var m = node.nodeValue.match(/^(\D*?)(\d+)(\D*)$/);
      if (!m || +m[2] < 2) return;
      el._count = { node: node, pre: m[1], to: +m[2], post: m[3] };
      node.nodeValue = m[1] + '0' + m[3];
      io.observe(el);
    });
  }
  document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', run) : run();
})();
</script>
