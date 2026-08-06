document.addEventListener("DOMContentLoaded", () => {

    const navbar = document.querySelector(".custom-navbar");
    const parallaxSection = document.querySelector(".parallax-banner-section");
    const parallaxImg = document.querySelector(".parallax-img");

    window.addEventListener("scroll", () => {

        // Navbar
        navbar.classList.toggle("scrolled", window.scrollY > 30);

        // Parallax
        if(parallaxSection && parallaxImg){

            const rect = parallaxSection.getBoundingClientRect();

            if(rect.top < window.innerHeight && rect.bottom > 0){

                const offset = rect.top * -0.10;

                parallaxImg.style.transform =
                `translateY(${offset}px) scale(1.21)`;

            }

        }

    });

});

/* ==========================================
   TAPI OVERSEAS LLP - Interaction Logic
   ========================================== */

document.addEventListener("DOMContentLoaded", () => {

    const parallaxSection = document.querySelector(".parallax-banner-section");
    const parallaxImg = document.querySelector(".parallax-img");

    window.addEventListener("scroll", () => {

        // Parallax image banner scroll effect (if present on page)
        if (parallaxSection && parallaxImg) {
            const rect = parallaxSection.getBoundingClientRect();

            if (rect.top < window.innerHeight && rect.bottom > 0) {
                const offset = rect.top * -0.10;
                parallaxImg.style.transform = `translateY(${offset}px) scale(1.21)`;
            }
        }

    });

});