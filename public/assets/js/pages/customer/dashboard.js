document.querySelectorAll("[data-food-id]").forEach((card) => {
  card.style.cursor = "pointer";
  card.addEventListener("click", (event) => {
    if (event.target.closest("a")) return;
    window.location.href = `foodDetails.php?foodId=${card.dataset.foodId}`;
  });
});
