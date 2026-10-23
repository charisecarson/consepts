jQuery(document).ready(function($) {

	"use strict";


	// Mobile menu
	$('.show_menu').on('click', function ( e ) {
    	$('#navbar').fadeIn(100, function (){
			$('body').css('overflow','hidden');
			$('#navbar .container').addClass('slide_on');
			});
    }); 
	$('.mobile_menu_close').on('click', function ( e ) {
		$('#navbar .container').removeClass('slide_on');
    	$('#navbar').fadeOut(100);
		$('body').css('overflow','initial');
    }); 
$(document).ready(function(){
  // Проверяем наличие localStorage
  if (typeof(Storage) === "undefined") {
    console.error("Браузер не поддерживает localStorage");
    return;
  }

  // Инициализация слайдера
  var $slider = $('#main_slider');
  
  // Пытаемся получить сохранённую позицию
  var storedSlide = localStorage.getItem('mainSliderCurrentSlide');
  console.log("Прочитано из хранилища:", storedSlide);

  // Инициализируем слайдер
  $slider.slick({
    infinite: true,
    speed: 300,
    slidesToShow: 1,
    fade: true,
    adaptiveHeight: true,
    cssEase: 'linear',
    mobileFirst: true,
    initialSlide: storedSlide ? parseInt(storedSlide) : 0,
    appendArrows: '#main_slider_arrows',
    prevArrow: '<span class="prev"></span>',
    nextArrow: '<span class="next"></span>'
  });

  // Проверка инициализации Slick
  console.log("Slick инициализирован?", $slider.hasClass('slick-initialized'));
  
  // Обработчик изменения слайда
  $slider.on('afterChange', function(event, slick, currentSlide){
    console.log("Текущий слайд:", currentSlide);
    localStorage.setItem('mainSliderCurrentSlide', currentSlide);
  });

  // Принудительная синхронизация через 1 сек (для теста)
  setTimeout(function(){
    console.log("Текущее значение в localStorage:", localStorage.getItem('mainSliderCurrentSlide'));
  }, 1000);
});





  // Запрет перехода по ссылкам внутри форм ACF
$(document).ready(function() {
  $('#acf-form a').on('click', function(event) {
    event.preventDefault();
  });
});



	


	
	// Fitvids
	$(document).ready(function(){
		// Target your .container, .wrapper, .post, etc.
		$(".container").fitVids();
	});
	
	
});
