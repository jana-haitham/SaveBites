// Show the current year in the footer.
const currentYear = document.querySelector("[data-current-year]");
if (currentYear) {
  currentYear.textContent = new Date().getFullYear();
}

document.querySelectorAll("[data-food-id]").forEach((card) => {
  card.style.cursor = "pointer";
  card.addEventListener("click", (event) => {
    if (event.target.closest("a")) return;
    window.location.href = `customer/foodDetails.php?foodId=${card.dataset.foodId}`;
  });
});

