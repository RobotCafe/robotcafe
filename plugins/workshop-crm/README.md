# Workshop CRM: manual

A small WordPress plugin for a one-person workshop: website requests become **leads**, a lead
becomes a **quote** (priced with a calculator), a quote becomes an **invoice**, and the invoice is
marked **paid**. Everything stays inside your own WordPress admin. Nothing is shown on the public site.

- Version 0.2.0. Built for robotcafe.ca (Dec 2026), written so any site can use it.
- Code: `plugins/workshop-crm/` in the RobotCafe repository.

---

## 1. Everyday use

### Where things are
In wp-admin, the **CRM** menu has:

| Item | What it is |
|---|---|
| Dashboard | New leads, open quotes, unpaid invoices, and how much was paid this year. Buttons for a new quote, client or lead. |
| Clients | Everyone you have quoted or invoiced. Each client page shows their history. |
| Leads | Requests: from the website form, or typed in by you after a phone call or a visit. |
| Quotes | Numbered like `RC-Q-2026-001`. |
| Invoices | Numbered like `RC-2026-001`. Numbers never repeat, even if you delete one. |
| Settings | Your business details, prices, taxes and the rate card of each calculator. |

### A request comes in
1. Someone fills in the quote form on the website.
2. You get the usual email. It now ends with **"Open in the CRM"**: click it (log in if asked).
3. The lead shows their name, email, message and any file they attached (**Download** button).
   The file is kept privately: only a logged-in administrator can download it.
4. A **new client** badge means they have never paid an invoice: you may want to give the
   new-client credit.

### Make a quote
The **What the client sees** box follows what you type (price, job, dates, client). Changes are
kept only when you click **Update**.

1. On the lead, click **Make a quote**. The client, a job title and the dates are filled in.
2. Pick the **Calculator** (laser, 3D printing, or any you added) and fill in the job: pieces,
   minutes, setups, who supplies the material, and so on. These are the yellow cells of the old
   spreadsheet.
3. The **Price** box at the bottom updates as you type.
4. **Extra lines** are for anything the calculator does not cover: delivery, a part, a second
   process. Quantity x unit price.
5. Options:
   - **Rush job** adds the rush surcharge (25 % by default).
   - **Quantity breaks** take the discount for the number of pieces (10-49: 10 %, 50+: 15 % by default).
   - **New client credit** takes a fixed amount off.
   - **Minimum order**: when ticked, a price under the minimum ($40) is raised to it and the quote
     shows "Minimum order $40.00". Untick it to charge the actual price.
   - **Tax**: tick GST 5 % and/or PST 7 % (BC). Tax is worked out on the final price, after
     discounts and the minimum. Only charge a tax you are registered for.
6. Click **Update** (or Publish) to save. The "What the client sees" box shows the finished quote.

### Send it
In the **Send** box on the right:
- **Save and send to client**: the site emails the quote from `invoices@yourdomain`. When the
  client replies, it goes to your own email, and you get a copy of everything sent. The quote
  becomes "Sent".
- **Open in Gmail**: opens a draft in your own Gmail with the quote written out. Use it when you
  want to add a personal note. Save first.
- **Print / PDF**: opens the quote on its own page. Choose "Save as PDF" in the print window
  to get a file to attach.

### Invoice and payment
1. When the client says yes, set the quote's status to **Accepted** (optional) and click
   **Save and make invoice**. The lines are copied into a new invoice.
2. Change the invoice's lines if the job changed. Send it the same way.
3. When the money arrives, click **Mark paid today**, or set the status to **Paid** with the date
   and how they paid (e-Transfer, cash, cheque, card, other). The invoice then shows PAID.

### Phone calls and walk-ins
Dashboard > **New lead (phone, walk-in)**: type the name, email and request, save, then
**Make a quote**. A quote can also be started directly (Dashboard > **New quote**) for a client
you already have.

---

## 2. Settings (CRM > Settings)

**Business**
- Business name, tagline, your email, phone, address: printed at the top of quotes and invoices.
- **Send from**: the address clients see (e.g. `invoices@robotcafe.ca`). It must be on the
  website's own domain so the email is not treated as spam. Best is a real mailbox with that
  address that the CRM sends through (section 4), set to forward to you. Without one, replies go to
  your email.
- **Number prefix**: `RC` gives `RC-Q-2026-001` and `RC-2026-001`.
- Quote valid for (days), quote terms, invoice due days (0 = on pickup), invoice terms.
- **How to pay**: printed on invoices, one line each, e.g. "e-Transfer to ..." and "Cash on pickup".
- **Logo**: "Choose logo" opens the media library; pick or upload an image, then Save. It sits at
  the top of quotes and invoices. A PNG about 400 px wide on a transparent or white background works
  best.
- **Look of quotes and invoices**: main colour, highlight colour, page colour, heading and text
  fonts (Google Fonts names). Leave them empty to use the website's own design: the Robot Café
  theme passes its colours and fonts to the CRM, so changing them in Appearance > Customize changes
  the documents too. Email programs that cannot load a font (Gmail) show Arial; the colours stay.

**Pricing & tax**
- Default calculator, rush %, quantity breaks (`10:10, 50:15` = 10 % off from 10 pieces, 15 % off
  from 50), whether breaks and the minimum are ticked on new quotes, minimum order amount.
- Taxes: name, rate, your registration number (printed on invoices) and "on by default".
  BC: GST 5 % (federal), PST 7 % (provincial). A small supplier (under $30,000 a year) does not
  have to register for GST; ask an accountant what applies to you.

**One tab per calculator**: its rate card (machine rate, setup fee, markup...). Changes apply to
quotes saved afterwards; a quote already sent keeps its amounts.

---

## 3. Calculators

A calculator turns a few job inputs into quote lines. The shared rules (rush, quantity breaks,
credit, minimum, tax) are applied afterwards, the same for every calculator.

Built in:
- **Laser cutting & engraving**: the formulas of the old spreadsheet
  (machine time x (1 + buffer) x rate, cleanup, setups x fee, handling or material x markup, design).
- **3D printing**: print hours, grams, plates, post-processing, design.
  Its rates are starting points: set your real ones.

### Adding a calculator (CNC, vinyl, sewing, anything)
1. Copy `examples/cnc-calculator.php` from the plugin.
2. Change `id()` (short, lowercase, unique), `label()`, the rate card, the inputs and the lines.
3. Put the file in `wp-content/workshop-crm-calculators/` on the site (make the folder).
4. It appears in the quote's Calculator menu and gets its own Settings tab. Nothing in the plugin
   changes, so updating the plugin never loses it.

An input named `pieces` is used for quantity breaks. A calculator can also add terms (e.g. the
customer-supplied-material note).

---

## 4. Email that is not marked as spam

Shared hosting (Hostinger) sends website mail through a relay that uses the server's own
address, so on its own the mail fails the "is this really from robotcafe.ca?" check (DMARC) and
can land in spam. The fix is a **DKIM signature**:

- A private key in a file on the server, outside the plugin and never in git:
  `wp-content/wcrm-dkim.php` (Workshop CRM) or `wp-content/robotcafe-dkim.php` (robotcafe-core).
- The matching public key in the domain's DNS: TXT `<selector>._domainkey.<domain>`.
- Robot Café: selector `rc1`, live since 2026-12-09.

Check: send yourself a test, open it in Gmail, ⋮ > **Show original**: DKIM and DMARC should
say PASS.

### Mail that reaches the inbox: send through a real mailbox

DKIM alone passes DMARC, but stricter filters still dislike mail from the shared relay: its
envelope sender is the server's address (no MX, SPF not on your domain), its IP is sometimes on
a blocklist, and a Reply-To on Gmail under a From on your domain looks forged (SpamAssassin
FREEMAIL_FORGED_REPLYTO). A mail-tester.com test of an invoice scored **2.6/10** that way.

The fix is to send through a mailbox on your domain:

1. hPanel > Emails: create the mailbox for the **Send from** address (e.g. `invoices@robotcafe.ca`)
   and set it to forward a copy to your own email (so client replies reach you).
2. On the server, outside the plugin and never in git, create `wp-content/wcrm-smtp.php`:
   ```php
   <?php defined( 'ABSPATH' ) || exit;
   return array( 'host' => 'smtp.hostinger.com', 'port' => 465,
       'user' => 'invoices@robotcafe.ca', 'pass' => 'the mailbox password' );
   ```
3. From then on, mail whose From is that address goes through the mailbox, with no Reply-To
   (replies land in the mailbox and are forwarded to you). You still get a BCC copy. The note under
   "Save and send to client" says where replies go.
4. Test again on mail-tester.com: aim for 9/10 or more.

No paid mailbox? Use a free sending service instead (Robot Café uses **Brevo**, 300 emails a day
free): verify the domain in Brevo (DNS records it gives), make an SMTP key, and write the file
with the service's login plus the From address:
```php
<?php defined( 'ABSPATH' ) || exit;
return array( 'host' => 'smtp-relay.brevo.com', 'port' => 587,
    'user' => 'xxxx@smtp-brevo.com', 'pass' => 'the SMTP key', 'from' => 'invoices@robotcafe.ca' );
```
For replies to that address without a mailbox, a free forwarder (e.g. ImprovMX) sends them on to
you; it needs the domain's MX records pointed at it.

---

## 5. Connecting a website form

Any form can hand a request to the CRM (robotcafe-core's `[robotcafe_quote]` does):

```php
if ( function_exists( 'wcrm_capture_lead' ) ) {
    $lead_id = wcrm_capture_lead( array(
        'name'    => $name,
        'email'   => $email,
        'phone'   => $phone,          // optional
        'message' => $message,
        'source'  => 'Contact form',  // shown on the lead
        'files'   => array( array( 'path' => $uploaded_tmp_file, 'name' => 'logo.png' ) ),
    ) );
    $link = wcrm_admin_link( $lead_id ); // put this in the notification email
}
```

The `function_exists` check means the form keeps working if the CRM is switched off.

---

## 6. Data, privacy, backups

- Clients, leads, quotes and invoices are private WordPress posts; only administrators can see
  them. They are in the site's database, so the hosting's daily backups include them.
- Attached files: `wp-content/uploads/wcrm-private/`, with web access denied and random file names.
  Deleting a lead permanently also deletes its files.
- Personal details (your email, phone, e-Transfer address) are settings on the site, never in the
  code or the public repository.
- Keep invoices for 6 years (Canada Revenue Agency). Print to PDF and save them yearly if you
  want a copy outside WordPress.

---

## 7. Testing changes before they go live

- Price maths: `php -n plugins/workshop-crm/tests/pricing-test.php` (no WordPress needed). Add a
  case for any new rule.
- Whole plugin in a throw-away local WordPress (WordPress Playground, needs Node.js and internet
  the first time):
  ```
  MSYS_NO_PATHCONV=1 npx --yes @wp-playground/cli@latest server --port=9400 ^
    --mount-dir "C:\...\plugins\workshop-crm" /wordpress/wp-content/plugins/workshop-crm ^
    --mount-dir "C:\...\plugins\workshop-crm\examples" /wordpress/wp-content/workshop-crm-calculators ^
    --mount-dir "C:\...\plugins\workshop-crm\tests\playground" /wordpress/wp-content/mu-plugins ^
    --blueprint=tests/blueprint.json --login
  ```
  then `node reference/check-crm-walk.mjs <folder>` and `node reference/check-crm-extras.mjs <folder>`
  (they click through everything and save screenshots). Playground has no mail server, so
  "Send" ends with a "not sent" notice there; that is expected.
- `tests/playground/` is for local testing only: never upload it to a site.

---

## 8. What it does not do (yet)

- One calculator per quote (use extra lines for a second process).
- No online card payments (a Stripe payment link could be added).
- No recurring invoices, expenses or accounting reports: it is a quoting and invoicing tool.
  Export to your accountant from the invoice list or the PDFs.
- No client portal: clients receive documents by email.
