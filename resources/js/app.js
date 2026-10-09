import Alpine from 'alpinejs';
import loginForm from './components/login-form';
import registerForm from './components/register-form';
import publicNavbar from './components/public-navbar';
import exploreEvents from './components/explore-events';
import profileSetup from './components/profile-setup';

window.Alpine = Alpine;

Alpine.data('loginForm', loginForm);
Alpine.data('registerForm', registerForm);
Alpine.data('publicNavbar', publicNavbar);
Alpine.data('exploreEvents', exploreEvents);
Alpine.data('profileSetup', profileSetup);

Alpine.store('socialNotice', {
    network: null,
    show(network) { this.network = network; },
    hide() { this.network = null; },
});

Alpine.start();
