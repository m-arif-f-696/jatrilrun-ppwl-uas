import Alpine from 'alpinejs';
import api from './lib/api';
import intersect from '@alpinejs/intersect';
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
import registrationStat from './components/registration-stat';
import activityLog from './components/activity-log';
import adminEvents from './components/admin-events';
import adminPayments from './components/admin-payments';
import adminList from './components/admin-list';
import adminDetail from './components/admin-detail';
import adminCreate from './components/admin-create';
import organizerList from './components/organizer-list';
import organizerDetail from './components/organizer-detail';
import organizerCreate from './components/organizer-create';
import adminUserRequests from './components/admin-user-requests';
import adminRunners from './components/admin-runners';
import organizerOptions from './components/organizer-options';
import categoryTypeOptions from './components/category-type-options';
import routePreview from './components/route-preview';
import qrScanner from './components/qr-scanner';
import checkInLog from './components/check-in-log';
import { registerDatepicker } from './components/datepicker';
import './runner-data';
import { initUserStore } from './stores/user-store';
import { getRedirectForRole } from './utils/user-role';
import axios from "./lib/api";
import { uploadMedia } from './lib/media-upload';
import { parseGpx } from './lib/gpx-parser';
import { buildEventPayload, buildCategoryPayload, buildRouteUpdatePayload, formCheckpointType, formatDuration } from './lib/event-payload';
import { parseHttpError } from './lib/http-error';
import myEvents from './components/my-events';
import runnerPayment from './components/runner-payment';
import runnerWaiting from './components/runner-waiting';
import runnerClosed from './components/runner-closed';
import runnerConfirm from './components/runner-confirm';
import runnerChangeCategory from './components/runner-change-category';
import runnerRefund from './components/runner-refund';
import runnerRefunds from './components/runner-refunds';
import runnerRefundEdit from './components/runner-refund-edit';
import runnerOverview from './components/runner-overview';
import runnerEventDetail from './components/runner-event-detail';
import runnerTickets from './components/runner-tickets';
import { initNotificationStore } from './stores/notification-store';



window.uploadMedia = uploadMedia;
window.parseGpx = parseGpx;
window.buildEventPayload = buildEventPayload;
window.buildCategoryPayload = buildCategoryPayload;
window.buildRouteUpdatePayload = buildRouteUpdatePayload;
window.formCheckpointType = formCheckpointType;
window.formatDuration = formatDuration;
window.parseHttpError = parseHttpError;

window.getRedirectForRole = getRedirectForRole;
window.axios = axios;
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
Alpine.data('registrationStat', registrationStat);
Alpine.data('activityLog', activityLog);
Alpine.data('adminEvents', adminEvents);
Alpine.data('adminPayments', adminPayments);
Alpine.data('adminList', adminList);
Alpine.data('adminDetail', adminDetail);
Alpine.data('adminCreate', adminCreate);
Alpine.data('organizerList', organizerList);
Alpine.data('organizerDetail', organizerDetail);
Alpine.data('organizerCreate', organizerCreate);
Alpine.data('adminUserRequests', adminUserRequests);
Alpine.data('adminRunners', adminRunners);
Alpine.data('organizerOptions', organizerOptions);
Alpine.data('categoryTypeOptions', categoryTypeOptions);
Alpine.data('routePreview', routePreview);
Alpine.data('qrScanner', qrScanner);
Alpine.data('checkInLog', checkInLog);
Alpine.data('myEvents', myEvents);
Alpine.data('runnerPayment', runnerPayment);
Alpine.data('runnerWaiting', runnerWaiting);
Alpine.data('runnerClosed', runnerClosed);
Alpine.data('runnerConfirm', runnerConfirm);
Alpine.data('runnerChangeCategory', runnerChangeCategory);
Alpine.data('runnerRefund', runnerRefund);
Alpine.data('runnerRefunds', runnerRefunds);
Alpine.data('runnerRefundEdit', runnerRefundEdit);
Alpine.data('runnerEventDetail', runnerEventDetail);
Alpine.data('runnerOverview', runnerOverview);
Alpine.data('runnerTickets', runnerTickets);
Alpine.plugin(intersect);
registerDatepicker(Alpine);

Alpine.store('socialNotice', {
    network: null,
    show(network) { this.network = network; },
    hide() { this.network = null; },
});

initUserStore(Alpine);
initNotificationStore(Alpine);

Alpine.start();
