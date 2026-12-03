<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';
?>
<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ධම්මානන්ද දහම් පාසල – ආරගොඩ | කළමනාකරණ පද්ධතිය</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Sinhala:wght@400;500;600;700&family=Noto+Serif+Sinhala:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css?v=1.0.0">
</head>
<body>
    <div id="app-root">
        <div class="boot-loader">
            <div class="boot-spinner"></div>
            <p>පද්ධතිය පූරණය වෙමින් පවතී...</p>
        </div>
    </div>

    <!-- Reusable Modal Container -->
    <div id="modal-backdrop" class="modal-backdrop hidden" aria-hidden="true">
        <div class="modal-dialog" id="modal-dialog" role="dialog" aria-modal="true">
            <div class="modal-header">
                <h3 id="modal-title"></h3>
                <button type="button" class="btn-icon" id="modal-close" title="වසන්න">✕</button>
            </div>
            <div class="modal-body" id="modal-body"></div>
        </div>
    </div>

    <!-- Printable Area Container -->
    <div id="print-area" class="print-only"></div>

    <!-- Toast Notifications -->
    <div id="toast-container" class="toast-container" aria-live="polite"></div>

    <script type="module" src="assets/js/app.js?v=1.0.0"></script>
</body>
</html>
