import Alpine from 'alpinejs';
import registerCountdown from './countdown';
import registerOtpInput from './otp-input';
import registerPasswordRules from './password-rules';

window.Alpine = Alpine;

registerCountdown(Alpine);
registerOtpInput(Alpine);
registerPasswordRules(Alpine);

Alpine.start();
