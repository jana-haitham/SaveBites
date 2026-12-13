(() => {
  const detailsDialog = document.getElementById("restaurant-details-dialog");
  const decisionDialog = document.getElementById("decision-dialog");
  const decisionForm = decisionDialog?.querySelector("form");

  if (!detailsDialog || !decisionDialog || !decisionForm) {
    return;
  }

  const byId = (id) => document.getElementById(id);
  const decisionId = byId("decision-restaurant-id");
  const decisionAction = byId("decision-action");
  const decisionTitle = byId("decision-title");
  const decisionSubtitle = byId("decision-subtitle");
  const decisionMessage = byId("decision-message");
  const decisionSubmit = byId("decision-submit");
  const reasonField = byId("rejection-reason-field");
  const rejectionReason = byId("rejection-reason");
  const detailsActions = byId("details-actions");
  let activeRestaurantId = "";
  let activeRestaurantName = "";

  const openDecision = (action, restaurantId, restaurantName) => {
    activeRestaurantId = restaurantId;
    activeRestaurantName = restaurantName;
    decisionId.value = restaurantId;
    decisionAction.value = action;
    rejectionReason.value = "";

    const rejecting = action === "reject";
    decisionTitle.textContent = rejecting ? "Reject this application?" : "Approve this restaurant?";
    decisionSubtitle.textContent = restaurantName;
    decisionMessage.textContent = rejecting
      ? "This restaurant will not be able to access its dashboard or publish food listings."
      : "The restaurant owner will be able to access their dashboard and publish food listings.";
    decisionSubmit.textContent = rejecting ? "Confirm rejection" : "Confirm approval";
    decisionSubmit.classList.toggle("confirm-reject", rejecting);
    decisionSubmit.classList.toggle("confirm-approve", !rejecting);
    reasonField.hidden = !rejecting;

    if (detailsDialog.open) {
      detailsDialog.close();
    }
    decisionDialog.showModal();
  };

  document.querySelectorAll("[data-open-details]").forEach((button) => {
    button.addEventListener("click", () => {
      const source = [...document.querySelectorAll("[data-restaurant-details]")].find(
        (element) => element.dataset.restaurantDetails === button.dataset.restaurantId,
      );
      if (!source) {
        return;
      }

      const value = (name) => source.dataset[name] || "Not provided";
      const status = source.dataset.status || "pending";
      activeRestaurantId = button.dataset.restaurantId || "";
      activeRestaurantName = value("name");

      byId("details-name").textContent = value("name");
      byId("details-owner").textContent = value("owner");
      byId("details-email").textContent = value("email");
      byId("details-owner-phone").textContent = value("ownerPhone");
      byId("details-restaurant-phone").textContent = value("restaurantPhone");
      const address = (source.dataset.address || "").trim();
      const mapUrl = source.dataset.mapUrl || "";
      const addressLink = byId("details-address");
      const mapLink = byId("details-address-map");
      addressLink.textContent = address || "Location unavailable";
      mapLink.hidden = !mapUrl;
      if (mapUrl) {
        addressLink.href = mapUrl;
        mapLink.href = mapUrl;
      } else {
        addressLink.removeAttribute("href");
        mapLink.removeAttribute("href");
      }
      byId("details-description").textContent = value("description");
      byId("details-pickup").textContent = value("pickup");
      byId("details-created").textContent = value("created");

      const statusBadge = byId("details-status");
      statusBadge.className = `status-badge ${status}`;
      statusBadge.textContent = status;

      const historyStatus = byId("details-history-status");
      if (status === "approved") {
        historyStatus.textContent = source.dataset.approved
          ? `Approved on ${source.dataset.approved}`
          : "Application approved";
      } else if (status === "rejected") {
        historyStatus.textContent = "Application rejected";
      } else {
        historyStatus.textContent = "Waiting for administrator review";
      }

      const rejection = source.dataset.reason || "";
      const reasonNote = byId("details-reason");
      reasonNote.textContent = rejection ? `Reason: ${rejection}` : "";
      reasonNote.hidden = status !== "rejected" || !rejection;
      detailsActions.hidden = status !== "pending";
      detailsDialog.showModal();
    });
  });

  document.querySelectorAll("[data-decision]").forEach((button) => {
    button.addEventListener("click", () => {
      openDecision(
        button.dataset.decision,
        button.dataset.restaurantId,
        button.dataset.restaurantName || "this restaurant",
      );
    });
  });

  document.querySelectorAll("[data-details-decision]").forEach((button) => {
    button.addEventListener("click", () => {
      openDecision(button.dataset.detailsDecision, activeRestaurantId, activeRestaurantName);
    });
  });

  document.querySelectorAll("[data-close-dialog]").forEach((button) => {
    button.addEventListener("click", () => {
      button.closest("dialog")?.close();
    });
  });

  [detailsDialog, decisionDialog].forEach((dialog) => {
    dialog.addEventListener("click", (event) => {
      if (event.target === dialog) {
        dialog.close();
      }
    });
  });
})();
