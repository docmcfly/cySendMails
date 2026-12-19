# Typo3 Extension :: cySendMails

This extension allows frontend users to write emails to other frontend users without them knowing their email address.
This extension is specifically for a manageable group of people. For example a club. The members can easily send emails to each other. Currently, the extension is practically used for up to 60 people and works without problems.

## Change log

Not every version listed here has been released. Especially during larger restructurings, intermediate steps are listed as versions of their own, so that it stays clear how the finally released state was reached.

* 5.4.0 :: UPD: In the mail the receiver groups and receivers are now listed below the footer (HTML and plain text). Own mail templates are not affected.
* 5.3.0 :: UPD: The receiver field uses Tagify 4.39.0 instead of Inputosaurus. jQuery and jQuery UI are not needed anymore and not loaded by the extension. TinyMCE is updated to 8.12.0. Own templates that used the jQuery or Inputosaurus files of the extension have to be adapted.
* 5.2.2 :: MTN: Translation files converted to XLIFF 1.2, an unused label removed, gender-neutral German texts in the backend (plugin description, plugin group, storage of the user accounts).
* 5.2.1 :: MTN: The mail is created with the `TemplatedEmailFactory` of the core (the direct creation of `FluidEmail` is internal API). E-mail template paths of the site settings are now taken into account too, and the mail templates get the current request. Unused code removed.
* 5.2.0 :: UPD: In the content element of the plugin the settings are now in the tab "Settings" (before: "Plugin"). The stored values are not changed.
* 5.1.5 :: FIX: The plain text part of the mail keeps the line breaks of the message and the footer (paragraphs, lists, table rows). Special characters in names are not shown as HTML entities there anymore. Own plain text mail templates can use the new variables `messageText` and `footerText`.
* 5.1.4 :: FIX: The plain text part of the mail contains the footer text again. The stored subject ("Save the messages = minimal") is not cut inside an umlaut anymore. Sending is rejected on the server if the user is not logged in or if no receiver remains (for example because all of them are excluded). A duplicate translation key was removed.
* 5.1.3 :: FIX: The mail template paths use numeric keys. With text keys, mails created by the TemplatedEmailFactory failed (TypeError) on sites with own e-mail paths, which includes sites using the set `typo3/email`.
* 5.1.2 :: MTN: **Hard break:** `ext_emconf.php` is removed. All extension metadata (title, description, version, dependencies) is now only in `composer.json`. The version is set in `extra.typo3/cms.version`. This works in TYPO3 14.2 and newer, also in classic mode (without Composer). Tools that need `ext_emconf.php` (for example Tailor or a TYPO3 TER upload) cannot be used with this extension anymore.
* 5.1.1 :: FIX: Translation files cleaned up: the labels of the message table in the English file used the id of the old extension (`tx_sendmessage_...`) and were not found, the German files are marked with `target-language="de"` and `state="translated"`, `product-name` is `cy_send_mails`, wrong or misspelled English and German texts corrected (for example "Absender" instead of "Sender").
* 5.1.0 :: ADD: In the plugin settings (tab "Editor") you can switch off strikethrough text, tables and block quotes. The setting is used in the editor and on the server.
* 5.0.2 :: ADD: The editor has a button for block quotes (e.g. for quoted replies pasted from a mail program).
* 5.0.1 :: MTN: All own PHP, JavaScript, CSS and TypoScript files carry the same copyright and license header.
* 5.0.0 :: UPD: **Breaking change:** The TypoScript of the plugin is provided only by the site set "cySendMails" (activate it in the site configuration). The static template "Send mails" and the TypoScript constants `plugin.tx_cysendmails.view.*RootPath` are removed. The paths of own templates are now site settings (`cySendMails.view.templateRootPath`, `partialRootPath`, `layoutRootPath`).
* 4.5.1 :: FIX: The upgrade wizard for the migration from the old extension "send_message" works with TYPO3 14 (new interface and attribute, copies all relations, updates the relation counts of the frontend user groups, can be repeated safely).
* 4.5.0 :: UPD: The editor of the form is TinyMCE 8.10.2 (self-hosted, GPL) instead of CKEditor 4.18.0 (no longer maintained). Tables, colors, fonts, lists, links and emojis are available, images are not allowed. The editor uses the language of the page (German or English).
* 4.4.0 :: ADD: The HTML of a message is cleaned on the server (typo3/html-sanitizer) before it is sent or stored. Scripts, forms, media, event attributes and unsafe CSS are removed. A message that contains only empty paragraphs or spaces is rejected.
* 4.3.0 :: ADD: Warnings and errors of the extension are written to the database log (System > Log).
* 4.2.0 :: UPD: jQuery 4.1.0 and jQuery UI 1.14.2 (the extension scripts are adapted to jQuery 4). The receiver list is passed as JSON in a data attribute (no inline script anymore, safe for names with special characters). The form is sent via the submit event (Enter key works), the wait message is translatable and the button is reset when using the browser back button.
* 4.1.0 :: ADD: A frontend user can have up to 10 open forms in the session, older form keys become invalid.
* 4.0.4 :: FIX: Uploaded attachments are always deleted from the temporary folder after sending (before only with "Save the messages = full"), also after a failed sending or a validation error.
* 4.0.3 :: MTN: The form key service uses the frontend user of the request (no cookie access, no second session instance). Dependency injection for the frontend user service and the mailer, PSR logger instead of `debug()`, the domain models are no services anymore.
* 4.0.2 :: FIX: Removing a form key used the wrong session key. The form keys are created with `random_bytes()`.
* 4.0.1 :: FIX: The result page loaded a missing CSS file. Wrong `for` attributes of the form labels, a stray namespace in the mail template and the untranslated hint for not logged in users.
* 4.0.0 :: UPD: to TYPO3 14.3.x (PHP 8.2+). Plugin registration with the new `addPlugin()` signature, garbage collection of stored messages via TCA, cleaned up TCA of the message table and the FlexForm, updated dependencies.
<details>
<summary>Older versions (before 4.0.0)</summary>

* 3.1.1 :: FIX: Fix the depends version syntax.
* 3.1.0 :: UPD: Release the bootsrap version 16
* 3.0.2 :: UPD: Add comment marker in the mail.
* 3.0.1 :: UPD: Update (cleaning) TCA configuration
* 3.0.0 :: UPD: to TYPO3 13.4.x
* 2.1.0 :: ADD: You can add a suffix to the sender name.
* 2.0.2 :: FIX: You can send emails with and without attachments
* 2.0.1 :: FIX: You can send emails with attachments
* 2.0.0 :: UPD: to TYPO3 12.4.x
* 1.2.1 :: MTN: Extract the session form key handling in a service.
* 1.2.0 :: Fix: Fix the plugin configuration / registry
* 1.1.0 :: ADD: Add a simulation mode and a back button.
* 1.0.4 :: Fix: Better handling of unknown receiver ids.
* 1.0.3 :: Fix: translation texts in the email templates
* 1.0.2 :: Update: Bootstrap dependencies to version 13.0.* / add own jQuery lib
* 1.0.1 :: Add a migration wizzard
* 1.0.0 :: Initial

</details>

## Requirements

* TYPO3 14.3.x
* PHP 8.2 or newer
* `bk2k/bootstrap-package` 16.x
* The system extension `scheduler` (only needed for the automatic cleanup of stored messages, see below)

## Limitations

* They also pay attention mail limitations their web hosters.
* This extension is only usable for logged in frontend user. (The admin have to pay that the frontend plugin is only available for logged in users.)
* **Use the send form only once per page.** Do not place the plugin more than once on the same page. All plugin instances of the same type share the same request parameters in TYPO3, so sending one form is handled by every instance on the page (the mail can be sent twice and the second instance reports an invalid form key). In addition the form uses fixed HTML ids (for example `receivers`, `message`), so the editor and the receiver field work only in the first form. Use one page for each form instead.
* The text of a message is sent as HTML (see "Editor and mail content").

## Installation

You can install the extension via the extensions module or via composer.json (package name `cylancer/cy_send_mails`).

Then update the database schema (Admin Tools > Maintenance > Analyze Database Structure) and flush all caches.

### Activate the site set

The TypoScript of the plugin is delivered as a site set. Open **Site Management > Sites**, edit your site and add the set **"Send mails"** (`cylancer/cy-send-mails`) in the tab **Sets**. The extension `tstemplate` and a template record are not needed.

If you have used an older version (before 5.0.0) that was included with the static template "Send mails": remove the static template from your template record after you activated the set. Do not use both together.

### Mail sender

The system email address of your TYPO3 installation is used as the sender. So all possibilities and restrictions of this email address apply, and so does the question of how this address is provided (or how you get it provided by your hoster or email provider).

In practice this means:

* The mails are sent from the system address, not from the address of the member who wrote the message. The name of the member is shown as the sender name, and the member can decide if replies go to the own address (see "Using").
* Your email provider or hoster decides how many mails you can send, how large they can be, and how many receivers one mail may have. If you have many members or large attachments, ask them for the limits.
* Mails from your own domain should be authorized for this domain, otherwise mail programs may treat them as spam or reject them. The technical names are **SPF** and **DKIM** (and **DMARC**): they are settings in the DNS of your domain and at your mail provider. You do not need to know the details: ask your hoster or provider "Can mails that are sent by my website with the address `...@my-domain.tld` be sent without ending in the spam folder?" and let them set it up. Test it with a few real mail programs (for example Gmail and Outlook) before you use the extension with all members.
* If the system address is a "no reply" address, members who answer the mail get no answer. The setting "Email address for no reply" in the plugin is for this case.

Check these settings (Admin Tools > Settings > Configure Installation-Wide Options):

* `MAIL/defaultMailFromAddress`
* `MAIL/defaultMailFromName`
* `MAIL/transport` (and the transport settings of your web hoster)

All receivers are added as blind carbon copy (BCC), so nobody sees the addresses of the other receivers.

## Configuration

### Frontend user groups

* With the assignment "Receiver groups" you can set which other groups you can write to if you belong to this FrontendUser group.

* Only FrontendUser groups with a recipient name can be written to. So the recipient names do not have to match the group name.

![Set the receiver group name. ](./Documentation/images/screen-frontenUserGroupSettings.png "Set the receiver group name.")

## Add the plugin to your website

Then you can add the plugin to your website.

Thereby you have to consider the following:

![The setting of the plugin](./Documentation/images/screen-settingPlugin.png "The setting of the plugin")

* Carefully choose the folders where the frontend users will be stored. All these frontend users can see each other in this tool.
* Also, a folder must be specified where the sent messages will be stored, if any. I would place this folder where only selected people have access (basic data protection regulation).
* Because different data sources are interesting, the "Record Storage Page" is not used
* It is recommended that the "no reply" email is a dead email address of your own domain. This has the advantage that if someone replies to a mail from the website in his e-mail program, where no sender e-mail address was sent, he will immediately receive a response from his e-mail provider.

### Plugin settings

| Tab | Setting | Description |
|---|---|---|
| Common | Save the messages | `none`: nothing is stored. `minimal`: only the sender, the receivers, the first 15 characters of the subject and the number of attachments are stored. `full`: sender, receivers, subject, message and the list of attachment names are stored. The attachment files themselves are never stored. |
| Common | Sender name suffix | Optional text that is appended to the sender name in brackets, e.g. `via website`. |
| Common | Email address for "no reply" | Used as reply address if the sender does not want to reveal the own address. |
| Common | Subject prefix | Text in front of every subject. |
| Common | Max attachments size | Maximum total size of all attachments in bytes (default 5242880 = 5 MB). Check also the limits of your web server and mail provider. |
| Storages | Storages of frontend users | The folders with the frontend users that can be addressed. |
| Storages | Storage for delivered messages | The folder where the messages are stored (see "Save the messages"). |
| Form texts | Form header / footer text | Texts above and below the form. |
| Texts - successful send | Header / footer text | Texts on the page after a successful send. |
| Texts - failed send | Header / footer text | Texts on the page if the mail could not be sent. |
| Email texts | Email footer text | Text directly after the message. The lists of the receiver groups and receivers follow below it. |
| Editor | Allow strikethrough text, tables, block quotes | Switches these editor features on or off (default: on, also for plugins that were saved before this setting existed). A switched off feature is removed from the toolbar and from the text: the tags are removed on the server, the text remains. |
| Additional | Simulation | Do everything but do not send the mail. Good for testing. |

### Cleanup of stored messages

Stored messages are deleted automatically after 28 days. For this you have to create a scheduler task "Table garbage collection" (Scheduler module) and select either all tables or the table `tx_cysendmails_domain_model_message`.

### Logging

Warnings and errors of the extension (for example if a mail could not be sent or an attachment could not be deleted) are written to the database table `sys_log` and can be seen in the backend module **System > Log**. Use the filter "Level" (Warning or Error) and search for the component `Cylancer.CySendMails`.

The configuration is set in `ext_localconf.php` (`$GLOBALS['TYPO3_CONF_VARS']['LOG']['Cylancer']['CySendMails']`). Because of the hierarchy of the TYPO3 logger, the entries are also written to the file log (`var/log/`) if your installation configures a file writer for warnings (this is the TYPO3 default). Old entries are removed by the scheduler task "Table garbage collection" (table `sys_log`).

### Editor and mail content

The message is written in a rich text editor ([TinyMCE](https://www.tiny.cloud/), version 8.12.0, self-hosted and used under the GPL v2 or later with `license_key: 'gpl'`). The editor files are in `Resources/Public/JavaScript/tinymce/` (see `VERSION.txt` there). The editor uses the language of the page (`<html lang>`): German or English.

What is possible in a message:

* Text formatting (bold, italic, underline, strikethrough), font, font size, text and background color, alignment, bullet and numbered lists, indentation, block quotes
* Links (`http`, `https`, `mailto` and `tel`), tables, special characters and emojis, search and replace
* Colors and fonts are written as inline styles, because mail clients ignore style sheets

What is not possible: images, audio, video, forms and scripts. Files can be sent as attachments.

The HTML is cleaned again on the server by the class `MessageHtmlSanitizerService` (based on `typo3/html-sanitizer`), before the mail is sent and before the message is stored. It removes everything that is not allowed (also if somebody manipulates the form). In the style attribute only harmless CSS properties are allowed (colors, fonts, text, margin, padding, border, width, height). If a style attribute contains anything else, the whole attribute is removed. The rules are in `Classes/Html/MailHtmlSanitizerBuilder.php`.

### Own templates

You can override the form templates with the settings of the site set (Site Management > Sites > Settings, category "Send mails"): `cySendMails.view.templateRootPath`, `cySendMails.view.partialRootPath` and `cySendMails.view.layoutRootPath`. These folders are used in addition to the ones of the extension and win over them. Alternatively add your own path in your TypoScript, for example `plugin.tx_cysendmails.view.templateRootPaths.20 = EXT:my_sitepackage/Resources/Private/Templates/`.

The mail templates are registered under `$GLOBALS['TYPO3_CONF_VARS']['MAIL']` (`templateRootPaths`, `layoutRootPaths`, `partialRootPaths`) with the key `cy_send_mails`. To override them, add your own path with a higher number in the `MAIL` settings of your installation.

## Using

![Set the receivers. ](./Documentation/images/screen-using.png "Set the receivers.")

It is possible to select single persons (green). All groups start with a hashtag (blue) and you can also exclude single persons (starts with a minus sign and is red - this is good for birthday preparations for example).

Further options in the form:

* "Send my email address": If activated, receivers can reply directly to you. If not, the "no reply" address is used.
* "Send a copy to me": You are added to the receivers.
* Attachments: You can add several files. The total size is limited (see "Max attachments size").
* Every opened form gets a one-time key that is stored in the frontend user session. A form can be sent only once. A frontend user can have up to 10 open forms at the same time; older ones become invalid.

## Third-party libraries

| Library | Version | License | Used for |
|---|---|---|---|
| [TinyMCE](https://www.tiny.cloud/) (bundles DOMPurify) | 8.12.0 | GPL v2 or later | editor of the message |
| [tinymce-i18n](https://github.com/mklkj/tinymce-i18n) (German language pack) | 26.12.15 | same terms as TinyMCE | editor language |
| [Tagify](https://github.com/yairEO/tagify) | 4.39.0 | MIT | receiver field |

## Known issues

* **Web application firewalls (WAF) can block the sending.** The text of a message is HTML and is sent with the form. Some hosters use a WAF (for example ModSecurity with the Atomicorp or OWASP rules) that rates HTML in a POST request as a cross site scripting attack and answers with `403 Forbidden`. Typical triggers are tables and `style` attributes. In the error log of the web server you find a message like `ModSecurity: Access denied with code 403 ... detected XSS using libinjection ... [id "..."]` with the URL of the page that contains the form. The rule ID depends on the rule set of your hoster, so use the ID from your own log. The extension itself cannot fix this. Ask your hoster to exclude the form from this rule (the page of the plugin, or only the form field `tx_cysendmails_messageform[message][message]`), or, if you manage the web server yourself, add an exception for this URL and field. Do not switch off the WAF completely: the server cleans the HTML of the message (see "Editor and mail content"), but the WAF protects the whole website. Test the form with formatted text and tables after the installation on the live system, because a WAF is often only active there.
* The text colors and layouts look different in different mail programs. Test important mails with the programs of your members.
* Files that were left in `1:/_temp_/attachments` by versions before 4.0.4 can be deleted manually.

## Migration from the old extension "send_message"

If you used the old extension `send_message` (database table `tx_sendmessage_fegroups_receivergroup_mm`), run the upgrade wizard **"[cylancer.net] cySendMails: migrate the receiver groups of the old extension"** (Admin Tools > Upgrade > Upgrade Wizard). It copies the receiver group relations of the frontend user groups to this extension. The wizard is only shown if the old table exists and contains relations that are not copied yet. It can be run repeatedly without creating duplicates. Update the database schema before you run the wizard.
