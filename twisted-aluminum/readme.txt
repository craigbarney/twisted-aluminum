=== Twisted Aluminum by Alubend ===
Version: 1.0.0  ·  Requires WordPress 6.3+, PHP 7.4+

The Twisted Fin Wall Designer (architect version – no prices), customer accounts with
staff approval, saved and shared designs, quote requests and the staff quote list.

== Install ==
1. WordPress › Plugins › Add New › Upload Plugin › choose twisted-aluminum.zip › Install › Activate.
2. Twisted Aluminum › Settings & setup:
   - Sales email(s), Teams webhook URL, main phone (Woodstock main line), privacy email.
   - Optional: Cloudflare Turnstile keys (free bot check).
   - Press "Create site pages". This makes all pages and sets the home page.
3. Settings › Permalinks › "Post name" › Save.
4. Install the "Two Factor" plugin and turn it on for every admin and staff account.
5. Make sure the site can send email (an SMTP plugin such as WP Mail SMTP with your
   Microsoft 365 mailbox is the usual way).
6. Switch off SeedProd "Coming Soon" when you are ready to go live.

== Roles ==
- Twisted Aluminum customer – signs in to My account only, never sees wp-admin.
- Twisted Aluminum staff – sees quote requests, saved designs and approves accounts.
  (Administrators have this too.)

== Where things are ==
- Pages: Custom HTML blocks, editable in the normal page editor.
- Quote requests: Twisted Aluminum › Quote requests. "Download .alubend" gives the file
  for the internal quote tool's "Import a wall design".
- New accounts: Twisted Aluminum › Customer accounts › "Waiting for approval" › Approve.

== Downloads (BIM, CAD, data sheets) ==
Twisted Aluminum › Downloads › Add download: title, short description (Excerpt), category,
version, then upload the file (RFA, IFC, STEP, DWG, DXF, PDF, ZIP and more).
Big files: copy them into wp-content/uploads/ta-downloads/incoming/ by FTP or the host's
file manager and type the file name instead of uploading. Only approved, signed-in customers
can download; each download is logged (who, company, when) on the download's page.
Show the list anywhere with [ta_downloads] or [ta_downloads category="brackets"]
(categories: brackets, fins, datasheet, spec, install, other).

== News, projects and social ==
- News: normal WordPress Posts (Posts › Add New). Set a Featured image – it becomes the card,
  the header photo and the picture LinkedIn/Pinterest show when the post is shared.
- Projects: Projects › Add project. Main photo, facts (location, architect, profile, finish…),
  text and a Gallery block for more photos. They appear on the home page and Projects page.
- Social links and Google Analytics 4: Twisted Aluminum › Settings & setup. Analytics only loads
  after a visitor accepts the cookie bar.

== Shortcodes ==
[alubend_fin_designer]  [ta_quote_form]  [ta_account]  [ta_downloads]  [ta_news title="News" count="3"]  [ta_projects title="Our projects"]  [ta_members]…[/ta_members]

== Data ==
All records are private. Accounts with no sign-in for 3 years and quote requests older
than 6 years are removed automatically, as the privacy notice says. Customers can delete
their own account in My account.
