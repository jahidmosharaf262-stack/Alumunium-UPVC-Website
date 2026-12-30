<?php
declare(strict_types=1);

// The website has one form now, for appointments, and the date is optional. The privacy policy no longer lists the enquiry form.
// Enquiries that were sent before stay in the admin panel.
return [
    'ALTER TABLE appointments MODIFY preferred_date DATE NULL',
    "UPDATE pages SET content=REPLACE(content, '<li><strong>Enquiry form:</strong> your name, contact number, working location, type of work and message.</li>', '') WHERE slug='privacy-policy'",
];
