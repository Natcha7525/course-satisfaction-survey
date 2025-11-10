// Grouped Bar Chart Example (ใหม่)
var ctx = document.getElementById("myNewBarChart");
var myNewBarChart = new Chart(ctx, {
  type: 'bar',
  data: {
    labels: ["ปวช", "ปวส", "ม.6"],
    datasets: [
      {
        label: "ชาย",
        backgroundColor: "#4e73df",
        hoverBackgroundColor: "#2e59d9",
        borderColor: "#4e73df",
        data: [1121, 1312, 625],
      },
      {
        label: "หญิง",
        backgroundColor: "#1cc88a",
        hoverBackgroundColor: "#17a673",
        borderColor: "#1cc88a",
        data: [500, 1620, 710],
      }
    ],
  },
  options: {
    maintainAspectRatio: false,
    layout: {
      padding: { left: 10, right: 15, top: 25, bottom: 0 }
    },
    scales: {
      xAxes: [{
        gridLines: { display: false, drawBorder: false },
        ticks: { maxTicksLimit: 6 },
        maxBarThickness: 30
      }],
      yAxes: [{
        ticks: {
          min: 0,
          max: 2000,
          maxTicksLimit: 5,
          padding: 10,
          callback: function(value) {
            return '$' + value.toLocaleString();
          }
        },
        gridLines: {
          color: "rgb(234, 236, 244)",
          zeroLineColor: "rgb(234, 236, 244)",
          drawBorder: false,
          borderDash: [2],
          zeroLineBorderDash: [2]
        }
      }]
    },
    legend: { display: true },
    tooltips: {
      mode: 'index',
      intersect: false,
      callbacks: {
        label: function(tooltipItem, chart) {
          var datasetLabel = chart.datasets[tooltipItem.datasetIndex].label || '';
          return datasetLabel + ': $' + tooltipItem.yLabel.toLocaleString();
        }
      }
    }
  }
});
