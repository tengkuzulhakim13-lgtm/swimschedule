import Alpine from 'alpinejs';
import registerConfirmDialog from './confirm-dialog';
import registerCountdown from './countdown';
import registerHolidayWarning from './holiday-warning';
import registerOtpInput from './otp-input';
import registerPasswordRules from './password-rules';
import registerPrintPage from './print-page';
import registerSubmitFeedback from './submit-feedback';

window.Alpine = Alpine;

registerConfirmDialog(Alpine);
registerCountdown(Alpine);
registerHolidayWarning(Alpine);
registerOtpInput(Alpine);
registerPasswordRules(Alpine);
registerPrintPage(Alpine);
registerSubmitFeedback();

Alpine.start();
