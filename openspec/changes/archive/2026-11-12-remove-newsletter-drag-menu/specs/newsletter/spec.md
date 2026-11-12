# Spec Delta

## MODIFIED Requirements

### Requirement: Posts are reordered by dragging
Each post in the current edition's link section SHALL have a visible drag handle, and only the handle SHALL start a drag, so text selection, links and the `Remove` button keep working. While dragging, the post SHALL look lifted and a placeholder SHALL show where it would land, and nothing else SHALL be added to the page: no menu, extra copy of the post or extra row of its controls appears at the top of the page or anywhere else, from the start of the drag to its end. Dropping SHALL reorder the list at once, without a page reload, and SHALL leave no extra copy of the post, or of its controls, anywhere on the page: the post is shown once, in its new place.

#### Scenario: Drag with the mouse
- **WHEN** a user drags the handle of the third post above the first and drops it
- **THEN** the list shows it first, without a reload, and the other posts keep their relative order

#### Scenario: Only the handle drags
- **WHEN** a user selects text in a post's description or presses `Remove`
- **THEN** no drag starts, the text is selected and the post is removed

#### Scenario: Nothing is left behind
- **WHEN** a user drops a post at a new place
- **THEN** from the moment of the drop on, the post and its move and `Remove` buttons appear exactly once, in the new place, and no copy of them is drawn over the page

#### Scenario: No menu while dragging
- **WHEN** a user starts dragging a post and holds it anywhere over the list
- **THEN** the page shows the lifted post, the placeholder in the list and the other posts, and no menu or other copy of the post or its buttons appears at the top of the page or anywhere else
