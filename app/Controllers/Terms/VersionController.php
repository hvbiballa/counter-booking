<?php

namespace App\Controllers\Terms;

use App\Repositories\TermsRepository;

/**
 * Admin: view one saved version of the terms (with the prices of that time), and restore it.
 */
final class VersionController
{
    public function __invoke(): void
    {
        $user = require_admin();

        $id = (int) get('id');
        $v  = terms_version($id);
        if (!$v) {
            abort(404, 'Version not found.');
        }
        $latestId  = (int) TermsRepository::latestId();
        $isCurrent = $id === $latestId;

        if (is_post() && post('action') === 'restore' && !$isCurrent) {
            // Restore brings back the text only; prices always stay the current ones.
            $newId = terms_save($v['sections'], 'restore', 'Restored the text of version ' . $id, (int) $user['id']);
            log_activity('terms.restore', 'Restored the terms text of version ' . $id, 'terms', $newId);
            flash('success', 'Version ' . $id . ' restored as a new version.');
            redirect('terms.php');
        }

        $view = terms_render($v['sections'], $v['prices']);
        [$typeLabel] = terms_change_types()[$v['change_type']] ?? [$v['change_type']];

        $title = 'Terms version ' . $id;
        view('terms/version', get_defined_vars());
    }
}
