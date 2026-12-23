// Ask before deleting a task
document.querySelectorAll('form[data-confirm]').forEach(form => {
  form.addEventListener('submit', event => {
    if (!confirm(form.dataset.confirm)) event.preventDefault();
  });
});

// Draw the charts from the data prepared by PHP (statistics page only)
const source = document.getElementById('chart-data');
if (source && window.Chart) {
  JSON.parse(source.textContent).forEach((data, i) => {
    new Chart(document.getElementById('c' + i), {
      type: i === 0 ? 'doughnut' : 'bar',
      data: {
        labels: Object.keys(data),
        datasets: [{
          label: 'Tasks',
          data: Object.values(data),
          backgroundColor: ['#ff3366', '#9575cd', '#81c784', '#ff99bb', '#ffd1e5']
        }]
      }
    });
  });
}
