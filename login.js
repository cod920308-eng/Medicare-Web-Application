const container = document.getElementById('container');
const registerBtn = document.getElementById('register');
const loginBtn = document.getElementById('login');

registerBtn.addEventListener('click', () => {
    container.classList.add("active");
});

loginBtn.addEventListener('click', () => {
    container.classList.remove("active");
});

// login.js — attach indicator behaviour separately for each .social-icons group
document.querySelectorAll('.social-icons').forEach((group) => {
  const labels = Array.from(group.querySelectorAll('label'));
  const indicator = group.querySelector('.role-indicator');

  // safety: if no indicator or no labels, skip
  if (!indicator || labels.length === 0) return;

  // set initial indicator under first label
  const placeIndicator = (labelEl) => {
    const labelRect = labelEl.getBoundingClientRect();
    const parentRect = group.getBoundingClientRect();
    const offset = labelRect.left - parentRect.left;
    indicator.style.transform = `translateX(${offset}px)`;
    indicator.style.width = `${labelRect.width}px`;
  };

  // initialize on load (place under first label)
  placeIndicator(labels[0]);
  // optional: add an 'active' class to first label for styling
  labels.forEach((l) => l.classList.remove('active'));
  labels[0].classList.add('active');

  labels.forEach((label) => {
    label.addEventListener('click', (e) => {
      labels.forEach((l) => l.classList.remove('active'));
      e.target.classList.add('active');
      placeIndicator(e.target);
    });
  });

  // keep indicator position on resize
  window.addEventListener('resize', () => {
    const active = group.querySelector('label.active') || labels[0];
    placeIndicator(active);
  });
});


const roleLabels = document.querySelectorAll(".sign-in .social-icons label");
const registerBtn2 = document.getElementById("register"); // the toggle right button
const doc1 = document.getElementById("h1");
const docp = document.getElementById("doc");

roleLabels.forEach(label => {
    label.addEventListener("click", () => {
        // remove active class from every label
        roleLabels.forEach(l => l.classList.remove("active"));
        label.classList.add("active");

        const selectedRole = label.textContent.trim();

      if (selectedRole === "Patient") {
            registerBtn2.style.display = "inline-block";  // Show register
            doc1.innerText = "Register your patient now";
            docp.innerText = "Register with your personal details to use all of site features";
        } else if (selectedRole === "Doctor") {
            registerBtn2.style.display = "none";  // Hide register
            doc1.innerText = "Welcome Back Doctor !";
            docp.innerText = "Login with your given username and password to access your user acount";
        } else if (selectedRole === "Admin") {
            registerBtn2.style.display = "none";  // Hide register
            doc1.innerText = "Welcome Back Admin !";
            docp.innerText = "Login with your credentials to acess your user account";
        }
    });
    doc1.style.marginTop
});




