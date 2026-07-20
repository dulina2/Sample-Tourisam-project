import './bootstrap';
import Chart from 'chart.js/auto';
import Alpine from 'alpinejs';

window.Chart = Chart;

window.counterGroup = () => ({
    counters: { customers: 0, tours: 0, destinations: 0, vendors: 0 },
    targets: { customers: 12800, tours: 240, destinations: 72, vendors: 118 },
    start() {
        const duration = 1200;
        const started = performance.now();
        const tick = (now) => {
            const progress = Math.min((now - started) / duration, 1);
            Object.keys(this.targets).forEach((key) => {
                this.counters[key] = Math.floor(this.targets[key] * progress).toLocaleString();
            });
            if (progress < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    },
});

window.packageBrowser = ({ packages }) => ({
    packages,
    view: 'grid',
    sort: 'newest',
    loading: true,
    maxPrice: 600,
    maxDays: 10,
    selectedStyles: [],
    selected: null,
    styles: ['Culture', 'Nature', 'Adventure', 'Wellness', 'Wildlife', 'Food'],
    init() {
        setTimeout(() => { this.loading = false; }, 450);
    },
    get filtered() {
        return this.packages.filter((item) => {
            const styleMatch = this.selectedStyles.length === 0 || this.selectedStyles.includes(item.category);
            return item.price <= this.maxPrice && item.days <= this.maxDays && styleMatch;
        });
    },
    get sortedPackages() {
        return [...this.filtered].sort((a, b) => {
            if (this.sort === 'price') return a.price - b.price;
            if (this.sort === 'rating') return b.rating - a.rating;
            return 0;
        });
    },
    reset() {
        this.maxPrice = 600;
        this.maxDays = 10;
        this.selectedStyles = [];
        this.sort = 'newest';
    },
    quickView(item) {
        this.selected = item;
        const modalElement = document.getElementById('quickViewModal');
        if (modalElement && window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(modalElement).show();
        }
    },
});

window.bookingWidget = (basePrice) => ({
    date: '',
    travelers: 2,
    get total() {
        return (basePrice * this.travelers) + 24;
    },
});

window.checkoutFlow = () => ({
    step: 1,
    complete: false,
    steps: ['Travelers', 'Add-ons', 'Payment', 'Review'],
    selectedAddons: ['Airport pickup'],
    addons: [
        { name: 'Airport pickup', description: 'Private transfer on arrival', price: 45 },
        { name: 'Travel insurance', description: 'Partner coverage placeholder', price: 36 },
        { name: 'Premium hotel upgrade', description: 'Better room category when available', price: 120 },
        { name: 'Local food tasting', description: 'Curated dinner experience', price: 58 },
    ],
    get activeAddons() {
        return this.addons.filter((addon) => this.selectedAddons.includes(addon.name));
    },
    get total() {
        return 840 + 42 + this.activeAddons.reduce((sum, addon) => sum + addon.price, 0);
    },
});

window.Alpine = Alpine;
Alpine.start();

const revealItems = document.querySelectorAll('[data-animate]');
const revealObserver = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
        if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            revealObserver.unobserve(entry.target);
        }
    });
}, { threshold: 0.12 });
revealItems.forEach((item) => revealObserver.observe(item));

document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => {
    if (window.bootstrap) window.bootstrap.Tooltip.getOrCreateInstance(el);
});

document.querySelectorAll('[data-bs-target="#lightboxModal"]').forEach((button) => {
    button.addEventListener('click', () => {
        const image = button.getAttribute('data-image');
        const target = document.querySelector('#lightboxModal .lightbox-img');
        if (image && target) target.setAttribute('src', image);
    });
});

const vendorChart = document.getElementById('vendorRevenueChart');
if (vendorChart) {
    new Chart(vendorChart, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Revenue',
                data: [4200, 6200, 7800, 6900, 9200, 10800],
                borderColor: '#0f6f8f',
                backgroundColor: 'rgba(26, 166, 165, .16)',
                fill: true,
                tension: .35,
            }],
        },
        options: { responsive: true, plugins: { legend: { display: false } } },
    });
}

const adminChart = document.getElementById('adminMetricsChart');
if (adminChart) {
    new Chart(adminChart, {
        type: 'bar',
        data: {
            labels: ['Users', 'Vendors', 'Bookings', 'Revenue', 'Searches'],
            datasets: [{
                label: 'This month',
                data: [1248, 118, 420, 760, 3100],
                backgroundColor: ['#0f6f8f', '#1aa6a5', '#2f9f65', '#f58a3d', '#93c5fd'],
                borderRadius: 8,
            }],
        },
        options: { responsive: true, plugins: { legend: { display: false } } },
    });
}
