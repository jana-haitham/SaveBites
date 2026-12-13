// Update item quantity and cart total.
const minusButtons = document.querySelectorAll("[data-cart-action='minus']");
const plusButtons = document.querySelectorAll("[data-cart-action='plus']");
const removeButtons = document.querySelectorAll("[data-cart-action='remove']");

minusButtons.forEach((button) => {
  button.addEventListener("click", () => {
    const quantity = button.closest(".quantity");
    if (quantity) {
      const quantityValue = quantity.querySelector("[data-quantity]");
      quantityValue.textContent = Math.max(
        1,
        Number(quantityValue.textContent) - 1,
      );
    }
  });
});

plusButtons.forEach((button) => {
  button.addEventListener("click", () => {
    const quantity = button.closest(".quantity");
    if (quantity) {
      const quantityValue = quantity.querySelector("[data-quantity]");
      quantityValue.textContent = Number(quantityValue.textContent) + 1;
    }
  });
});

removeButtons.forEach((button) => {
  button.addEventListener("click", () => {
    const row = button.closest("tr");
    row?.remove();
  });
});

