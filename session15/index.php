<?php
// The app is served from public/ (single entry point); this keeps http://localhost/INS3064/session15/ working.
header('Location: public/');
exit;
