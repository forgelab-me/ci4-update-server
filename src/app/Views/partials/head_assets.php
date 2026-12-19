<?php
/*
 * Stylesheets shared by the admin layout and the landing page.
 *
 * Bootstrap and its icons come from jsDelivr, pinned to an exact version and
 * to the hash of that file: a CDN that serves anything else is refused by the
 * browser rather than trusted with a page that holds an admin session.
 * Changing a version means recomputing its hash:
 *   curl -sL <url> | openssl dgst -sha384 -binary | openssl base64 -A
 * (the icons stylesheet pulls its font files from the same place; those are
 * fonts, which cannot run code.)
 */
?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
      integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"
      integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous">
<link href="<?= asset_url('assets/app.css') ?>" rel="stylesheet">
