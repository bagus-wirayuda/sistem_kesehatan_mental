<?php
// Relative redirect keeps the project usable under any Apache subdirectory.
header('Location: public/', true, 302);
exit;
