<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
<link rel="icon" href="favicon.png">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
<style>
/* ===== GENERAL ===== */
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f3f5f7;
}

/* ===== TOPBAR ===== */
#topbar {
    width: 100%;
    background: #0076ba;
    padding: 16px;
    color: white;
    font-size: 22px;
    font-weight: bold;
}

/* ===== LAYOUT ===== */
#layout {
    display: flex;
    height: calc(100vh - 60px);
}

/* ===== SIDEBAR ===== */
#sidebar {
    width: 240px;
    background: #222;
    color: #eee;
    padding: 20px 0;
    overflow-y: auto;
}

.side-item,
#system-box {
    padding: 14px 20px;
    cursor: pointer;
    font-size: 16px;
}

.side-item:hover,
#system-box:hover {
    background: #333;
}

.side-active {
    background: #0076ba !important;
}

#system-box i {
    float: right;
}

#dropdown {
    display: none;
    flex-direction: column;
    background: #111;
}

.drop-item {
    padding: 12px 40px;
    cursor: pointer;
    color: #ccc;
}

.drop-item:hover {
    background: #222;
}

/* ===== CONTENT ===== */
#content {
    flex: 1;
    padding: 30px;
    overflow-y: auto;
}

/* ===== SECTION TITLES ===== */
.section-title {
    font-size: 24px;
    font-weight: bold;
    margin-bottom: 15px;
    color: #333;
}

/* ===== CARDS ===== */
.cards {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.card {
    flex: 1;
    min-width: 200px;
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    text-align: center;
}

.card h3 {
    margin-bottom: 10px;
    color: #0076ba;
}

/* ===== TABLE ===== */
table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    margin-top: 20px;
    border-radius: 10px;
    overflow: hidden;
}

th {
    background: #0076ba;
    color: white;
    padding: 12px;
    font-size: 16px;
}

td {
    padding: 12px;
    border-bottom: 1px solid #eee;
}

tr:hover {
    background: #f2f8ff;
}

/* ===== BUTTONS ===== */
.btn {
    background: #0076ba;
    color: white;
    padding: 12px 18px;
    border: none;
    border-radius: 6px;
    font-size: 16px;
    margin-top: 20px;
    cursor: pointer;
    transition: 0.2s;
}

.btn:hover {
    background: #005c94;
}

/* ===== FORMS ===== */
.form input,
.form2 input,
.form textarea,
.form2 textarea,
.form select,
.form2 select {
    width: 300px;
    padding: 10px;
    margin: 8px 0 18px 0;
    border-radius: 6px;
    border: 1px solid #bbb;
    outline: none;
    font-size: 14px;
}

.form2 {
    background: white;
    padding: 20px;
    width: 350px;
    border-radius: 10px;
    margin-bottom: 30px;
    box-shadow: 0 3px 8px rgba(0,0,0,0.1);
}

.form label,
.form2 label {
    font-weight: bold;
    color: #333;
}

/* ===== INPUT FOCUS ===== */
input:focus,
textarea:focus,
select:focus {
    outline: none;
    border: 1px solid #0076ba;
}

/* ===== SEARCH INPUT ===== */
#searchInput {
    width: 300px;
    padding: 10px;
    margin-bottom: 15px;
    border: 1px solid #bbb;
    border-radius: 6px;
}

/* ===== SUB SECTION ===== */
.sub-section h3 {
    margin-top: 30px;
    margin-bottom: 10px;
    color: #0076ba;
}

.uinput {
    border-radius: 6px;
    padding-left: 10px;
}

/* ===== WEBSITE SETTINGS ===== */
#websiteSettingsSection .settings-box {
    background: white;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

#websiteSettingsSection h3 {
    margin-bottom: 10px;
    color: #0076ba;
}

#websiteSettingsSection label {
    display: block;
    margin-top: 10px;
    font-weight: 600;
}

#websiteSettingsSection input,
#websiteSettingsSection select,
#websiteSettingsSection textarea {
    width: 100%;
    padding: 10px;
    margin-top: 4px;
    border-radius: 8px;
    border: 1px solid #ccc;
    font-size: 14px;
}

#websiteSettingsSection .btn {
    background: #0076ba;
    color: white;
    padding: 12px 20px;
    border-radius: 10px;
    border: none;
    font-weight: bold;
    cursor: pointer;
    margin-top: 10px;
    width: 200px;
}

#websiteSettingsSection .btn:hover {
    background: #005f95;
}

/* ===== SYSTEM LOGS ===== */
.log-controls {
    background: white;
    padding: 15px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.08);
    margin-bottom: 20px;
}

.log-controls label {
    font-weight: 600;
}

.log-table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.log-table th {
    background: #0076ba;
    color: white;
    padding: 12px;
    text-align: left;
}

.log-table td {
    padding: 12px;
    border-bottom: 1px solid #eee;
}

.tag {
    padding: 4px 8px;
    color: white;
    border-radius: 6px;
    font-size: 12px;
    font-weight: bold;
}

.tag.login { background: #3498db; }
.tag.activity { background: #2ecc71; }
.tag.warning { background: #e67e22; }
.tag.error { background: #e74c3c; }

</style>
</head>
<body>

<div id="topbar">Admin Dashboard</div>

<div id="layout">

    <!-- SIDEBAR -->
    <div id="sidebar">
        <div class="side-item side-active">Overview</div>
        <div class="side-item">Add Doctors</div>
        <div class="side-item">Add Patients</div>
        <div class="side-item">Services Management</div>

        <div id="system-box">
            System Oversee 
            <i class="fa fa-caret-down"></i>
        </div>

        <div id="dropdown">
            <div class="drop-item">Oversee System Operations</div>
            <div class="drop-item">Manage Users</div>
            <div class="drop-item">Website Settings</div>
            <div class="drop-item">System Logs</div>
        </div>

        <div class="side-item">Log out &nbsp; <i class="fa fa-sign-out" style="font-size:18px"></i></div>
    </div>

    <!-- CONTENT -->
    <div id="content">

        <!-- OVERVIEW SECTION -->
        <div id="overviewSection">
            <div class="section-title">Overview</div>
            <div class="cards">
                <div class="card"><h3>Total Doctors</h3><p>12</p></div>
                <div class="card"><h3>Total Patients</h3><p>248</p></div>
                <div class="card"><h3>Appointments Today</h3><p>32</p></div>
                <div class="card"><h3>Pending Reports</h3><p>7</p></div>
            </div>

            <div class="section-title" style="margin-top: 30px;">Recent Activity</div>
            <table>
                <tr><th>Activity</th><th>Time</th></tr>
                <tr><td>New doctor registered</td><td>5 min ago</td></tr>
                <tr><td>Patient booked appointment</td><td>20 min ago</td></tr>
                <tr><td>Medicine stock updated</td><td>1 hour ago</td></tr>
                <tr><td>System backup completed</td><td>2 hours ago</td></tr>
            </table>
            <button class="btn">View Full Report</button>
        </div>

        <!-- ADD DOCTOR -->
        <div id="doctorForm" style="display:none;">
            <div class="section-title">Add Doctor</div>
            <form class="form">
                <label>Doctor Name</label>
                <input type="text" placeholder="Enter doctor name" required>
                <label>Specialization</label>
                <input type="text" placeholder="Ex: Cardiologist" required>
                <label>Fees</label>
                <input type="number" placeholder="Enter consultation fee" required>
                <label>Availability</label>
                <input type="text" placeholder="Ex: Mon–Fri, 8am–4pm" required>
                <button class="btn" type="submit">Add Doctor</button>
            </form>
        </div>

        <!-- ADD PATIENT -->
        <div id="patientForm" style="display:none;">
            <div class="section-title">Add Patient</div>
            <form class="form">
                <label>Fullname</label><input type="text" name="fname" required>
                <label>Date of birth</label><input type="date" name="dob" required>
                <label>Gender</label><input type="text" name="sex" required>
                <label>NIC</label><input type="text" name="nic" required>
                <label>Email/Phone</label><input type="text" name="mailpho" required>
                <button class="btn" type="submit">Add Patient</button>
            </form>
        </div>

        <!-- SERVICES -->
        <div id="servicesSection" style="display:none;">
            <div class="section-title">Add New Service</div>
            <form class="form2">
                <label>Service Name</label>
                <input type="text" placeholder="Enter service name" required>
                <label>Description</label>
                <input type="text" placeholder="Enter description" required>
                <label>Category</label>
                <input type="text" placeholder="Enter category" required>
                <button class="btn" type="submit">Add Service</button>
            </form>
        </div>

        <!-- SYSTEM OPERATIONS -->
        <div id="systemOperationsSection" style="display:none;">
            <div class="section-title">System Operations</div>
            <p>View server status, scheduled tasks, backups, etc.</p>
        </div>

        <!-- MANAGE USERS -->
        <div id="manageUsersSection" style="display:none;">
            <div class="section-title">Manage Users</div>
            <form class="form">
                <label>Username</label><input type="text" placeholder="Enter username to delete">
                <label>Password</label><input type="password" placeholder="Enter password">
                <button class="btn">Delete User Account</button>
            </form>
        </div>

        <!-- WEBSITE SETTINGS -->
        <div id="websiteSettingsSection" style="display:none;">
            <div class="section-title">Website Settings</div>
            <div class="settings-box">
                <h3>General Settings</h3>
                <label>Website Name</label><input type="text" placeholder="Medicare Health System">
                <label>System Short Name</label><input type="text" placeholder="MHS">
                <label>Primary Contact Email</label><input type="email" placeholder="support@medicare.com">
                <label>Main Contact Number</label><input type="text" placeholder="+94 11 234 5678">
            </div>
        </div>

        <!-- SYSTEM LOGS -->
        <div id="systemLogsSection" style="display:none;">
            <div class="section-title">System Logs</div>
            <div class="log-controls">
                <label>Filter by Type:</label>
                <select id="logFilter">
                    <option value="all">All</option>
                    <option value="login">Login</option>
                    <option value="activity">Activity</option>
                    <option value="warning">Warning</option>
                    <option value="error">Error</option>
                </select>
                <label>Search:</label>
                <input type="text" id="logSearch" placeholder="Search logs...">
            </div>
            <table class="log-table">
                <thead>
                    <tr><th>Type</th><th>User</th><th>Action</th><th>Timestamp</th><th>IP</th></tr>
                </thead>
                <tbody id="logsBody">
                    <tr data-type="login"><td><span class="tag login">LOGIN</span></td><td>Admin</td><td>Logged in</td><td>2025-11-24 09:30</td><td>192.168.1.22</td></tr>
                    <tr data-type="activity"><td><span class="tag activity">ACTIVITY</span></td><td>Doctor John</td><td>Updated report</td><td>2025-11-24 10:05</td><td>192.168.1.45</td></tr>
                    <tr data-type="warning"><td><span class="tag warning">WARNING</span></td><td>System</td><td>Failed logins</td><td>2025-11-24 08:42</td><td>192.168.1.199</td></tr>
                    <tr data-type="error"><td><span class="tag error">ERROR</span></td><td>System</td><td>DB timeout</td><td>2025-11-24 07:20</td><td>192.168.1.200</td></tr>
                </tbody>
            </table>
        </div>

    </div>
</div>

<script>
function toggleDrop() {
    const drop = document.getElementById("dropdown");
    drop.style.display = (drop.style.display === "flex") ? "none" : "flex";
}

function showSection(section) {
    const sections = [
        "overviewSection",
        "doctorForm",
        "patientForm",
        "servicesSection",
        "systemOperationsSection",
        "manageUsersSection",
        "websiteSettingsSection",
        "systemLogsSection"
    ];
    sections.forEach(id => document.getElementById(id).style.display = "none");

    if(section === "overview") document.getElementById("overviewSection").style.display = "block";
    if(section === "doctor") document.getElementById("doctorForm").style.display = "block";
    if(section === "patient") document.getElementById("patientForm").style.display = "block";
    if(section === "services") document.getElementById("servicesSection").style.display = "block";
    if(section === "systemOps") document.getElementById("systemOperationsSection").style.display = "block";
    if(section === "manageUsers") document.getElementById("manageUsersSection").style.display = "block";
    if(section === "websiteSettings") document.getElementById("websiteSettingsSection").style.display = "block";
    if(section === "systemLogs") document.getElementById("systemLogsSection").style.display = "block";
}

// Sidebar clicks
document.querySelectorAll(".side-item").forEach(item => {
    item.addEventListener("click", () => {
        document.querySelectorAll(".side-item").forEach(i => i.classList.remove("side-active"));
        item.classList.add("side-active");
        const text = item.innerText.trim();
        if(text==="Overview") showSection("overview");
        if(text==="Add Doctors") showSection("doctor");
        if(text==="Add Patients") showSection("patient");
        if(text==="Services Management") showSection("services");
    });
});

// System Oversee dropdown
document.querySelectorAll(".drop-item").forEach(item => {
    item.addEventListener("click", () => {
        document.querySelectorAll(".drop-item").forEach(i => i.classList.remove("side-active"));
        item.classList.add("side-active");
        const text = item.innerText.trim();
        if(text==="Oversee System Operations") showSection("systemOps");
        if(text==="Manage Users") showSection("manageUsers");
        if(text==="Website Settings") showSection("websiteSettings");
        if(text==="System Logs") showSection("systemLogs");
    });
});

// Logs filter
const filterSelect = document.getElementById("logFilter");
const searchInput = document.getElementById("logSearch");
const logsBody = document.getElementById("logsBody");

function filterLogs() {
    const type = filterSelect.value.toLowerCase();
    const search = searchInput.value.toLowerCase();
    Array.from(logsBody.children).forEach(tr => {
        const t = tr.dataset.type;
        const txt = tr.innerText.toLowerCase();
        if((type==='all' || t===type) && txt.includes(search)) {
            tr.style.display='';
        } else tr.style.display='none';
    });
}

filterSelect.addEventListener("change", filterLogs);
searchInput.addEventListener("keyup", filterLogs);

// Dropdown toggle
document.getElementById("system-box").addEventListener("click", toggleDrop);

</script>
</body>
</html>
