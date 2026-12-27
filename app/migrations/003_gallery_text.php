<?php
declare(strict_types=1);

// The gallery buttons are now optional, so the untouched text no longer mentions them.
return ["UPDATE pages SET intro=REPLACE(intro, ' Use the buttons to see one type of work.', '') WHERE template='gallery'"];
