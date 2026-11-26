import Alpine from 'alpinejs';
import registerPasswordRules from './password-rules';

window.Alpine = Alpine;

registerPasswordRules(Alpine);

Alpine.start();
