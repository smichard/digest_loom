# Tasks

## 1. Focus ring

- [x] 1.1 Add left (and matching right) padding to the digest table's scroll wrapper in `resources/js/Pages/Settings.vue` so the 4px reach of the focus ring fits. Verify: in the browser, "Add digest" focuses the Name field and its teal ring is visible on all four sides.

## 2. Stable columns

- [x] 2.1 Make the digest table `table-fixed` and set the column widths on the header cells (Name, When, AI summary, On, Delete fixed; Tags takes the rest). Verify: in the browser, with a daily and a weekly row, the headers and controls stay at the same x-position before and after ticking several tags.
- [x] 2.2 Adjust `min-w-40` on the root of `resources/js/Parts/TagSelect.vue` if chips overflow the fixed column. Verify: with at least five tags chosen, the chips wrap inside the Tags column and nothing overlaps the next column.
- [x] 2.3 Check a narrow viewport (about 375px wide). Verify: the table still scrolls sideways and the focus ring is not cut on the left.

## 3. Regression

- [x] 3.1 Run `npm test` (the JS tests, including `tagSelect.test.js` and `digest.test.js`). Verify: all tests pass.
