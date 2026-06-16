"use strict";

document.addEventListener("DOMContentLoaded", function () {
    const navToggle = document.getElementById("navToggle");
    const navLinks = document.getElementById("navLinks");

    if (navToggle && navLinks) {
        navToggle.addEventListener("click", function () {
            navLinks.classList.toggle("show");
        });
    }

    setActiveNavbar();
});

function setActiveNavbar() {
    const currentPage = window.location.pathname.split("/").pop().toLowerCase();

    document.querySelectorAll(".nav-links a").forEach(function (link) {
        const href = link.getAttribute("href") || "";
        const linkPage = href.split("/").pop().toLowerCase();

        link.classList.remove("active");

        if (currentPage === linkPage) {
            link.classList.add("active");
        }
    });
}