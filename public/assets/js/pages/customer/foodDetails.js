// Keep the selected quantity within the offer's current database stock.
const quantityButtons = [...document.querySelectorAll("[data-quantity]")];
const quantityText = document.querySelector("#detailQuantity");
const quantityInput = document.querySelector("#detailQuantityInput");
const cartButton = document.querySelector(".detail-cart-btn");
const maxQuantity = Number(cartButton?.dataset.maxQuantity || 1);
const unitPrice = Number(cartButton?.dataset.unitPrice || 0);
let detailQuantity = 1;

const updateQuantity = () => {
  if (quantityText) quantityText.textContent = String(detailQuantity);
  if (quantityInput) quantityInput.value = String(detailQuantity);
  if (cartButton) {
    cartButton.textContent = `Add to cart · EGP ${(unitPrice * detailQuantity).toFixed(2)}`;
  }
  quantityButtons.forEach((button) => {
    const change = Number(button.dataset.quantity);
    button.disabled =
      (change < 0 && detailQuantity <= 1) ||
      (change > 0 && detailQuantity >= maxQuantity);
  });
};

document.addEventListener("click", (event) => {
  const target = event.target;
  if (!(target instanceof Element)) return;
  const quantityButton = target.closest("[data-quantity]");
  if (!quantityButton) return;

  detailQuantity = Math.max(
    1,
    Math.min(maxQuantity, detailQuantity + Number(quantityButton.dataset.quantity)),
  );
  updateQuantity();
});

updateQuantity();

