const roleInputs = [...document.querySelectorAll('input[name="role"]')];
const restaurantFields = document.querySelector("#restaurant-fields");
const registerSubtitle = document.querySelector("#register-subtitle");
const registerSubmitLabel = document.querySelector("#register-submit span");
const restaurantControls = restaurantFields?.querySelectorAll("input, textarea");
const passwordInput = document.querySelector("#password");
const strengthMeter = document.querySelector("#password-strength");
const strengthLabel = strengthMeter?.querySelector(".strength-label");
const termsDialog = document.querySelector("#terms-dialog");

document.querySelector("[data-open-terms]")?.addEventListener("click", (event) => {
  event.preventDefault();
  if (termsDialog instanceof HTMLDialogElement) termsDialog.showModal();
});

document.querySelectorAll("[data-close-terms]").forEach((button) => {
  button.addEventListener("click", () => {
    if (termsDialog instanceof HTMLDialogElement) termsDialog.close();
  });
});

termsDialog?.addEventListener("click", (event) => {
  if (event.target === termsDialog && termsDialog instanceof HTMLDialogElement) {
    termsDialog.close();
  }
});

const updateRole = (animate = true) => {
  if (!restaurantFields) return;

  const isRestaurant =
    document.querySelector('input[name="role"]:checked')?.value === "restaurant";
  restaurantControls?.forEach((field) => {
    field.required = isRestaurant;
  });

  if (isRestaurant) {
    restaurantFields.hidden = false;
    if (animate) {
      restaurantFields.classList.remove("is-visible");
      restaurantFields.style.maxHeight = "0px";
      restaurantFields.style.opacity = "0";
      restaurantFields.offsetHeight;
      restaurantFields.classList.add("is-visible");
      restaurantFields.style.maxHeight = `${restaurantFields.scrollHeight}px`;
      restaurantFields.style.opacity = "1";
    } else {
      restaurantFields.classList.add("is-visible");
      restaurantFields.style.maxHeight = "none";
      restaurantFields.style.opacity = "1";
    }

    if (registerSubtitle) {
      registerSubtitle.textContent =
        "Your application will be reviewed before portal access.";
    }
    if (registerSubmitLabel) {
      registerSubmitLabel.textContent = "Submit restaurant application";
    }
    return;
  }

  if (restaurantFields.hidden) {
    restaurantFields.classList.remove("is-visible");
    restaurantFields.style.maxHeight = "0px";
    restaurantFields.style.opacity = "0";
  } else if (animate) {
    restaurantFields.style.maxHeight = `${restaurantFields.scrollHeight}px`;
    restaurantFields.offsetHeight;
    restaurantFields.classList.remove("is-visible");
    restaurantFields.style.maxHeight = "0px";
    restaurantFields.style.opacity = "0";
    window.setTimeout(() => {
      if (!restaurantFields.classList.contains("is-visible")) {
        restaurantFields.hidden = true;
      }
    }, 320);
  } else {
    restaurantFields.classList.remove("is-visible");
    restaurantFields.hidden = true;
    restaurantFields.style.maxHeight = "0px";
    restaurantFields.style.opacity = "0";
  }

  if (registerSubtitle) {
    registerSubtitle.textContent = "Save more. Waste less.";
  }
  if (registerSubmitLabel) {
    registerSubmitLabel.textContent = "Create customer account";
  }
};

roleInputs.forEach((input) => {
  input.addEventListener("change", () => updateRole());
});
restaurantFields?.addEventListener("transitionend", (event) => {
  if (
    event.propertyName === "max-height" &&
    restaurantFields.classList.contains("is-visible")
  ) {
    restaurantFields.style.maxHeight = "none";
  }
});
updateRole(false);

document.querySelectorAll(".password-toggle").forEach((toggle) => {
  toggle.addEventListener("click", () => {
    const targetId = toggle.getAttribute("aria-controls");
    const input = targetId ? document.getElementById(targetId) : null;
    if (!(input instanceof HTMLInputElement)) return;

    const isVisible = input.type === "text";
    input.type = isVisible ? "password" : "text";
    toggle.setAttribute("aria-pressed", String(!isVisible));
    toggle.setAttribute("aria-label", isVisible ? "Show password" : "Hide password");
    input.focus();
  });
});

const passwordStrength = (password) => {
  if (password.length === 0) return 0;

  let score = 0;
  if (password.length >= 8) score += 1;
  if (/[a-z]/.test(password) && /[A-Z]/.test(password)) score += 1;
  if (/\d/.test(password)) score += 1;
  if (/[^A-Za-z0-9]/.test(password) || password.length >= 12) score += 1;
  return score;
};

const updatePasswordStrength = () => {
  if (!(passwordInput instanceof HTMLInputElement) || !strengthMeter || !strengthLabel) {
    return;
  }

  const score = passwordStrength(passwordInput.value);
  const descriptions = [
    "Use 8+ characters for a stronger password",
    "Weak — add more variety",
    "Fair — try adding numbers or symbols",
    "Good — a few more characters can help",
    "Strong password",
  ];
  strengthMeter.dataset.strength = String(score);
  strengthLabel.textContent = descriptions[score];
};

passwordInput?.addEventListener("input", updatePasswordStrength);
updatePasswordStrength();
