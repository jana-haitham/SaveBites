// Let the restaurant remove an offer from the demo table.
const removeOfferButtons = document.querySelectorAll("[data-remove-offer]");

removeOfferButtons.forEach((button) => {
  button.addEventListener("click", () => {
    button.closest("tr")?.remove();
  });
});

