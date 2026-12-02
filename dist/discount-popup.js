(() => {
  'use strict';

  const mount = () => {
    if (document.querySelector('.sugar-discount-popup')) return;

    const offers = [
      {
        label: 'Sugar Nails discount offers',
        closeLabel: 'Close discount offers',
        image: '/assets/sugar-nails-discount-poster.webp?v=20261125',
        alt: 'Sugar Nails discounts: 10 percent student discount on services over 30 dollars with valid student ID, 15 percent student birthday discount, and 10 percent local customer birthday discount.',
        width: 1254,
        height: 1254,
      },
      {
        label: 'Sugar Nail Gift Card Holiday Bonus',
        closeLabel: 'Close Gift Card offer',
        image: '/assets/sugar-nails-gift-card-holiday-bonus.webp?v=20261202-2',
        alt: 'Sugar Nails Gift Card Holiday Bonus. Purchase 100 dollars and receive 10 dollars, purchase 200 dollars and receive 20 dollars, purchase 300 dollars and receive 40 dollars, purchase 400 dollars and receive 60 dollars, or purchase 500 dollars and receive 80 dollars.',
        width: 1500,
        height: 2000,
        href: '/gift-card/',
      },
    ];

    const previousFocus = document.activeElement;
    let offerIndex = 0;

    const showOffer = () => {
      const offer = offers[offerIndex];
      const popup = document.createElement('div');
      popup.className = `sugar-discount-popup${offer.href ? ' sugar-discount-popup--gift-card' : ''}`;
      popup.setAttribute('role', 'dialog');
      popup.setAttribute('aria-modal', 'true');
      popup.setAttribute('aria-label', offer.label);

      const image = `
        <img
          class="sugar-discount-popup__image"
          src="${offer.image}"
          alt="${offer.alt}"
          width="${offer.width}"
          height="${offer.height}"
          decoding="async"
          fetchpriority="high"
        >`;

      popup.innerHTML = `
        <div class="sugar-discount-popup__panel" role="document">
          <button class="sugar-discount-popup__close" type="button" aria-label="${offer.closeLabel}">&times;</button>
          ${offer.href
            ? `<a class="sugar-discount-popup__link" href="${offer.href}" aria-label="View and request a Sugar Nail Gift Card">${image}</a>`
            : image}
        </div>`;

      const closeButton = popup.querySelector('.sugar-discount-popup__close');
      const focusable = [...popup.querySelectorAll('button, a[href]')];
      let closed = false;

      const close = () => {
        if (closed) return;
        closed = true;
        popup.classList.remove('is-open');
        document.body.classList.remove('sugar-discount-open');
        window.setTimeout(() => {
          popup.remove();
          offerIndex += 1;
          if (offerIndex < offers.length) {
            showOffer();
          } else if (previousFocus instanceof HTMLElement && previousFocus !== document.body) {
            previousFocus.focus();
          }
        }, 340);
      };

      closeButton.addEventListener('click', close);
      popup.addEventListener('click', (event) => {
        if (event.target === popup) close();
      });
      popup.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') close();
        if (event.key !== 'Tab' || focusable.length < 2) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
          event.preventDefault();
          first.focus();
        }
      });

      document.body.appendChild(popup);
      document.body.classList.add('sugar-discount-open');
      window.requestAnimationFrame(() => popup.classList.add('is-open'));
      window.setTimeout(() => closeButton.focus(), 80);
    };

    if (document.readyState === 'complete') {
      showOffer();
    } else {
      window.addEventListener('load', showOffer, { once: true });
    }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mount, { once: true });
  } else {
    mount();
  }
})();
