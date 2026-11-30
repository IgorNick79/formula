$(function() {
    let wWidth = $(window).outerWidth();
    
    if(wWidth >= 768) {
        let seasonSlider = $(".sp-slider");
        seasonSlider.slick({
            slidesToShow: 5,
            prevArrow: '<button type="button" class="slick-arrow slick-prev">\
                            <i class="fa fa-angle-left"></i>\
                        </button>',
            nextArrow: '<button type="button" class="slick-arrow slick-next">\
                            <i class="fa fa-angle-right"></i>\
                        </button>',
        })
    }
})