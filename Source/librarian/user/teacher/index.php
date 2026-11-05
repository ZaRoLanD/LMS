<?php
// Compatibility shim: the teacher portal was merged into ../shared/.
// This entry point keeps old URLs working.
header('Location: ../../shared/index.php?role=teacher');
exit;
