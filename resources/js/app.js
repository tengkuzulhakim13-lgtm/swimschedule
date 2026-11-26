import Alpine from 'alpinejs';
import registerCountdown from './countdown';
import registerHolidayWarning from './holiday-warning';
import registerOtpInput from './otp-input';
import registerPasswordRules from './password-rules';

window.Alpine = Alpine;

registerCountdown(Alpine);
registerHolidayWarning(Alpine);
registerOtpInput(Alpine);
registerPasswordRules(Alpine);

Alpine.start();
