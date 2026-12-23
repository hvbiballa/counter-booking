<?php

namespace App\Controllers\Terms;

/**
 * Admin: edit the terms of use. Every save creates a new version (see terms/history.php).
 */
final class EditController
{
    public function __invoke(): void
    {
        $user = require_admin();

        $currentTerms  = terms_current();
        $sections = $currentTerms['sections'];
        $note     = '';
        $errors   = [];

        if (is_post()) {
            $titles = $_POST['title'] ?? [];
            $bodies = $_POST['body'] ?? [];
            $note   = post('note');
            $sections = [];
            if (is_array($titles) && is_array($bodies)) {
                foreach ($titles as $i => $t) {
                    $t = trim((string) $t);
                    $b = trim(str_replace("\r", '', (string) ($bodies[$i] ?? '')));
                    if ($t === '' && $b === '') {
                        continue; // empty new section: ignore
                    }
                    if ($t === '') {
                        $errors[] = 'Every section needs a title.';
                    }
                    if (mb_strlen($t) > 120) {
                        $errors[] = 'Section titles must be 120 characters or fewer.';
                    }
                    $sections[] = ['title' => mb_substr($t, 0, 120), 'body' => $b];
                }
            }
            if (!$sections) {
                $errors[] = 'Keep at least one section.';
            }
            if ($note === '') {
                $errors[] = 'Describe what you changed, e.g. "Added fuel policy". It is shown in the version history.';
            }
            $errors = array_values(array_unique($errors));

            if (!$errors) {
                if ($sections == $currentTerms['sections']) {
                    flash('info', 'No changes to save.');
                    redirect('terms.php');
                }
                $versionId = terms_save($sections, 'content', $note, (int) $user['id']);
                log_activity('terms.edit', 'Edited the terms of use: ' . $note, 'terms', $versionId);
                flash('success', 'Terms of use saved as a new version.');
                redirect('terms.php');
            }
        }

        $title = 'Edit terms';
        view('terms/edit', get_defined_vars());
    }
}
