
function updateStatus(apptId, newStatus) {
    if (!confirm(`Are you sure you want to change status to "${newStatus}"?`)) return;

    fetch('admin_appointment_action.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'appt_id=${apptId}&status=${newStatus}}
    })
    .then(r => r.text())
    .then(response => {
        if (response.includes("success")) {
            location.reload(); // Refresh to see updated status
        } else {
            alert("Error: " + response);
        }
    });
}

function filterAppointments() {
    const filter = document.getElementById("statusFilter").value.toLowerCase();
    const rows = document.querySelectorAll("#adminApptBody tr");

    rows.forEach(row => {
        const status = row.getAttribute("data-status");
        if (filter === "all" || status === filter) {
            row.style.display = "";
        } else {
            row.style.display = "none";
        }
    });
}
