// Place a demo order and open the orders page.
const placeOrderButton = document.querySelector("[data-place-order]");

placeOrderButton?.addEventListener("click", () => {
  const paymentMethod =
    document.querySelector("#payment")?.value || "Cash on Pickup";
  const pickupNote = document.querySelector("#note")?.value || "";

  // Save the demo order for this browser session.
  localStorage.setItem(
    "saveBitesCheckout",
    JSON.stringify({
      paymentMethod,
      pickupNote,
    }),
  );

  window.location.href = "orders.php";
});

