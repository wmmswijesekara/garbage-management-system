// Navbar mobile toggle
const navToggle = document.getElementById('navToggle');
const navLinks  = document.querySelector('.nav-links');
if (navToggle && navLinks) {
    navToggle.addEventListener('click', () => navLinks.classList.toggle('open'));
}

// Auto-dismiss alerts after 5 seconds
document.querySelectorAll('.alert').forEach(alert => {
    setTimeout(() => {
        alert.style.transition = 'opacity .5s';
        alert.style.opacity = '0';
        setTimeout(() => alert.remove(), 500);
    }, 5000);
});

// Confirm delete
document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
        if (!confirm(el.dataset.confirm || 'Are you sure?')) e.preventDefault();
    });
});

// Dynamic schedule lookup – fetch schedules when area changes on schedule_pickup page
const areaSelect    = document.getElementById('area_id');
const scheduleSelect = document.getElementById('schedule_id');
const scheduleInfo  = document.getElementById('scheduleInfo');

if (areaSelect && scheduleSelect) {
    areaSelect.addEventListener('change', () => {
        const areaId = areaSelect.value;
        scheduleSelect.innerHTML = '<option value="">Loading...</option>';
        scheduleSelect.disabled = true;

        fetch(`${window.APP_BASE_URL}ajax/get_schedules.php?area_id=${encodeURIComponent(areaId)}`)
            .then(r => r.json())
            .then(data => {
                scheduleSelect.innerHTML = '<option value="">-- Select a Schedule --</option>';
                data.forEach(s => {
                    const opt = document.createElement('option');
                    opt.value = s.schedule_id;
                    opt.textContent = `${s.collection_day} at ${s.collection_time} (${s.frequency})`;
                    scheduleSelect.appendChild(opt);
                });
                scheduleSelect.disabled = false;
            })
            .catch(() => {
                scheduleSelect.innerHTML = '<option value="">Error loading schedules</option>';
                scheduleSelect.disabled = false;
            });
    });

    // Show info box when schedule is selected
    scheduleSelect.addEventListener('change', () => {
        if (scheduleInfo) {
            const selected = scheduleSelect.options[scheduleSelect.selectedIndex];
            if (scheduleSelect.value) {
                scheduleInfo.style.display = 'flex';
                scheduleInfo.querySelector('span').textContent =
                    'Selected: ' + selected.textContent;
            } else {
                scheduleInfo.style.display = 'none';
            }
        }
    });
}

// Trigger area change on page load if area is pre-selected (edit form)
if (areaSelect && areaSelect.value) {
    areaSelect.dispatchEvent(new Event('change'));
}

// Form validation highlight
document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', () => {
        form.querySelectorAll('[required]').forEach(field => {
            if (!field.value.trim()) field.classList.add('is-invalid');
            else field.classList.remove('is-invalid');
        });
    });
});
