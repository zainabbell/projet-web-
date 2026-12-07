<section class="section">
    <div class="container">
        <div class="section-head">
            <h1>Contact HomeCare</h1>
            <p>Have a question about multi-property management, service coverage, or urgent maintenance support? Reach our coordination desk.</p>
        </div>

        <div class="grid-2">
            <div class="card">
                <h2>Send Us a Message</h2>
                <form method="post" action="<?= e(url('contact')) ?>" novalidate data-validate-form>
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label for="contact-name">Full Name</label>
                        <input id="contact-name" name="name" type="text" class="form-control <?= !empty($errors['name']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['name'] ?? '') ?>" required minlength="2">
                        <?php if (!empty($errors['name'])): ?>
                            <div class="field-error"><?= e($errors['name']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="contact-email">Email Address</label>
                        <input id="contact-email" name="email" type="email" class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['email'] ?? '') ?>" required>
                        <?php if (!empty($errors['email'])): ?>
                            <div class="field-error"><?= e($errors['email']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="contact-subject">Subject</label>
                        <input id="contact-subject" name="subject" type="text" class="form-control <?= !empty($errors['subject']) ? 'is-invalid' : '' ?>"
                               value="<?= e($old['subject'] ?? '') ?>" required minlength="3">
                        <?php if (!empty($errors['subject'])): ?>
                            <div class="field-error"><?= e($errors['subject']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="contact-message">Message</label>
                        <textarea id="contact-message" name="message" rows="4" class="form-control <?= !empty($errors['message']) ? 'is-invalid' : '' ?>"
                                  required minlength="10"><?= e($old['message'] ?? '') ?></textarea>
                        <?php if (!empty($errors['message'])): ?>
                            <div class="field-error"><?= e($errors['message']) ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary">Send Inquiry</button>
                </form>
            </div>

            <aside class="card">
                <h2>Coordination Center</h2>
                <p class="muted">Our support team operates Monday through Saturday from 08:00 to 18:00.</p>
                <ul style="list-style:none; padding:0; display:grid; gap:0.85rem; margin-top:1.25rem;">
                    <li><strong>Address:</strong> 18 Avenue Habib Bourguiba, Tunis</li>
                    <li><strong>Email:</strong> support@homecare.tn</li>
                    <li><strong>Phone:</strong> +216 71 200 100</li>
                    <li><strong>Service Areas:</strong> Tunis, Ariana, La Marsa, Ben Arous, Sousse, Nabeul, Sfax</li>
                </ul>
            </aside>
        </div>
    </div>
</section>
