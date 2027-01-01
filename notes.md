# Viva notes

## 5. HTML and CSS standards

- The WHATWG HTML Living Standard defines both `type="tel"` and `required`. Telephone input gives the phone field the right meaning and can bring up a phone-oriented keyboard on mobile. It accepts many telephone formats, so the form adds `pattern="03[0-9]{9}"` for this register. `required` lets the browser stop empty submissions. PHP checks those conditions again and enforces the payment rule independently. [HTML input standard](https://html.spec.whatwg.org/multipage/input.html)
- CSS Grid Layout Level 1 defines Grid for arranging rows and columns. The workspace and amount fields use Grid to share space on wider screens and stack at smaller widths. [W3C CSS Grid Layout Level 1](https://www.w3.org/TR/css-grid-1/)
- CSS Flexible Box Layout Level 1 defines Flexbox for laying out items along one main axis. The header and action groups use Flexbox for alignment and wrapping. Both layouts follow the document's natural reading order. [W3C CSS Flexible Box Layout Level 1](https://www.w3.org/TR/css-flexbox-1/)

## 6. Post/Redirect/Get

Submitting the form sends a **POST** request that changes the database. If the server renders the resulting page directly from that request, refreshing may resend the POST. Repeating an insert can create a duplicate row. Here, each successful add, update or delete responds with **303 See Other**. The browser follows the redirect with a **GET** and shows a one-time session message. Refresh repeats the GET, so it reads the list again without another write. A rejected form keeps the entered values and shows the validation errors. [HTTP 303 See Other](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status/303)

Two clicks can also send two POSTs before the redirect takes effect. PHP issues each add form a token and consumes it after the insert while the session is still locked. A second POST from that form redirects without inserting. Two separately opened add forms can still create separate jobs with the same details.

## 7. HTML, keyboard and WCAG 2.2

| Check | What to look for |
| --- | --- |
| HTML and unique IDs | Check the **rendered** add, edit, confirmation and error pages. Each label's `for` points to one control ID, error and hint references resolve, and each table row has an ID based on its database key. The document has a language, headings, landmarks, and a table caption and headers. |
| 1.3.1 Info and Relationships | Labels identify controls, table headers use `scope`, and error messages are linked to the fields they describe. |
| 1.4.3 Contrast and 1.4.11 Non-text Contrast | Text, field borders and focus outlines are distinguishable against their backgrounds. Paid status and validation use explicit words as well as color. |
| 1.4.10 Reflow | At 320 CSS pixels wide the page stays in one column. The table has a focusable horizontal scrolling region so its column relationships remain intact. |
| 2.1.1 Keyboard, 2.4.7 Focus Visible and 2.4.11 Focus Not Obscured | Tab and Shift+Tab move through the desk in source order. The first Tab reveals the skip link. Enter activates links and buttons, arrow keys scroll the focused table, and the page has a visible focus indicator. Cancel returns to the affected table row. |
| 2.5.8 Target Size | Buttons and fields are at least 44 CSS pixels high, and compact table actions meet the 24 CSS pixel minimum. |
| 3.3.1 Error Identification and 3.3.2 Labels or Instructions | Test a blank name, an invalid phone and an advance over the estimate. With JavaScript disabled, PHP still returns a summary and field messages whenever an invalid request reaches it. |

## Examiner results

| Requirement | Final verdict | File and line |
| --- | --- | --- |
| 1. MySQL table and responsive form | **Pass** | `database.sql:6` defines the six job fields. `index.php:206` renders the form. `styles.css:240` and `:252` define its responsive layout. |
| 2. Add, list and validate | **Pass** | `jobs.php:81` validates submitted values and `:119` writes them. `index.php:242` and `:260` apply browser constraints, `app.js:17` checks the amounts, and `register-results.php:20` renders the rows. |
| 3. Edit and delete with confirmation | **Pass** | `jobs.php:131` contains the update. `index.php:178` renders confirmation and Cancel. `index.php:59` requires a POST to delete. |
| 4. Balance and Excel CSV | **Pass** | `jobs.php:57` computes balance. `register-results.php:28` renders Paid or the amount due. `jobs.php:151` writes the CSV and `:163` preserves the leading zero in Excel. |
| 5. HTML and CSS standards | **Pass** | `index.php:242` uses `required` and `:260` uses `type="tel"`. `styles.css:45` uses Flexbox and `:158` uses Grid. The [standards notes](#5-html-and-css-standards) explain each choice. |
| 6. Post/Redirect/Get | **Pass** | `index.php:35` sends the 303. Refresh already passed before the review. The duplicate-click test initially failed. `index.php:65` checks the add token and `:78` consumes it after a successful insert. |
| 7. HTML, IDs, keyboard and WCAG checks | **Pass after fixes** | `index.php:242` and `register-results.php:22` define field and row IDs. `index.php:151` and `register-results.php:5` provide keyboard targets. `styles.css:31` fixes the skip-link focus indicator, and `index.php:237` and `:278` link both amount fields to instructions. |

Security checks also passed. `index.php:56` rejects missing or invalid CSRF tokens, `jobs.php:119` uses prepared statements for writes, and `jobs.php:27` escapes displayed customer data.

The name search uses a prepared `LIKE` query in `jobs.php:179`. JavaScript updates the table as the customer name is typed, and the search form can submit a GET request with JavaScript disabled.

### Tested cases

| Case | Observed result |
| --- | --- |
| Empty customer name | Chrome blocked submission. Direct POST returned 422 with a name error. |
| 10-digit phone `0300123456` | Chrome blocked submission. Direct POST returned 422 with a phone error. |
| Wrong phone prefix `04001234567` | Chrome blocked submission. Direct POST returned 422 with a phone error. |
| Advance `100.06` on an estimate of `100.05` | Chrome blocked submission. Direct POST returned 422 and explained the advance limit. |
| Negative numbers | Tested `-0.01` separately for estimate and advance. Chrome blocked both and PHP returned 422 with the matching field error. |
| Refresh after saving | The save redirected and refresh left one job. |
| Double-click Add job and Save changes | Add created one job and Save changes updated the same row. Two simultaneous POSTs carrying the same add token also inserted one row. Before the fix, two identical POSTs inserted two rows. |
| Delete then Cancel | Keyboard cancellation retained both test rows and focused the affected row. Confirming the delete removed the test rows. |
| CSV in Excel | Excel 2013 opened the file directly and showed `03001234567` with its leading zero, a numeric balance, and Paid. |

### Accessibility defects fixed

**1. Skip-link focus contrast, WCAG 2.4.7 and 1.4.11.** In Chrome the blue outline against the dark header measured **2.71:1**. Insetting the ring places it against the link's white background, yielding **5.45:1**. The first Tab reveals the link and Enter moves focus to the main content. See `styles.css:31`.

```diff
 .skip-link:focus {
     background: var(--paper);
+    outline: 3px solid #156ac0;
+    outline-offset: -5px;
 }
```

**2. Amount instructions and correction guidance, WCAG 3.3.2 and 3.3.3.** Before the review, entering `-1` in Advance paid produced Chrome's generic “Please match the requested format” message. The field had no associated format guidance. Both money fields now reference the same visible instruction and report the accepted range when the pattern fails. See `index.php:237`, `index.php:278`, and `app.js:17`.

```diff
 function validateAmounts() {
-    advance.setCustomValidity('');
+    for (const field of [estimate, advance]) {
+        field.setCustomValidity(field.validity.patternMismatch
+            ? 'Enter an amount from 0 to 9,999,999.99, without commas.'
+            : '');
+    }
```

### Accessibility retest evidence

HTML Validate reported no markup violations on the rendered desktop add and edit pages and the populated, confirmation and server-error pages at 320 CSS pixels. The browser check found no duplicate IDs or unresolved label or ARIA references in those views. Axe reported no violations against the selected WCAG A and AA rules.

Chrome keyboard tests covered Tab and Shift+Tab through the form, skip-link activation, scrolling the focused table with an arrow key, activating Delete and Cancel, and following a server error link to its field. The focused Delete link had a visible, unclipped outline. At 320 CSS pixels, document and viewport widths both measured 320 pixels. Horizontal scrolling stayed inside the populated table. The control boundary measured **3.71:1**, help text **6.31:1**, primary button text **6.76:1**, and the two balance badges **7.29:1** and **7.18:1**.

The visual changes also increased form spacing, relaxed the title's letter spacing and line height, and reduced narrow-screen panel padding. No application libraries were added.

## Manual checks still to do

- With NVDA, VoiceOver or your usual screen reader, listen for field labels, money instructions, errors, the confirmation prompt, and table headings. Check focus announcements after cancelling and navigating to an invalid field.
- On a physical phone, check the phone and decimal keyboards and horizontal table scrolling by touch. Check browser zoom at 400% and the operating system's high-contrast or forced-colors mode if you are assessing full WCAG 2.2 AA conformance.

The results above describe the tested browsers, pages and criteria. A full conformance review requires checking the remaining applicable criteria. [W3C WCAG 2.2](https://www.w3.org/TR/WCAG22/)
