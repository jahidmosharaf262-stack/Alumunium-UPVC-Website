<?php echo App\Core\View::make('pages/quote', compact('page', 'title', 'crumbs') + ['heading' => t('Request an appointment'), 'text' => t('Boxes marked with * must be filled in.')]);
