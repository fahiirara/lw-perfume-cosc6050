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
    justify-content: center;
    background-color: #ffffff;
    overflow: hidden;
}

.banner-slide a {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
}

.banner-slide img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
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
    <?php for ($i = 1; $i <= 5; $i++): ?>
        <section class="banner-slide" id="slide-<?= $i - 1 ?>">
            <a href="catalog.php">
                <img src="assets/images/banners/banner<?= $i ?>.jpg" alt="L&W Banner <?= $i ?>">
            </a>
        </section>
    <?php endfor; ?>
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