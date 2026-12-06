<?php
// The app is served from public/ (single entry point); this keeps http://localhost/INS3064/contact_manager/ working.
header('Location: public/');
exit;
