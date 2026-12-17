<?php

return [
    // Set these in .env to override. Defaults resolve from the web server PATH;
    // the controller also checks the active local Poppler install on Windows.
    'pdfinfo_binary' => env('LEAN_MEDIA_PDFINFO_BINARY', 'pdfinfo'),
    'pdftoppm_binary' => env('LEAN_MEDIA_PDFTOPPM_BINARY', 'pdftoppm'),
];
