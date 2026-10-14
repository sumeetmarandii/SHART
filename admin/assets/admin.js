/* SHART Admin — small UI helpers (retro console). No framework. */
(function () {
  "use strict";

  // Auto-dismiss flash messages after a few seconds.
  document.querySelectorAll(".admin-flash").forEach(function (el) {
    setTimeout(function () {
      el.style.transition = "opacity .4s";
      el.style.opacity = "0";
      setTimeout(function () { el.remove(); }, 400);
    }, 4000);
  });
})();

