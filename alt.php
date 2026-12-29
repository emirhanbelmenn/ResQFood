</div>
</main>
<footer class="py-4 mt-5">
    <div class="container">
        <div class="row align-items-center gy-3">
            <div class="col-md-6">
                <div class="fw-bold fs-5 text-white d-flex align-items-center gap-2">
                    <i class="bi bi-leaf-fill text-warning"></i>
                    <span>Res<span class="logo-q">Q</span>Food</span>
                </div>
                <p class="small mb-0 mt-1 text-secondary">
                    Sıfır Atık Odaklı Akıllı Gıda Kurtarma Platformu — Gıdayı kurtar, doğayı ve bütçeni koru.
                </p>
            </div>
            <div class="col-md-6 text-md-end small text-secondary">
                © <?= date('Y') ?> ResQFood | Amasya Üniversitesi Bitirme Projesi
            </div>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function temaDegistir() {
    const kok = document.documentElement;
    if (kok.getAttribute('data-bs-theme') === 'dark') {
        kok.removeAttribute('data-bs-theme');
        localStorage.setItem('resqfood_tema', 'light');
    } else {
        kok.setAttribute('data-bs-theme', 'dark');
        localStorage.setItem('resqfood_tema', 'dark');
    }
}

function geriSayimlariGuncelle() {
    const ogeler = document.querySelectorAll('[data-bitis]');
    const simdi = Math.floor(Date.now() / 1000);
    ogeler.forEach(function(oge) {
        const bitis = parseInt(oge.getAttribute('data-bitis'), 10);
        const kalan = bitis - simdi;
        if (kalan <= 0) {
            oge.textContent = 'Süre doldu';
            return;
        }
        const sa = Math.floor(kalan / 3600);
        const dk = Math.floor((kalan % 3600) / 60);
        const sn = kalan % 60;
        oge.textContent = (sa > 0 ? sa + 's ' : '') + dk + 'dk ' + sn + 'sn';
    });
}
geriSayimlariGuncelle();
setInterval(geriSayimlariGuncelle, 1000);
</script>
</body>
</html>