// public/js/main.js
document.querySelectorAll('.role-btn').forEach(btn=>{
  btn.addEventListener('click', ()=> {
    const role = btn.dataset.role;
    document.getElementById('roleInput').value = role;
    if (role === 'super_admin') {
      document.getElementById('email').value = 'digital@srivenkateshwara.edu.in';
      document.getElementById('password').value = 'Best@2025';
    } else if (role === 'management') {
      document.getElementById('email').value = 'management@srivenkateshwara.edu.in';
      document.getElementById('password').value = 'Best@2025';
    }
  });
});
const roleButtons = document.querySelectorAll(".role-btn");
const roleInput = document.getElementById("roleInput");

roleButtons.forEach(btn => {
    btn.addEventListener("click", () => {

        // Remove active from all
        roleButtons.forEach(b => b.classList.remove("active"));

        // Add active to clicked one
        btn.classList.add("active");

        // Set hidden input value
        roleInput.value = btn.dataset.role;
    });
});
