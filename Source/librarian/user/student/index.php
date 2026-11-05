<?php
// Compatibility shim: the student portal was merged into ../shared/.
// This entry point keeps old URLs (and the librarian links) working.
header('Location: ../../shared/index.php?role=student');
exit;
