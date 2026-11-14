// The public newsletter pages' theme switch. A plain script in <head>: the stored choice is applied before the first
// paint, the toggle is wired once the page is parsed.
import {applyStoredTheme, wireToggle} from './publicTheme';

applyStoredTheme();
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-theme-toggle]').forEach(button => wireToggle(button));
});
