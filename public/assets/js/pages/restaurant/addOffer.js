// Check offer prices before showing the form as complete.
const offerForm = document.querySelector("#offerForm");

offerForm?.addEventListener("submit", (event) => {
  const originalPrice = Number(document.querySelector("#oldPrice")?.value);
  const rescuePrice = Number(document.querySelector("#newPrice")?.value);

  if (rescuePrice >= originalPrice) {
    event.preventDefault();
    alert("The rescue price must be lower than the original price.");
  }
});

