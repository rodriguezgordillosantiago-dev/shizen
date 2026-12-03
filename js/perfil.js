(function () {
  const tabs = document.querySelectorAll('[role="tab"]');
  const panels = document.querySelectorAll('[role="tabpanel"]');

  tabs.forEach(function (tab) {
    tab.addEventListener("click", function () {
      tabs.forEach(function (item) {
        item.setAttribute("aria-selected", String(item === tab));
      });
      panels.forEach(function (panel) {
        panel.hidden = panel.id !== tab.getAttribute("aria-controls");
      });
    });
  });
})();

const editProfileModal = document.getElementById("editProfileModal");

function openEditModal() {
  if (!editProfileModal) return;
  editProfileModal.classList.add("open");
  editProfileModal.setAttribute("aria-hidden", "false");
}

function closeEditModal() {
  if (!editProfileModal) return;
  editProfileModal.classList.remove("open");
  editProfileModal.setAttribute("aria-hidden", "true");
}

function handleModalOverlay(event) {
  if (event.target === editProfileModal) closeEditModal();
}

document.addEventListener("keydown", function (event) {
  if (event.key === "Escape" && editProfileModal && editProfileModal.classList.contains("open")) {
    closeEditModal();
  }
});
