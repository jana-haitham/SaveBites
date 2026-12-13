// Move an order to the next simple demo status.
const updateOrderButtons = document.querySelectorAll("[data-update-order]");

updateOrderButtons.forEach((button) => {
  button.addEventListener("click", () => {
    const status = button.closest("tr")?.querySelector(".status");
    if (status) status.textContent = button.dataset.nextStatus || "Preparing";
  });
});

