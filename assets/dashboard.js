import Chart from 'chart.js/auto';

let currentDeviceId = null;
let chartInstance = null;
let pollingTimer = null;
let ledStateOn = false;

document.addEventListener('DOMContentLoaded', () => {
    const rootEl = document.getElementById('dashboard-root');
    if (!rootEl) return;

    currentDeviceId = rootEl.dataset.defaultDeviceId;
    if (!currentDeviceId) return;

    initializeChart();
    fetchTelemetryData();
    initializeEventListeners();

    // Start background telemetry polling
    pollingTimer = setInterval(fetchTelemetryData, 3000);
});

function initializeEventListeners() {
    // 1. Device list rows event listeners (Node Selection)
    document.querySelectorAll('.list-row').forEach(row => {
        row.addEventListener('click', () => {
            const deviceId = row.dataset.deviceId;
            selectDevice(deviceId, row);
        });
    });

    // 2. Indicator LED click listener
    const ledBtn = document.getElementById('led-toggle-btn');
    if (ledBtn) {
        ledBtn.addEventListener('click', () => {
            triggerCommand('toggle-led');
        });
    }

    // 3. Device reboot click listener
    const rebootBtn = document.getElementById('reboot-btn');
    if (rebootBtn) {
        rebootBtn.addEventListener('click', () => {
            triggerCommand('reboot');
        });
    }

    // 4. Reporting Interval click listener
    const intervalBtn = document.getElementById('interval-set-btn');
    if (intervalBtn) {
        intervalBtn.addEventListener('click', () => {
            changeInterval();
        });
    }

    // 5. Timeline sync trigger listener
    const syncBtn = document.getElementById('sync-btn');
    if (syncBtn) {
        syncBtn.addEventListener('click', () => {
            fetchTelemetryData();
        });
    }

    // 6. Search Input filter listener
    const searchInput = document.getElementById('node-search');
    if (searchInput) {
        searchInput.addEventListener('input', filterNodes);
    }

    // 7. Filter Tabs click listener
    document.querySelectorAll('.node-filter-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.node-filter-btn').forEach(b => {
                b.classList.remove('active', 'bg-teal-50', 'text-teal-700');
                b.classList.add('bg-slate-50', 'text-slate-500');
            });
            btn.classList.remove('bg-slate-50', 'text-slate-500');
            btn.classList.add('active', 'bg-teal-50', 'text-teal-700');
            
            filterNodes();
        });
    });
}

function selectDevice(deviceId, element) {
    document.querySelectorAll('.list-row').forEach(row => {
        row.classList.remove('active', 'bg-teal-50/20', 'border-teal-600', 'ring-2', 'ring-teal-600/10', 'shadow-[0_4px_12px_rgba(13,148,136,0.05)]');
        row.classList.add('bg-white', 'border-slate-100');
        
        const iconContainer = row.querySelector('.device-icon-container');
        if (iconContainer) {
            iconContainer.classList.remove('bg-teal-600', 'text-white');
            iconContainer.classList.add('bg-slate-50', 'text-teal-600');
        }
    });
    
    element.classList.remove('bg-white', 'border-slate-100');
    element.classList.add('active', 'bg-teal-50/20', 'border-teal-600', 'ring-2', 'ring-teal-600/10', 'shadow-[0_4px_12px_rgba(13,148,136,0.05)]');
    
    const activeIconContainer = element.querySelector('.device-icon-container');
    if (activeIconContainer) {
        activeIconContainer.classList.remove('bg-slate-50', 'text-teal-600');
        activeIconContainer.classList.add('bg-teal-600', 'text-white');
    }

    currentDeviceId = deviceId;

    if (chartInstance) {
        chartInstance.data.labels = [];
        chartInstance.data.datasets[0].data = [];
        chartInstance.data.datasets[1].data = [];
        chartInstance.update();
    }

    fetchTelemetryData();
}

function initializeChart() {
    const chartCanvas = document.getElementById('telemetryChart');
    if (!chartCanvas) return;

    const ctx = chartCanvas.getContext('2d');

    chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [
                {
                    label: 'Temperature (°C)',
                    data: [],
                    borderColor: '#0d9488',
                    backgroundColor: 'rgba(13, 148, 136, 0.05)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 1.5,
                    yAxisID: 'y'
                },
                {
                    label: 'Humidity (%)',
                    data: [],
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.05)',
                    fill: true,
                    tension: 0.35,
                    borderWidth: 1.5,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            scales: {
                x: {
                    grid: {
                        color: '#f1f2f4'
                    },
                    ticks: {
                        color: '#8a92a6',
                        font: {
                            family: 'Inter',
                            size: 11
                        }
                    }
                },
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    grid: {
                        color: '#f1f2f4'
                    },
                    ticks: {
                        color: '#0d9488',
                        font: {
                            family: 'Inter',
                            size: 11
                        },
                        callback: function(val) { return val + '°C'; }
                    },
                    min: 10,
                    max: 40
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    grid: {
                        drawOnChartArea: false
                    },
                    ticks: {
                        color: '#3b82f6',
                        font: {
                            family: 'Inter',
                            size: 11
                        },
                        callback: function(val) { return val + '%'; }
                    },
                    min: 20,
                    max: 90
                }
            },
            plugins: {
                legend: {
                    labels: {
                        color: '#1a1c1e',
                        font: {
                            family: 'Inter',
                            weight: '500',
                            size: 12
                        }
                    }
                }
            }
        }
    });
}

function fetchTelemetryData() {
    if (!currentDeviceId) return;

    fetch(`/api/device/${currentDeviceId}/telemetry`)
        .then(response => {
            if (!response.ok) throw new Error('API request failed');
            return response.json();
        })
        .then(data => {
            const activeNameEl = document.getElementById('active-device-name');
            if (activeNameEl) activeNameEl.textContent = data.name;

            const activeLastSeenEl = document.getElementById('active-device-last-seen');
            if (activeLastSeenEl) {
                const lastSeen = data.lastSeenAt ? new Date(data.lastSeenAt) : null;
                activeLastSeenEl.textContent = lastSeen
                    ? 'Updated: ' + lastSeen.toLocaleTimeString()
                    : 'Updated: Never';
            }

            syncStatusUI(data.deviceId, data.status);

            const latestVal = data.telemetry.length > 0 ? data.telemetry[data.telemetry.length - 1] : null;
            if (latestVal) {
                const tempVal = parseFloat(latestVal.temperature);
                const humVal = parseFloat(latestVal.humidity);

                const widgetTempEl = document.getElementById('widget-temp');
                const widgetHumEl = document.getElementById('widget-hum');
                const kpiTempEl = document.getElementById('kpi-avg-temp');
                const kpiHumEl = document.getElementById('kpi-avg-hum');

                if (widgetTempEl) widgetTempEl.textContent = tempVal.toFixed(1) + ' °C';
                if (widgetHumEl) widgetHumEl.textContent = humVal.toFixed(1) + ' %';
                if (kpiTempEl) {
                    kpiTempEl.textContent = tempVal.toFixed(1) + ' °C';
                    if (tempVal > 28.0) {
                        kpiTempEl.style.color = '#f97316'; // Warning color
                    } else {
                        kpiTempEl.style.color = '';
                    }
                }
                if (kpiHumEl) kpiHumEl.textContent = humVal.toFixed(1) + ' %';

                if (latestVal.led_status) {
                    syncLedToggleUI(latestVal.led_status === 'on');
                }
            } else {
                const widgetTempEl = document.getElementById('widget-temp');
                const widgetHumEl = document.getElementById('widget-hum');
                if (widgetTempEl) widgetTempEl.textContent = '--.- °C';
                if (widgetHumEl) widgetHumEl.textContent = '--.- %';
            }

            if (chartInstance && data.telemetry.length > 0) {
                const labels = data.telemetry.map(t => t.recordedAt);
                const temps = data.telemetry.map(t => t.temperature);
                const hums = data.telemetry.map(t => t.humidity);

                chartInstance.data.labels = labels;
                chartInstance.data.datasets[0].data = temps;
                chartInstance.data.datasets[1].data = hums;
                chartInstance.update();
            }
        })
        .catch(err => console.error('Error:', err));
}

function syncStatusUI(deviceId, status) {
    const statusBadge = document.getElementById(`sidebar-status-${deviceId}`);
    if (statusBadge) {
        statusBadge.className = `inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold ${status === 'online' ? 'bg-emerald-50 text-emerald-600' : 'bg-gray-100 text-gray-400'}`;
        const dot = statusBadge.querySelector('.status-dot');
        if (dot) {
            if (status === 'online') {
                dot.classList.add('animate-pulse');
            } else {
                dot.classList.remove('animate-pulse');
            }
        }
        const textEl = statusBadge.querySelector('.status-text');
        if (textEl) textEl.textContent = status.charAt(0).toUpperCase() + status.slice(1);
    }

    let onlineCount = 0;
    document.querySelectorAll('.list-row .inline-flex').forEach(badge => {
        if (badge.classList.contains('bg-emerald-50')) onlineCount++;
    });
    const kpiActiveEl = document.getElementById('kpi-active-devices');
    if (kpiActiveEl) {
        kpiActiveEl.innerHTML = `${onlineCount} <span class="text-xs font-medium text-slate-400">Online</span>`;
    }
}

function syncLedToggleUI(isOn) {
    ledStateOn = isOn;
    const ledBtn = document.getElementById('led-toggle-btn');
    if (ledBtn) {
        if (isOn) {
            ledBtn.className = 'w-full border-none rounded-full py-1.5 sm:py-2 px-3 sm:px-5 font-semibold text-[11px] sm:text-xs text-white bg-gradient-to-r from-teal-600 to-emerald-500 shadow-md shadow-teal-600/10 hover:opacity-95 cursor-pointer pill-toggle-btn on';
            ledBtn.textContent = 'LED: ON';
        } else {
            ledBtn.className = 'w-full border-none rounded-full py-1.5 sm:py-2 px-3 sm:px-5 font-semibold text-[11px] sm:text-xs text-slate-500 bg-gray-200/80 hover:bg-gray-300 cursor-pointer pill-toggle-btn off';
            ledBtn.textContent = 'LED: OFF';
        }
    }
}

function triggerCommand(commandName) {
    showToast(`Sending command: ${commandName}`, 'info');

    fetch(`/api/device/${currentDeviceId}/command`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ command: commandName })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast(`Device command executed.`, 'success');
            if (commandName === 'toggle-led') {
                syncLedToggleUI(!ledStateOn);
            }
        } else {
            showToast(`Command error: ${data.error}`, 'error');
        }
    })
    .catch(err => {
        showToast('Failed to contact device api.', 'error');
    });
}

function changeInterval() {
    const input = document.getElementById('reporting-interval');
    if (!input) return;
    const val = parseInt(input.value);

    if (isNaN(val) || val < 1 || val > 120) {
        showToast('Interval must be 1-120 seconds.', 'error');
        return;
    }

    showToast(`Configuring interval: ${val}s`, 'info');

    fetch(`/api/device/${currentDeviceId}/command`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ command: 'set-interval', interval: val })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast(`Interval changed to ${val}s.`, 'success');
        } else {
            showToast(`Error: ${data.error}`, 'error');
        }
    })
    .catch(() => showToast('Failed to contact device api.', 'error'));
}

function showToast(msg, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const toast = document.createElement('div');

    let borderTypeClass = 'border-emerald-500';
    let iconClass = 'fa-circle-check text-emerald-500';

    if (type === 'error') {
        borderTypeClass = 'border-red-500';
        iconClass = 'fa-circle-xmark text-red-500';
    } else if (type === 'info') {
        borderTypeClass = 'border-teal-500';
        iconClass = 'fa-circle-info text-teal-500';
    }

    toast.className = `flex items-center gap-3 p-3 px-4 bg-white border border-gray-100 rounded-lg shadow-lg text-slate-800 text-xs font-medium min-w-[280px] max-w-[400px] pointer-events-auto transition-all duration-250 ease-out border-l-4 ${borderTypeClass}`;
    toast.innerHTML = `<i class="fa-solid ${iconClass}"></i> <span>${msg}</span>`;
    container.appendChild(toast);

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-10px)';
        setTimeout(() => toast.remove(), 250);
    }, 3500);
}

function filterNodes() {
    const query = (document.getElementById('node-search')?.value || '').toLowerCase();
    const activeFilter = document.querySelector('.node-filter-btn.active')?.dataset.filter || 'all';
    
    document.querySelectorAll('.list-row').forEach(row => {
        const name = (row.querySelector('h4')?.textContent || '').toLowerCase();
        const id = (row.querySelector('p')?.textContent || '').toLowerCase();
        const isOnline = row.querySelector('.status-text')?.textContent.toLowerCase() === 'online';
        
        const matchesQuery = name.includes(query) || id.includes(query);
        const matchesFilter = activeFilter === 'all' || 
                              (activeFilter === 'online' && isOnline) || 
                              (activeFilter === 'offline' && !isOnline);
                              
        if (matchesQuery && matchesFilter) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}
