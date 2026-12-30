<?php echo App\Core\View::make('pages/quote', compact('page', 'title', 'crumbs') + ['heading' => t('Choose your day'), 'text' => t('Boxes marked with * must be filled in.')]);
