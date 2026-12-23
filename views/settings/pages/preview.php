<?php
// Part of settings/index.php (uses its $s, $val, $chk helpers). The live preview of the home page.
?>
                <div class="brand-view" data-brand-view data-src="<?= e(url('')) ?>">
                    <div class="brand-view-bar"><strong>Preview</strong>
                        <div class="chips" role="group" aria-label="Preview size"><button type="button" class="chip active" data-view="390" aria-pressed="true">Phone</button><button type="button" class="chip" data-view="1200" aria-pressed="false">Computer</button></div></div>
                    <div class="brand-frame"><iframe title="Preview of the home page with these settings" loading="lazy" tabindex="-1"></iframe></div>
                </div>
                <ul class="brand-notes" data-brand-notes aria-live="polite"></ul>
                <div class="form-text">A new logo or photo shows here after you save.</div>
