/* ========================================
   Page Navigation
======================================== */

function goTop() {

    window.scrollTo({
        top: 0,
        behavior: "smooth"
    });

}


function goBottom() {

    window.scrollTo({
        top: document.documentElement.scrollHeight,
        behavior: "smooth"
    });

}

/* ========================================
   Page Scroll Progress
======================================== */

document.addEventListener(
    "DOMContentLoaded",
    function () {

        const progress =
            document.getElementById(
                "floatingNavProgress"
            );

        const topButton =
            document.querySelector(
                ".floating-top-btn"
            );

        const bottomButton =
            document.querySelector(
                ".floating-bottom-btn"
            );


        if (
            !progress
            ||
            !topButton
            ||
            !bottomButton
        ) {

            return;
        }


        function updateFloatingNavigation() {

            const scrollTop =
                window.scrollY
                ||
                document.documentElement.scrollTop;


            const documentHeight =
                document.documentElement.scrollHeight;


            const viewportHeight =
                window.innerHeight;


            const scrollableHeight =
                documentHeight
                -
                viewportHeight;


            let percentage = 0;


            if (
                scrollableHeight > 0
            ) {

                percentage =
                    (
                        scrollTop
                        /
                        scrollableHeight
                    )
                    * 100;
            }


            percentage =
                Math.min(
                    100,
                    Math.max(
                        0,
                        percentage
                    )
                );


            progress.style.height =
                percentage + "%";


            /*
             * 맨 위에서는 TOP 비활성화
             */
            if (scrollTop < 80) {

                topButton.classList.add(
                    "is-disabled"
                );

            } else {

                topButton.classList.remove(
                    "is-disabled"
                );
            }


            /*
             * 거의 맨 아래라면 END 비활성화
             */
            if (
                percentage >= 98
            ) {

                bottomButton.classList.add(
                    "is-disabled"
                );

            } else {

                bottomButton.classList.remove(
                    "is-disabled"
                );
            }

        }


        window.addEventListener(
            "scroll",
            updateFloatingNavigation,
            {
                passive: true
            }
        );


        window.addEventListener(
            "resize",
            updateFloatingNavigation
        );


        updateFloatingNavigation();

    }
);
/* ========================================
   Home Certificate Slider
======================================== */

document.addEventListener(
    "DOMContentLoaded",
    function () {

        const track =
            document.querySelector(
                ".certificate-slider-track"
            );

        const prevButton =
            document.querySelector(
                ".cert-prev-btn"
            );

        const nextButton =
            document.querySelector(
                ".cert-next-btn"
            );

        const filterButtons =
            document.querySelectorAll(
                ".certificate-filter-btn"
            );

        const sliderBox =
            document.querySelector(
                ".certificate-slider-box"
            );

        const currentElement =
            document.querySelector(
                ".certificate-slider-current"
            );

        const totalElement =
            document.querySelector(
                ".certificate-slider-total"
            );


        if (
            !track
            ||
            !prevButton
            ||
            !nextButton
        ) {

            return;
        }


        const allCards =
            Array.from(
                track.querySelectorAll(
                    ".cert-card.modern"
                )
            );


        let visibleCards =
            [...allCards];

        let currentIndex = 0;

        let autoSlideTimer = null;


        /*
         * =================================
         * 화면에 보이는 카드 개수
         * =================================
         */

        function getVisibleCount() {

            if (
                window.innerWidth <= 650
            ) {

                return 1;
            }


            if (
                window.innerWidth <= 1000
            ) {

                return 2;
            }


            return 3;
        }



        /*
         * =================================
         * 현재 카드 폭
         * =================================
         */

        function getMoveDistance() {

            const firstVisibleCard =
                visibleCards[0];


            if (!firstVisibleCard) {

                return 0;
            }


            const trackStyle =
                window.getComputedStyle(
                    track
                );


            const gap =
                parseFloat(
                    trackStyle.gap
                )
                || 18;


            return (
                firstVisibleCard.offsetWidth
                +
                gap
            );
        }



        /*
         * =================================
         * 최대 인덱스
         * =================================
         */

        function getMaxIndex() {

            return Math.max(
                0,
                visibleCards.length
                -
                getVisibleCount()
            );
        }



        /*
         * =================================
         * Slider 업데이트
         * =================================
         */

        function updateSlider() {

            const maxIndex =
                getMaxIndex();


            if (
                currentIndex
                >
                maxIndex
            ) {

                currentIndex =
                    maxIndex;
            }


            const distance =
                getMoveDistance();


            track.style.transform =
                `translateX(-${currentIndex * distance}px)`;


            if (currentElement) {

                currentElement.textContent =
                    visibleCards.length > 0
                        ? currentIndex + 1
                        : 0;
            }


            if (totalElement) {

                totalElement.textContent =
                    visibleCards.length;
            }

        }



        /*
         * =================================
         * 다음
         * =================================
         */

        function nextSlide() {

            const maxIndex =
                getMaxIndex();


            if (maxIndex <= 0) {

                currentIndex = 0;

            } else if (
                currentIndex
                >=
                maxIndex
            ) {

                currentIndex = 0;

            } else {

                currentIndex++;
            }


            updateSlider();
        }



        /*
         * =================================
         * 이전
         * =================================
         */

        function previousSlide() {

            const maxIndex =
                getMaxIndex();


            if (maxIndex <= 0) {

                currentIndex = 0;

            } else if (
                currentIndex <= 0
            ) {

                currentIndex =
                    maxIndex;

            } else {

                currentIndex--;
            }


            updateSlider();
        }



        /*
         * =================================
         * 자동 슬라이드
         * =================================
         */

        function startAutoSlide() {

            stopAutoSlide();


            if (
                visibleCards.length
                <=
                getVisibleCount()
            ) {

                return;
            }


            autoSlideTimer =
                setInterval(
                    nextSlide,
                    3000
                );
        }



        function stopAutoSlide() {

            if (autoSlideTimer) {

                clearInterval(
                    autoSlideTimer
                );

                autoSlideTimer =
                    null;
            }
        }



        /*
         * =================================
         * 필터
         * =================================
         */

        function filterCertificates(
            departmentId
        ) {

            currentIndex = 0;


            visibleCards = [];


            allCards.forEach(
                function (card) {

                    const departmentData =
                        card.dataset.departments
                        || "";


                    const departments =
                        departmentData
                            .split(",")
                            .filter(Boolean);


                    const showCard =
                        departmentId === "all"
                        ||
                        departments.includes(
                            departmentId
                        );


                    if (showCard) {

                        card.style.display =
                            "flex";

                        visibleCards.push(
                            card
                        );

                    } else {

                        card.style.display =
                            "none";
                    }

                }
            );


            track.style.transform =
                "translateX(0px)";


            updateSlider();

            startAutoSlide();
        }



        /*
         * =================================
         * Event
         * =================================
         */

        nextButton.addEventListener(
            "click",
            function () {

                nextSlide();

                startAutoSlide();
            }
        );


        prevButton.addEventListener(
            "click",
            function () {

                previousSlide();

                startAutoSlide();
            }
        );



        filterButtons.forEach(
            function (button) {

                button.addEventListener(
                    "click",
                    function () {

                        filterButtons.forEach(
                            function (item) {

                                item.classList.remove(
                                    "active"
                                );
                            }
                        );


                        this.classList.add(
                            "active"
                        );


                        filterCertificates(
                            this.dataset.department
                        );

                    }
                );

            }
        );



        /*
         * 마우스 올리면 자동 이동 정지
         */

        if (sliderBox) {

            sliderBox.addEventListener(
                "mouseenter",
                stopAutoSlide
            );


            sliderBox.addEventListener(
                "mouseleave",
                startAutoSlide
            );
        }



        /*
         * 브라우저 크기 변경
         */

        window.addEventListener(
            "resize",
            function () {

                currentIndex = 0;

                updateSlider();

                startAutoSlide();
            }
        );



        /*
         * 브라우저 탭이 백그라운드면
         * 자동 슬라이드 정지
         */

        document.addEventListener(
            "visibilitychange",
            function () {

                if (
                    document.hidden
                ) {

                    stopAutoSlide();

                } else {

                    startAutoSlide();
                }
            }
        );



        /*
         * 초기화
         */

        filterCertificates(
            "all"
        );

    }
);

/* ========================================
   Global Mobile Navigation
======================================== */

document.addEventListener(
    "DOMContentLoaded",
    function () {

        const menuButton =
            document.getElementById(
                "mobileMenuBtn"
            );

        const navigation =
            document.getElementById(
                "siteNav"
            );


        if (
            !menuButton
            ||
            !navigation
        ) {

            return;
        }


        function closeMenu() {

            navigation.classList.remove(
                "open"
            );

            menuButton.classList.remove(
                "active"
            );

            menuButton.setAttribute(
                "aria-expanded",
                "false"
            );
        }


        menuButton.addEventListener(
            "click",
            function () {

                const opened =
                    navigation.classList.toggle(
                        "open"
                    );


                menuButton.classList.toggle(
                    "active",
                    opened
                );


                menuButton.setAttribute(
                    "aria-expanded",
                    opened
                        ? "true"
                        : "false"
                );

            }
        );


        navigation
            .querySelectorAll("a")
            .forEach(
                function (link) {

                    link.addEventListener(
                        "click",
                        closeMenu
                    );

                }
            );


        document.addEventListener(
            "click",
            function (event) {

                if (
                    !navigation.contains(
                        event.target
                    )
                    &&
                    !menuButton.contains(
                        event.target
                    )
                ) {

                    closeMenu();
                }

            }
        );


        window.addEventListener(
            "resize",
            function () {

                if (
                    window.innerWidth > 800
                ) {

                    closeMenu();
                }

            }
        );

    }
);