/**
 * Session form: shows a warning as soon as the chosen date is a stored public holiday.
 * The holidays come from the page (the public_holidays table); no API is called.
 * The server warns again after saving. Usage:
 * <div x-data="holidayWarning({ '2026-12-25': 'Hari Krismas' }, '2026-12-01')"> <input x-model="date"> <p x-show="holiday" x-text="holiday"> </div>
 */
export default function registerHolidayWarning(Alpine) {
    Alpine.data('holidayWarning', (holidays = {}, initialDate = '') => ({
        date: initialDate,

        get holiday() {
            return holidays[this.date] ?? null;
        },
    }));
}
