const menuToggle = document.getElementById("menuToggle");
const navMenu = document.getElementById("navMenu");

if (menuToggle && navMenu) {
  menuToggle.addEventListener("click", () => {
    navMenu.classList.toggle("active");
  });
}

function validateReservation(form) {
  const pickupInput = form.querySelector('input[name="pickup"]');
  const dropoffInput = form.querySelector('input[name="dropoff"]');

  if (!pickupInput || !dropoffInput) {
    return true;
  }

  const pickup = pickupInput.value;
  const dropoff = dropoffInput.value;

  if (!pickup || !dropoff) {
    alert("Isi tanggal pick-up dan drop-off dulu.");
    return false;
  }

  if (new Date(dropoff) < new Date(pickup)) {
    alert("Tanggal drop-off tidak boleh lebih kecil dari pick-up.");
    return false;
  }

  return true;
}

["reservationForm", "reservationFormHome"].forEach((id) => {
  const form = document.getElementById(id);
  if (form) {
    form.addEventListener("submit", (event) => {
      if (!validateReservation(form)) {
        event.preventDefault();
      }
    });
  }
});
