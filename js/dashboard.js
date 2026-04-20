// Sample data for demonstration
const trafficData = {
    labels: ['Downtown', 'North Zone', 'South Zone', 'East Zone', 'West Zone'],
    values: [1245, 892, 756, 1034, 678]
};

const airQualityData = {
    labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
    values: [82, 78, 75, 79, 72, 68, 65]
};

const energyData = {
    labels: ['Residential', 'Commercial', 'Industrial', 'Transportation', 'Public Services'],
    values: [145, 98, 76, 45, 32]
};

const populationData = {
    labels: ['2019', '2020', '2021', '2022', '2023', '2024'],
    values: [850000, 875000, 902000, 928000, 955000, 982000]
};

// Initialize all charts
document.addEventListener('DOMContentLoaded', function() {
    initTrafficChart();
    initAirQualityChart();
    initEnergyChart();
    initPopulationChart();
    startRealTimeUpdates();
});

function initTrafficChart() {
    const ctx = document.getElementById('trafficChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: trafficData.labels,
            datasets: [{
                label: 'Vehicles per hour',
                data: trafficData.values,
                backgroundColor: 'rgba(102, 126, 234, 0.6)',
                borderColor: 'rgba(102, 126, 234, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Vehicles'
                    }
                }
            }
        }
    });
}

function initAirQualityChart() {
    const ctx = document.getElementById('airQualityChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: airQualityData.labels,
            datasets: [{
                label: 'Air Quality Index (AQI)',
                data: airQualityData.values,
                backgroundColor: 'rgba(118, 75, 162, 0.2)',
                borderColor: 'rgba(118, 75, 162, 1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'AQI Value'
                    }
                }
            }
        }
    });
}

function initEnergyChart() {
    const ctx = document.getElementById('energyChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: energyData.labels,
            datasets: [{
                data: energyData.values,
                backgroundColor: [
                    'rgba(102, 126, 234, 0.8)',
                    'rgba(118, 75, 162, 0.8)',
                    'rgba(76, 175, 80, 0.8)',
                    'rgba(255, 152, 0, 0.8)',
                    'rgba(244, 67, 54, 0.8)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
}

function initPopulationChart() {
    const ctx = document.getElementById('populationChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: populationData.labels,
            datasets: [{
                label: 'Population',
                data: populationData.values,
                backgroundColor: 'rgba(76, 175, 80, 0.2)',
                borderColor: 'rgba(76, 175, 80, 1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            scales: {
                y: {
                    beginAtZero: false,
                    title: {
                        display: true,
                        text: 'Population'
                    },
                    ticks: {
                        callback: function(value) {
                            return (value / 1000) + 'k';
                        }
                    }
                }
            }
        }
    });
}

// Real-time data updates
function startRealTimeUpdates() {
    // Update traffic value every 5 seconds
    setInterval(updateTrafficValue, 5000);
    // Update AQI every 8 seconds
    setInterval(updateAQIValue, 8000);
    // Update energy usage every 10 seconds
    setInterval(updateEnergyValue, 10000);
    // Update water consumption every 12 seconds
    setInterval(updateWaterValue, 12000);
}

function updateTrafficValue() {
    const trafficElement = document.getElementById('trafficValue');
    if (trafficElement) {
        const newValue = generateRandomData(1200, 1800);
        trafficElement.textContent = newValue;
        
        // Add animation effect
        trafficElement.style.transform = 'scale(1.1)';
        setTimeout(() => {
            trafficElement.style.transform = 'scale(1)';
        }, 300);
    }
}

function updateAQIValue() {
    const aqiElement = document.getElementById('aqiValue');
    if (aqiElement) {
        const newValue = generateRandomData(60, 95);
        aqiElement.textContent = newValue;
        
        // Update alert based on AQI
        if (newValue > 80) {
            addAlert('warning', 'Air quality is moderate-high. Sensitive groups should limit outdoor activities.');
        } else if (newValue < 65) {
            addAlert('success', 'Air quality is good! Perfect weather for outdoor activities.');
        }
        
        // Add animation effect
        aqiElement.style.transform = 'scale(1.1)';
        setTimeout(() => {
            aqiElement.style.transform = 'scale(1)';
        }, 300);
    }
}

function updateEnergyValue() {
    const energyElement = document.getElementById('energyValue');
    if (energyElement) {
        const newValue = generateRandomData(320, 380);
        energyElement.textContent = newValue;
        
        // Add animation effect
        energyElement.style.transform = 'scale(1.1)';
        setTimeout(() => {
            energyElement.style.transform = 'scale(1)';
        }, 300);
    }
}

function updateWaterValue() {
    const waterElement = document.getElementById('waterValue');
    if (waterElement) {
        const newValue = generateRandomData(850, 950);
        waterElement.textContent = newValue;
        
        // Add animation effect
        waterElement.style.transform = 'scale(1.1)';
        setTimeout(() => {
            waterElement.style.transform = 'scale(1)';
        }, 300);
    }
}

function addAlert(type, message) {
    const alertsContainer = document.getElementById('alertsContainer');
    if (alertsContainer) {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type}`;
        
        let icon = '';
        if (type === 'warning') icon = '<i class="fas fa-exclamation-triangle"></i>';
        else if (type === 'success') icon = '<i class="fas fa-check-circle"></i>';
        else icon = '<i class="fas fa-info-circle"></i>';
        
        alertDiv.innerHTML = `${icon}<span>${message}</span>`;
        alertsContainer.insertBefore(alertDiv, alertsContainer.firstChild);
        
        // Remove alert after 10 seconds
        setTimeout(() => {
            alertDiv.remove();
        }, 10000);
    }
}

function generateRandomData(min, max) {
    return Math.floor(Math.random() * (max - min + 1)) + min;
}