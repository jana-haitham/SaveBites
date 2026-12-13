// Let the admin remove an offer row.
const removeOfferButtons = document.querySelectorAll("[data-remove-offer]");

removeOfferButtons.forEach((button) => {
  button.addEventListener("click", () => {
    button.closest("tr")?.remove();
  });
});

