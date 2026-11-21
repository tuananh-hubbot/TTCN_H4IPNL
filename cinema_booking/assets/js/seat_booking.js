const selectedSeats = new Map();
const seatButtons = document.querySelectorAll('.seat.available');
const displaySeats = document.getElementById('displaySeats');
const displayTotal = document.getElementById('displayTotal');
const selectedSeatsInput = document.getElementById('selectedSeatsInput');
const btnSubmit = document.getElementById('btnSubmit');

seatButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
        const seatId = btn.dataset.id;
        const seatCode = btn.dataset.code;
        const price = Number(btn.dataset.price);

        if (selectedSeats.has(seatId)) {
            selectedSeats.delete(seatId);
            btn.classList.remove('selected');
        } else {
            selectedSeats.set(seatId, { code: seatCode, price: price });
            btn.classList.add('selected');
        }

        renderSummary();
    });
});

function renderSummary() {
    const codes = [];
    let total = 0;

    selectedSeats.forEach((item) => {
        codes.push(item.code);
        total += item.price;
    });

    displaySeats.textContent = codes.length > 0 ? codes.join(', ') : 'Chưa chọn';
    displayTotal.textContent = total.toLocaleString('vi-VN') + ' đ';
    selectedSeatsInput.value = Array.from(selectedSeats.keys()).join(',');
    btnSubmit.disabled = selectedSeats.size === 0;
}   