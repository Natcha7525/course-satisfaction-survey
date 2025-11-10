document.addEventListener("DOMContentLoaded", function () {
    const labels = ["Airi Satou", "Angelica Ramos", "Ashton Cox"];
    const salaries = [162700, 1200000, 86000];
    const colors  = ['#4e73df', '#1cc88a', '#36b9cc'];

    // สร้างกราฟ
    new Chart(document.getElementById("myDonutChart"), {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: salaries,
                backgroundColor: colors,
                borderWidth: 0
            }]
        },
        options: {
            cutout: '70%',
            plugins: { legend: { display: false } }, // ปิด legend เดิม
            maintainAspectRatio: false
        }
    });

    // สร้างบาร์ข้อมูลขวา
    const listDiv = document.getElementById('salaryList');
    labels.forEach((name, i) => {
        const percent = (salaries[i] / salaries.reduce((a,b)=>a+b) * 100).toFixed(1);
        listDiv.innerHTML += `
          <div class="mb-3">
            <div class="d-flex justify-content-between">
              <span style="font-weight:bold">${name}</span>
              <span>$${salaries[i].toLocaleString()}</span>
            </div>
            <div class="progress" style="height:8px;">
              <div class="progress-bar" role="progressbar"
                   style="width:${percent}%; background-color:${colors[i]}"
                   aria-valuenow="${percent}" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
          </div>
        `;
    });
});
