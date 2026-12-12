// seat_picker.js
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('seatBookingForm');
    if (!form) return;

    const checkboxes = document.querySelectorAll('.seat-checkbox');
    const selectedText = document.getElementById('selectedSeatsText');
    const totalPriceText = document.getElementById('totalPriceText');
    const ticketPrice = parseFloat(form.dataset.ticketPrice) || 0;

    function updateSummary() {
        const chosen = [];
        checkboxes.forEach(function (cb) {
            if (cb.checked) {
                chosen.push(cb.value);
            }
        });

        if (chosen.length === 0) {
            selectedText.textContent = 'Henüz seçilmedi';
            totalPriceText.textContent = '0.00 TL';
        } else {
            selectedText.textContent = chosen.join(', ');
            totalPriceText.textContent = (chosen.length * ticketPrice).toFixed(2) + ' TL';
        }
    }

    checkboxes.forEach(function (cb) {
        cb.addEventListener('change', updateSummary);
    });

    // İstemci tarafı doğrulama: Koltuk seçmeden gönderimi engelle
    form.addEventListener('submit', function (e) {
        const anyChecked = Array.from(checkboxes).some(cb => cb.checked);
        if (!anyChecked) {
            alert('Lütfen rezervasyon yapmak için en az bir boş koltuk seçin.');
            e.preventDefault();
        }
    });
});