<?php
// The owner's work photos: what each one shows and where it belongs. File names are the ones in app/seeds/images/<folder>.
return [
'captions' => [
  '01-white-gold-kitchen.jpg' => ['White & Gold Kitchen', 'White aluminium kitchen cabinets with gold handles, glass doors and a black worktop'],
  '02-kitchen-with-island.jpg' => ['Kitchen with Island', 'Light grey aluminium kitchen with tall glass cabinets and an island on wheels'],
  '03-dark-wood-kitchen.jpg' => ['Dark Wood Look Kitchen', 'L-shaped aluminium kitchen with dark wood look doors and glass cabinets'],
  '04-long-white-kitchen.jpg' => ['Long White Kitchen', 'Long white kitchen with grey panels, wall cabinets and drawers'],
  '05-white-kitchen-black-handles.jpg' => ['Kitchen with Black Handles', 'White corner kitchen with glass wall cabinets and black handles'],
  '06-white-gold-kitchen-corner.jpg' => ['White & Gold Kitchen Corner', 'Corner of a white kitchen with gold handles, a steel sink and mosaic tiles'],
  '07-white-base-cabinets.jpg' => ['White Base Cabinets', 'White kitchen base cabinets with drawers and a black worktop'],
  '01-double-glass-door.jpg' => ['Double Glass Door', 'White double glass door with a long handle, facing a garden'],
  '02-glass-entrance.jpg' => ['Glass Entrance', 'White double entrance door with glass side panels above black steps'],
  '03-window-with-grid.jpg' => ['Window with Grid', 'White three-part window with a dark decorative grid'],
  '04-arched-window.jpg' => ['Arched Window', 'White arched window with two opening panels'],
  '05-two-panel-window.jpg' => ['Two-Panel Window', 'White two-panel window with a grid, looking out on a tree'],
  '01-white-arched-door.jpg' => ['White Arched Door', 'White entrance door with an arched glass top and small glass panels'],
  '02-brown-arched-door.jpg' => ['Brown Arched Door', 'Brown entrance door with an arched glass top and two narrow side windows'],
  '03-white-double-door.jpg' => ['White Double Door', 'White double door with frosted glass panels and an arched top'],
  '04-brown-door-side-glass.jpg' => ['Brown Door with Side Glass', 'Brown entrance door with a tall frosted glass side panel'],
  '05-white-door-decorative-glass.jpg' => ['Door with Decorative Glass', 'White door with decorative gold bars in the glass'],
  '06-brown-door-glass-grid.jpg' => ['Brown Door with Glass Grid', 'Brown door with a white arched grid in the glass'],
  '07-new-upvc-doors.jpg' => ['UPVC Doors Ready to Fit', 'New white UPVC doors with protective film, ready for installation'],
  '08-two-new-upvc-doors.jpg' => ['New UPVC Panel Doors', 'Two new white UPVC panel doors in the workshop'],
  '01-frosted-office-partition.jpg' => ['Office Glass Partition', 'Frosted glass office partition with a glass door and steel handle'],
  '02-frosted-shop-partitions.jpg' => ['Frosted Glass Partitions', 'Row of frosted glass partitions in a commercial space'],
  '03-glass-partition-with-door.jpg' => ['Glass Partition with Door', 'Glass partition with frosted bands and a glass door'],
  '01-white-iron-railing.jpg' => ['White Iron Railing', 'White iron railing on both sides of the entrance steps of a building'],
  '02-decorated-iron-gate.jpg' => ['Decorated Iron Gate', 'Dark iron double gate with gold flower decoration'],
  '03-black-iron-railing.jpg' => ['Black Iron Railing', 'Black iron stair railing with curved patterns and gold tops'],
  '04-steel-railing.jpg' => ['Stainless Steel Railing', 'Stainless steel railing on outdoor granite steps'],
],
// The first photo is the main one of the service.
'services' => [
  'glass-partition-doha-qatar' => ['02-frosted-shop-partitions.jpg', '01-frosted-office-partition.jpg', '03-glass-partition-with-door.jpg'],
  'office-partition-doha-qatar' => ['01-frosted-office-partition.jpg', '03-glass-partition-with-door.jpg'],
  'aluminium-glass-doors-doha-qatar' => ['01-double-glass-door.jpg', '02-glass-entrance.jpg'],
  'aluminium-glass-windows-doha-qatar' => ['04-arched-window.jpg', '03-window-with-grid.jpg', '05-two-panel-window.jpg'],
  'upvc-doors-windows-doha-qatar' => ['02-brown-arched-door.jpg', '01-white-arched-door.jpg', '03-white-double-door.jpg', '04-brown-door-side-glass.jpg', '05-white-door-decorative-glass.jpg', '06-brown-door-glass-grid.jpg', '07-new-upvc-doors.jpg', '08-two-new-upvc-doors.jpg'],
  'aluminium-kitchen-cabinets-doha-qatar' => ['02-kitchen-with-island.jpg', '01-white-gold-kitchen.jpg', '03-dark-wood-kitchen.jpg', '04-long-white-kitchen.jpg', '05-white-kitchen-black-handles.jpg', '06-white-gold-kitchen-corner.jpg', '07-white-base-cabinets.jpg'],
  'maintenance-services-doha-qatar' => ['01-white-iron-railing.jpg', '03-black-iron-railing.jpg', '02-decorated-iron-gate.jpg', '04-steel-railing.jpg'],
],
'intro' => '01-white-arched-door.jpg',
// Three upright photos beside the first heading of the home page: aluminium, UPVC and glass, as the heading says.
'first_slide' => ['04-long-white-kitchen.jpg', '04-brown-door-side-glass.jpg', '01-frosted-office-partition.jpg'],
// "Our Work" on the home page
'work' => ['01-white-gold-kitchen.jpg', '02-brown-arched-door.jpg', '01-double-glass-door.jpg', '02-decorated-iron-gate.jpg', '02-frosted-shop-partitions.jpg', '03-dark-wood-kitchen.jpg'],
// Behind the page headings. Only real work that fits the page: aluminium partitions, gypsum and shower glass have no work photo yet.
'banners' => [
  'pages' => ['about' => '06-white-gold-kitchen-corner.jpg', 'gallery' => '01-white-gold-kitchen.jpg', 'contact-us' => '01-double-glass-door.jpg', 'get-a-quote' => '07-new-upvc-doors.jpg', 'book-an-appointment' => '03-dark-wood-kitchen.jpg'],
  'services' => ['glass-partition-doha-qatar' => '01-frosted-office-partition.jpg', 'office-partition-doha-qatar' => '03-glass-partition-with-door.jpg', 'aluminium-glass-doors-doha-qatar' => '01-double-glass-door.jpg',
    'aluminium-glass-windows-doha-qatar' => '03-window-with-grid.jpg', 'upvc-doors-windows-doha-qatar' => '03-white-double-door.jpg', 'aluminium-kitchen-cabinets-doha-qatar' => '01-white-gold-kitchen.jpg', 'maintenance-services-doha-qatar' => '04-steel-railing.jpg'],
],
// Computer-made pictures for places that have no work photo yet. They are in images/illustrations. They only show what the
// text is about, so they are not added to the gallery or to "Photos of this service". Replace them with real photos in Admin.
'illustrations' => [
  'making-upvc-window-and-kitchen.jpg' => ['pages', 'about', 'White UPVC window frame being measured in a workshop with aluminium profiles, glass sheets and a kitchen cabinet'],
  'aluminium-framed-partition.jpg' => ['services', 'aluminium-partition-doha-qatar', 'Aluminium framed partition with glass panels and a door in a bright office'],
  'gypsum-board-partition.jpg' => ['services', 'gypsum-partition-doha-qatar', 'New gypsum board partition with metal studs and a door opening'],
  'shower-glass-and-mirror.jpg' => ['services', 'shower-glass-mirror-doha-qatar', 'Glass shower enclosure with a black frame next to a large bathroom mirror'],
],
];
