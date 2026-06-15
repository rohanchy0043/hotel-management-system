import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import interactionPlugin from '@fullcalendar/interaction';

document.documentElement.classList.add('has-js');

document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    if (!(toggle instanceof HTMLButtonElement)) {
        return;
    }

    const inputId = toggle.getAttribute('aria-controls');
    const input = inputId ? document.getElementById(inputId) : null;
    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    const showIcon = toggle.querySelector('[data-password-show-icon]');
    const hideIcon = toggle.querySelector('[data-password-hide-icon]');

    toggle.addEventListener('click', () => {
        const isVisible = input.type === 'password';

        input.type = isVisible ? 'text' : 'password';
        toggle.setAttribute('aria-label', isVisible ? 'Hide password' : 'Show password');
        toggle.setAttribute('aria-pressed', String(isVisible));
        showIcon?.toggleAttribute('hidden', isVisible);
        hideIcon?.toggleAttribute('hidden', !isVisible);
    });
});

window.Alpine = Alpine;
Alpine.start();

const menuButton = document.querySelector('[data-menu-toggle]');
const menu = document.querySelector('[data-menu]');

menuButton?.addEventListener('click', () => {
    const expanded = menuButton.getAttribute('aria-expanded') === 'true';
    menuButton.setAttribute('aria-expanded', String(!expanded));
    menu?.classList.toggle('is-open', !expanded);
});

document.querySelectorAll('[data-check-in]').forEach((checkIn) => {
    checkIn.addEventListener('change', () => {
        const checkOut = document.querySelector(checkIn.dataset.checkIn);
        if (checkOut instanceof HTMLInputElement) {
            checkOut.min = checkIn.value;
            if (checkOut.value && checkOut.value <= checkIn.value) {
                checkOut.value = '';
            }
        }
    });
});

if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });
    document.querySelectorAll('.reveal').forEach((element) => observer.observe(element));
} else {
    document.querySelectorAll('.reveal').forEach((element) => element.classList.add('is-visible'));
}

const chartCanvas = document.querySelector('[data-revenue-chart]');
if (chartCanvas instanceof HTMLCanvasElement) {
    new Chart(chartCanvas, {
        type: 'bar',
        data: {
            labels: JSON.parse(chartCanvas.dataset.labels || '[]'),
            datasets: [{
                data: JSON.parse(chartCanvas.dataset.values || '[]'),
                backgroundColor: '#7c876f',
                borderRadius: 2,
                maxBarThickness: 34,
            }],
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, grid: { color: '#ecece7' }, ticks: { maxTicksLimit: 5 } },
            },
        },
    });
}

const calendarElement = document.querySelector('[data-reservation-calendar]');
if (calendarElement instanceof HTMLElement) {
    const calendar = new Calendar(calendarElement, {
        plugins: [dayGridPlugin, interactionPlugin],
        initialView: 'dayGridMonth',
        height: 'auto',
        dayMaxEvents: true,
        events: async (range, success, failure) => {
            const query = new URLSearchParams({ start: range.startStr, end: range.endStr });
            try {
                const response = await fetch(`${calendarElement.dataset.eventsUrl}?${query}`, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!response.ok) {
                    throw new Error(`Reservation calendar request failed (${response.status}).`);
                }
                success(await response.json());
            } catch (error) {
                failure(error);
            }
        },
    });
    calendar.render();
}
