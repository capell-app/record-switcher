# Changelog

All notable changes to `capell-app/record-switcher` will be documented in this file.

## Unreleased

- On a site with many records, the search also finds a match that is not among the most recent ones.
- The switcher is a small arrow beside the record's name, called "Go to another page", "Go to another site" and so on for screen readers and as a hint. The words "Switch record" stood on a line of their own under the title.
- The switcher now appears on every edit page in the admin, including an application's own resources, not only Capell's page, site and layout screens. It sits under the page title, uses Capell Admin's new `EditRecordAfterHeadingExtender`, and needs `capell-app/admin` 1.0.89 or later. Record types without a title, and record types nested inside another record, don't show it. Set `capell-admin.edit_record_heading.every_edit_page` to `false` to keep it on Capell's own screens.
- Added pinned and recent records: the switcher lists a user's pinned records, then their last ten opened, before the normal results when the search is empty. Entries live in the new `record_switcher_entries` table and are re-checked against the edit policy on every load. Each suggestion in the menu has a pin button (and Alt+P for the highlighted one) that calls `RecordSwitcher::togglePin()` and shows the pinned state; options returned by `getOptions()` now carry a `pinned` flag.
