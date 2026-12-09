/*!
 * BootCMS Vanilla Framework v2.2
 * URI https://netbuddy.net
 * Copyright 2026 Netbuddy.Net
 * Licensed under MIT 
 */
 
// Nav Menu ============================ /
document.querySelectorAll('.navbar-toggle').forEach(button => {
  button.addEventListener('click', () => {
    const menu = button.parentElement.nextElementSibling;
    const open = menu.classList.toggle('is-open');
    button.setAttribute('aria-expanded', String(open));
  });
});
document.querySelectorAll('.bootcms-navbar .menu-item-has-children > a[href="#"]')
.forEach(link => {
  link.addEventListener('click', e => e.preventDefault());
});
 
//  Carousel  ========================= /
document.querySelectorAll('.carousel').forEach(carousel => {
  const slides = [...carousel.querySelectorAll('.carousel-item')];
  const dots = [...carousel.querySelectorAll('.carousel-indicators button')];
  const interval = Number(carousel.dataset.bsInterval) || 4000;
  const autoplay = carousel.dataset.bsRide === 'carousel' && slides.length > 1;
  let index = Math.max(0, slides.findIndex(s => s.classList.contains('active')));
  let timer;
  const show = i => {
    index = (i + slides.length) % slides.length;
    slides.forEach((s, n) => s.classList.toggle('active', n === index));
    dots.forEach((d, n) => {
      d.classList.toggle('active', n === index);
      n === index ? d.setAttribute('aria-current', 'true') : d.removeAttribute('aria-current');
    });
  };
  const start = () => {
    clearInterval(timer);
    if (autoplay) timer = setInterval(() => show(index + 1), interval);
  };
  carousel.addEventListener('click', e => {
    const c = e.target.closest('.carousel-control-prev, .carousel-control-next, [data-bs-slide-to]');
    if (!c || slides.length < 2) return;
    show(c.hasAttribute('data-bs-slide-to')
      ? Number(c.dataset.bsSlideTo)
      : index + (c.classList.contains('carousel-control-next') ? 1 : -1));
    start();
  });
  carousel.addEventListener('pointerdown', e => {
    if (!e.target.closest('button')) clearInterval(timer);   // hold to pause
  });
  ['pointerup', 'pointerleave', 'pointercancel'].forEach(ev => carousel.addEventListener(ev, start));
  let startX = 0, startY = 0;
  carousel.addEventListener('pointerdown', e => { startX = e.clientX; startY = e.clientY; });
  carousel.addEventListener('pointerup', e => {
    if (e.target.closest('button')) return;
    const dx = e.clientX - startX, dy = e.clientY - startY;
    if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) show(index + (dx < 0 ? 1 : -1));
  });  
  start();
});

//  Show password on mouse hold  ===== /
document.querySelectorAll('div[data-password]').forEach(div => {
  const input = div.querySelector('input');
  if (!input) return;
  const hide = () => {
    input.type = 'password';
    div.classList.remove('password-visible');
  };
  div.addEventListener('pointerdown', e => {
    if (e.clientX < div.getBoundingClientRect().right - 50) return;
    e.preventDefault();
    div.setPointerCapture(e.pointerId);
    input.type = 'text';
    div.classList.add('password-visible');
  });
  ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(ev =>
    div.addEventListener(ev, hide));
  div.addEventListener('contextmenu', e => {
    if (e.clientX >= div.getBoundingClientRect().right - 50) e.preventDefault();
  });
});

// Disable form submissions if there are invalid fields  == /
(function () {
 'use strict';
 document.querySelectorAll('.needs-validation').forEach(form => {
  const fields = form.querySelectorAll('input, select, textarea'),
   messages = ['valid-submit-feedback','invalid-submit-feedback','valid-submit-tooltip','invalid-submit-tooltip'].map(c => form.querySelector('.' + c)),
   hide = () => messages.forEach(m => { if (m) m.style.display = 'none'; }),
   check = f => {
    f.classList.toggle('is-valid', f.checkValidity());
    f.classList.toggle('is-invalid', !f.checkValidity());
   };
  fields.forEach(f => {
   f.addEventListener('input', () => { check(f); hide(); });
   f.addEventListener('change', () => { check(f); hide(); });
   f.addEventListener('blur', () => check(f));
  });
  form.addEventListener('submit', e => {
   const valid = form.checkValidity();
   if (!valid) { e.preventDefault(); e.stopPropagation(); }
   form.classList.add('was-validated');
   messages.forEach((m, i) => {
    if (m) m.style.display = (i % 2 === (valid ? 0 : 1)) ? 'block' : 'none';
   });
  });
  form.addEventListener('reset', () => {
   form.classList.remove('was-validated');
   fields.forEach(f => f.classList.remove('is-valid', 'is-invalid'));
   hide();
  });
 });
})();

// Display range scale value  ============= /
document.querySelectorAll(".form-scale").forEach(function(wrapper) {
  var slider = wrapper.querySelector(".scale");
  var output = wrapper.querySelector(".range-tooltip");
  function updateScale() {
    output.textContent = slider.value;
    var min = Number(slider.min || 0);
    var max = Number(slider.max || 100);
    var percent = max === min ? 0 :
      (Number(slider.value) - min) / (max - min);
    output.style.left = (percent * 100) + "%"; }
  slider.addEventListener("input", function() {
    updateScale();
    output.style.display = "block"; });
  slider.addEventListener("pointerdown", function() {
    updateScale();
    output.style.display = "block"; });
  slider.addEventListener("focus", function() {
    updateScale();
    output.style.display = "block"; });
  slider.addEventListener("blur", function() {
    output.style.display = "none"; });
});	

//  Pagination  =========================== /
function bootcmsPagination() {
  document.querySelectorAll('ul.pagination').forEach(function (pagination) {
      pagination.querySelectorAll('.pagination-ellipsis').forEach(function (item) {
          item.remove();
      });
    const items = Array.from(pagination.children);
    if (items.length < 3) return;
    const previous = items[0];
    const next = items[items.length - 1];
    const pages = items.slice(1, -1);
    const activeIndex = pages.findIndex(function (item) {
     return item.classList.contains('active'); });
    if (activeIndex === -1) return;
    const start = Math.max(
      0, Math.min(activeIndex - 1, pages.length - 3) );
        const end = Math.min(start + 3, pages.length);
    pages.forEach(function (page, index) {
      page.hidden = index < start || index >= end;
    });
    function createEllipsis() {
      const item = document.createElement('li');
      item.className = 'page-item disabled pagination-ellipsis';
      const span = document.createElement('span');
      span.className = 'page-link';
      span.textContent = '\u2026';
      item.appendChild(span);
    return item; }
    function setControl(item, target) {
       let link = item.querySelector('.page-link');
       if (!target) {
         if (link.tagName === 'A') {
           const span = document.createElement('span');
           span.className = 'page-link';
           span.textContent = link.textContent;
           link.replaceWith(span); }
         item.classList.add('disabled');
       return; }
       if (link.tagName === 'SPAN') {
         const anchor = document.createElement('a');
         anchor.className = 'page-link';
         anchor.textContent = link.textContent;
         link.replaceWith(anchor);
         link = anchor;
       }
       link.href = target.href;
       item.classList.remove('disabled');
    }
    setControl(
      previous,
      activeIndex > 0
      ? pages[activeIndex - 1].querySelector('a.page-link')
      : null
    );
    setControl(
      next,
      activeIndex < pages.length - 1
      ? pages[activeIndex + 1].querySelector('a.page-link')
      : null );
    const output = [previous];
    if (start > 0) {
      output.push(createEllipsis()); }
    output.push(...pages);
    if (end < pages.length) {
      output.push(createEllipsis()); }
     output.push(next);
     pagination.replaceChildren(...output);
  });
}
document.addEventListener('DOMContentLoaded', bootcmsPagination);
// Stepper  ========================== /
function updateStepper(currentStep) {
  const steps = document.querySelectorAll('#dynamic-stepper .step');
  steps.forEach((step, index) => {
	step.classList.remove('completed', 'in-progress', 'pending');
	  if (index + 1 < currentStep) {
		step.classList.add('completed');
		step.dataset.status = 'Completed';
	  } else if (index + 1 === currentStep) {
		step.classList.add('in-progress');
		step.dataset.status = 'In progress';
	  } else {
		step.classList.add('pending');
		step.dataset.status = 'Pending'; }
  });
}
// Vertical Stepper  ========================== /
function updateVerticalStepper(verticalStep) {
    const checkboxes = document.querySelectorAll(
        '#dynamic-stepper-vertical .v-substep input[type="checkbox"]'
    );
    checkboxes.forEach((checkbox, index) => {
        checkbox.checked = index < verticalStep;
    });
}