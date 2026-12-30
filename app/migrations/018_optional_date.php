<?php
declare(strict_types=1);

// The appointment page still asked for a date, although it is optional now. A text that was changed in the admin panel stays as it is.
$intro = ['Choose the day that suits you. We will contact you to confirm it.', 'Send us your details and, if you like, the day that suits you. We will contact you to confirm the appointment.'];
$seo = ['Choose a day and time for our aluminium, UPVC or glass team in Qatar. We contact you to confirm. Phone and WhatsApp +974 7052 0350.',
    'Book an appointment with our aluminium, UPVC or glass team in Qatar. We contact you to confirm the day. Phone and WhatsApp +974 7052 0350.'];
$line = ['<li>Choose a date and, if you like, a time.</li>', '<li>You can choose a date and a time. Both are optional.</li>'];
$privacy = ['<li><strong>Enquiry form:</strong> your name, contact number, working location, type of work and message.</li>', ''];

// Arabic that was written in the admin panel belongs to the English text, so it moves to the new one, and admin asks to check it.
$move = static fn(array $x) => "UPDATE IGNORE translations SET id=SHA1(REPLACE(en, '$x[0]', '$x[1]')), en=REPLACE(en, '$x[0]', '$x[1]'), outdated=1 WHERE en LIKE '%$x[0]%'";

return [
    "UPDATE pages SET intro='$intro[1]' WHERE slug='book-an-appointment' AND intro='$intro[0]'",
    "UPDATE pages SET seo_description='$seo[1]' WHERE slug='book-an-appointment' AND seo_description='$seo[0]'",
    "UPDATE pages SET content=REPLACE(content, '$line[0]', '$line[1]') WHERE slug='book-an-appointment'",
    ...array_map($move, [$intro, $seo, $line, $privacy]),
];
