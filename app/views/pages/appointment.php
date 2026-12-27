<?php echo App\Core\View::make('pages/quote', compact('page', 'title', 'crumbs') + ['form' => 'appointment', 'heading' => 'Choose your day', 'text' => 'Boxes marked with * must be filled in.']);
