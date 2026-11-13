import Alpine from 'alpinejs';
import api from './lib/api';
import loginForm from './components/login-form';
import forgotPassword from './components/forgot-password';
import resetPassword from './components/reset-password';
import registerForm from './components/register-form';
import publicNavbar from './components/public-navbar';
import exploreEvents from './components/explore-events';
import featuredEvents from './components/featured-events';
import eventDetail from './components/event-detail';
import profileSetup from './components/profile-setup';
import raceResults from './components/race-results';
import resultsArchive from './components/results-archive';
import categoryDetail from './components/category-detail';
import scheduleCalendar from './components/schedule-calendar';
import './runner-data';

window.Alpine = Alpine;
window.axios = api;
window.api = api;

Alpine.data('loginForm', loginForm);
Alpine.data('forgotPassword', forgotPassword);
Alpine.data('resetPassword', resetPassword);
Alpine.data('registerForm', registerForm);
Alpine.data('publicNavbar', publicNavbar);
Alpine.data('exploreEvents', exploreEvents);
Alpine.data('featuredEvents', featuredEvents);
Alpine.data('eventDetail', eventDetail);
Alpine.data('profileSetup', profileSetup);
Alpine.data('raceResults', raceResults);
Alpine.data('resultsArchive', resultsArchive);
Alpine.data('categoryDetail', categoryDetail);
Alpine.data('scheduleCalendar', scheduleCalendar);

Alpine.store('socialNotice', {
    network: null,
    show(network) { this.network = network; },
    hide() { this.network = null; },
});

Alpine.start();
