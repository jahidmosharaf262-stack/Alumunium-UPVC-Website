<?php
declare(strict_types=1);

// The short contact form is gone from the website, so the privacy policy no longer lists it.
return ["UPDATE pages SET content=REPLACE(content, '<li><strong>Short contact form:</strong> your name and contact number.</li>', '') WHERE slug='privacy-policy'"];
