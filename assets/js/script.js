console.log("TechStudy Website Loaded");

document.addEventListener("DOMContentLoaded", function () {

    const buttons = document.querySelectorAll("a");

    buttons.forEach(function (button) {

        button.addEventListener("click", function () {

            console.log("TechStudy navigation:", button.innerText);

        });

    });

});