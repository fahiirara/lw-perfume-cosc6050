<?php include __DIR__ . '/includes/navbar.php'; ?>

<style>
.banner-container {
    height: calc(100vh - 61px);
    overflow-y: scroll;
    scroll-snap-type: y mandatory;
    scroll-behavior: smooth;
    position: relative;
}

.banner-slide {
    height: calc(100vh - 61px);
    width: 100%;
    scroll-snap-align: start;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 8%;
    background-size: cover;
    background-position: center;
    position: relative;
}

.banner-1 { background: linear-gradient(120deg, #f6d3d0 0%, #eeb5b0 100%); color: #222; }
.banner-2 { background: linear-gradient(120deg, #ff2e63 0%, #e01a4f 100%); color: #fff; }
.banner-3 { background: linear-gradient(120deg, #1f1f1f 0%, #3d2c2e 100%); color: #fff; }
.banner-4 { background: linear-gradient(120deg, #f3ece4 0%, #dfd1c2 100%); color: #222; }
.banner-5 { background: linear-gradient(120deg, #5a1212 0%, #8b1a1a 100%); color: #fff; }

.banner-text {
    max-width: 520px;
    z-index: 2;
}

.banner-tag {
    font-size: 13px;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 10px;
    opacity: 0.85;
}

.banner-heading {
    font-size: 40px;
    font-weight: 700;
    line-height: 1.2;
    margin-bottom: 14px;
}

.banner-sub {
    font-size: 16px;
    margin-bottom: 24px;
    opacity: 0.9;
}

.btn-shop-now {
    display: inline-block;
    background-color: #111111;
    color: #ffffff;
    padding: 12px 28px;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 1px;
    text-transform: uppercase;
}

.btn-shop-now:hover {
    background-color: #8b1a1a;
}

.banner-dots {
    position: fixed;
    right: 24px;
    top: 50%;
    transform: translateY(-50%);
    display: flex;
    flex-direction: column;
    gap: 10px;
    z-index: 50;
}

.banner-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: rgba(150, 150, 150, 0.5);
    cursor: pointer;
    border: none;
}

.banner-dot.active {
    background: #8b1a1a;
    transform: scale(1.25);
}
</style>

<div class="banner-container" id="bannerContainer">
    <section class="banner-slide banner-1" id="slide-0">
        <div class="banner-text">
            <p class="banner-tag">100% Authentic</p>
            <h1 class="banner-heading">NICHE FRAGRANCES COLLECTION</h1>
            <p class="banner-sub">New Arrival This Spring — Temukan aroma eksklusif pilihan dari rumah parfum dunia.</p>
            <a href="catalog.php" class="btn-shop-now">SHOP NOW</a>
        </div>
    </section>

    <section class="banner-slide banner-2" id="slide-1">
        <div class="banner-text">
            <p class="banner-tag">Limited Offer • Code: PAYAPR75</p>
            <h1 class="banner-heading">PAYDAY HAUL SAVE UP TO 79%</h1>
            <p class="banner-sub">Tambahan diskon Rp 75.000 untuk koleksi pilihan bulan ini.</p>
            <a href="catalog.php" class="btn-shop-now">SHOP NOW</a>
        </div>
    </section>

    <section class="banner-slide banner-3" id="slide-2">
        <div class="banner-text">
            <p class="banner-tag">Signature Men</p>
            <h1 class="banner-heading">BOLD &amp; WOODY ESSENCE</h1>
            <p class="banner-sub">Giorgio Armani &amp; Yves Saint Laurent untuk karakter tegas dan elegan.</p>
            <a href="catalog.php" class="btn-shop-now">SHOP NOW</a>
        </div>
    </section>

    <section class="banner-slide banner-4" id="slide-3">
        <div class="banner-text">
            <p class="banner-tag">Middle East Luxury</p>
            <h1 class="banner-heading">ARABIAN EXTRAIT DE PARFUM</h1>
            <p class="banner-sub">Ketahanan aroma maksimal dari Khadlaj, Zimaya, dan Maryaj.</p>
            <a href="catalog.php" class="btn-shop-now">SHOP NOW</a>
        </div>
    </section>

    <section class="banner-slide banner-5" id="slide-4">
        <div class="banner-text">
            <p class="banner-tag">Curated Gift Sets</p>
            <h1 class="banner-heading">PERFECT GIFT FOR EVERY MOMENT</h1>
            <p class="banner-sub">Lengkapi momen spesial dengan set parfum dan miniatur resmi L&amp;W.</p>
            <a href="catalog.php" class="btn-shop-now">SHOP NOW</a>
        </div>
    </section>
</div>

<div class="banner-dots">
    <?php for ($i = 0; $i < 5; $i++): ?>
        <button class="banner-dot <?= $i === 0 ? 'active' : '' ?>" onclick="scrollToSlide(<?= $i ?>)"></button>
    <?php endfor; ?>
</div>

<script>
const container = document.getElementById('bannerContainer');
const dots = document.querySelectorAll('.banner-dot');

function scrollToSlide(index) {
    const slide = document.getElementById('slide-' + index);
    if (slide) slide.scrollIntoView({ behavior: 'smooth' });
}

container.addEventListener('scroll', () => {
    const slideHeight = container.clientHeight;
    const activeIndex = Math.round(container.scrollTop / slideHeight);
    dots.forEach((dot, idx) => {
        dot.classList.toggle('active', idx === activeIndex);
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>