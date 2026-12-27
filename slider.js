// Слайдер: 4 картинки, сам листает раз в 3 секунды
const slides = document.querySelectorAll(".slide");
const pauza = document.getElementById("pauza");
let nomer = 0;      // какая картинка сейчас
let taimer = null;  // включено ли листание

function pokazat(n) {
  slides[nomer].classList.remove("on");
  nomer = (n + slides.length) % slides.length;  // после последней снова первая
  slides[nomer].classList.add("on");
}
function start() {
  stop();
  taimer = setInterval(() => pokazat(nomer + 1), 3000);
  pauza.textContent = "Пауза";
}
function stop() {
  clearInterval(taimer);
  taimer = null;
  pauza.textContent = "Листать";
}
document.getElementById("nazad").onclick = () => { stop(); pokazat(nomer - 1); };
document.getElementById("vpered").onclick = () => { stop(); pokazat(nomer + 1); };
pauza.onclick = () => { taimer ? stop() : start(); };

// Если человек просит меньше движения, сами не листаем
if (matchMedia("(prefers-reduced-motion: reduce)").matches) { stop(); } else { start(); }
