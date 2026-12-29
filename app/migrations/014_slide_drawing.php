<?php
declare(strict_types=1);

// The partition slide named a drawing that does not exist. It only shows when the slide has no photo.
return ["UPDATE slides SET drawing='glass-partition' WHERE drawing='partition'"];
