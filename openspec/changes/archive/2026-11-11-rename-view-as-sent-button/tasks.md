# Tasks

## 1. Rename the button

- [x] 1.1 Change the label in `resources/js/Pages/NewsletterEdition.vue` from "View as sent" to "View Online"; verify: `grep -rniE "view[ _-]as[ _-]sent" app resources routes tests README.md` finds nothing and the link `href`, `target` and `rel` are unchanged in the diff
- [x] 1.2 Open a sent edition under Newsletter at desktop and mobile widths in the dev server; verify: the button reads "View Online", opens the edition's web version in a new tab as before, and nothing wraps or misaligns
- [x] 1.3 Run `npm run build` and `npm test`; verify: both pass and the built `public/build/assets` JS contains "View Online" and not "View as sent"
