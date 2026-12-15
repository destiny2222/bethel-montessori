// sticky navigation bar
const headerWrap = document.getElementsByClassName('header-wrap')[0];
const sticky = headerWrap.offsetTop;

// sticky navigation bar when scrolling down
function stickyNav() {
    if (window.pageYOffset > sticky) {
        headerWrap.classList.add("sticky-header");
    } else {
        headerWrap.classList.remove("sticky-header");
    }
}

window.onscroll = function() {
    stickyNav();
};