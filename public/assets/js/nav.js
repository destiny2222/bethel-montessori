"use strict";


/*--
    preloader
-----------------------------------*/
 $(window).on('load', function(event) {
    $('#preloader').delay(500).fadeOut(500);
});

/*--
    Header Sticky
-----------------------------------*/

window.onscroll = function () {
    const left = document.getElementById("header");

    if (left.scrollTop > 50 || self.pageYOffset > 50) {
        left.classList.add("sticky")
    } else {
        left.classList.remove("sticky");
    }
}    


/*--
    Menu parent Element Icon
-----------------------------------*/
const $subMenu = document.querySelectorAll('.sub-menu');
$subMenu.forEach(function (subMenu) {
    const menuExpand = document.createElement('span')
    menuExpand.classList.add('menu-icon')
    // menuExpand.innerHTML = '+'
    subMenu.parentElement.insertBefore(menuExpand, subMenu)
    if (subMenu.classList.contains('mega-menu')) {
        subMenu.classList.remove('mega-menu')
        subMenu.querySelectorAll('ul').forEach(function (ul) {
            ul.classList.add('sub-menu')
            const menuExpand = document.createElement('span')
            menuExpand.classList.add('menu-icon')
            menuExpand.innerHTML = '+'
            ul.parentElement.insertBefore(menuExpand, ul)
        })
    }
})

/*--
    Search Js
-----------------------------------*/
var $searchWrap = $('.search-wrap');
var $navSearch = $('.search-btn');
var $searchClose = $('#search-close');

$('.search-btn').on('click', function (e) {
    e.preventDefault();
    $searchWrap.animate({ opacity: 'toggle' }, 500);
    $navSearch.add($searchClose).addClass("open");
});

$('.search-close').on('click', function (e) {
    e.preventDefault();
    $searchWrap.animate({ opacity: 'toggle' }, 500);
    $navSearch.add($searchClose).removeClass("open");
});

function closeSearch() {
    $searchWrap.fadeOut(200);
    $navSearch.add($searchClose).removeClass("open");
}

$(document.body).on('click', function (e) {
    closeSearch();
});

$(".search-btn, .main-search-input").on('click', function (e) {
    e.stopPropagation();
});

    
/*--
    Mobile Menu 
-----------------------------------*/

/* Get Sibling */
const getSiblings = function (elem) {
    const siblings = []
    let sibling = elem.parentNode.firstChild
    while (sibling) {
        if (sibling.nodeType === 1 && sibling !== elem) {
            siblings.push(sibling)
        }
        sibling = sibling.nextSibling
    }
    return siblings
}

/* Slide Up */
const slideUp = (target, time) => {
    const duration = time ? time : 500;
    target.style.transitionProperty = 'height, margin, padding'
    target.style.transitionDuration = duration + 'ms'
    target.style.boxSizing = 'border-box'
    target.style.height = target.offsetHeight + 'px'
    target.offsetHeight
    target.style.overflow = 'hidden'
    target.style.height = 0
    window.setTimeout(() => {
        target.style.display = 'none'
        target.style.removeProperty('height')
        target.style.removeProperty('overflow')
        target.style.removeProperty('transition-duration')
        target.style.removeProperty('transition-property')
    }, duration)
}

/* Slide Down */
const slideDown = (target, time) => {
    const duration = time ? time : 500;
    target.style.removeProperty('display')
    let display = window.getComputedStyle(target).display
    if (display === 'none') display = 'block'
    target.style.display = display
    const height = target.offsetHeight
    target.style.overflow = 'hidden'
    target.style.height = 0
    target.offsetHeight
    target.style.boxSizing = 'border-box'
    target.style.transitionProperty = 'height, margin, padding'
    target.style.transitionDuration = duration + 'ms'
    target.style.height = height + 'px'
    window.setTimeout(() => {
        target.style.removeProperty('height')
        target.style.removeProperty('overflow')
        target.style.removeProperty('transition-duration')
        target.style.removeProperty('transition-property')
    }, duration)
}

/* Slide Toggle */
const slideToggle = (target, time) => {
    const duration = time ? time : 500;
    if (window.getComputedStyle(target).display === 'none') {
        return slideDown(target, duration)
    } else {
        return slideUp(target, duration)
    }
}


/*--
    Offcanvas/Collapseable Menu 
-----------------------------------*/
const offCanvasMenu = function (selector) {

    const $offCanvasNav = document.querySelector(selector),
        $subMenu = $offCanvasNav.querySelectorAll('.sub-menu');
    $subMenu.forEach(function (subMenu) {
        const menuExpand = document.createElement('span')
        menuExpand.classList.add('menu-expand')
        // menuExpand.innerHTML = '+'
        subMenu.parentElement.insertBefore(menuExpand, subMenu)
        if (subMenu.classList.contains('mega-menu')) {
            subMenu.classList.remove('mega-menu')
            subMenu.querySelectorAll('ul').forEach(function (ul) {
                ul.classList.add('sub-menu')
                const menuExpand = document.createElement('span')
                menuExpand.classList.add('menu-expand')
                menuExpand.innerHTML = '+'
                ul.parentElement.insertBefore(menuExpand, ul)
            })
        }
    })

    $offCanvasNav.querySelectorAll('.menu-expand').forEach(function (item) {
        item.addEventListener('click', function (e) {
            e.preventDefault()
            const parent = this.parentElement
            if (parent.classList.contains('active')) {
                parent.classList.remove('active');
                parent.querySelectorAll('.sub-menu').forEach(function (subMenu) {
                    subMenu.parentElement.classList.remove('active');
                    slideUp(subMenu)
                })
            } else {
                parent.classList.add('active');
                slideDown(this.nextElementSibling)
                getSiblings(parent).forEach(function (item) {
                    item.classList.remove('active')
                    item.querySelectorAll('.sub-menu').forEach(function (subMenu) {
                        subMenu.parentElement.classList.remove('active');
                        slideUp(subMenu)
                    })
                })
            }
        })
    })
}
offCanvasMenu('.offcanvas-menu');





