<?php
/** @var array $values */
/** @var array $errors */
/** @var array $categories */
$isAdmin = $isAdmin ?? false;
$owners = $owners ?? [];
$hours = is_array($values['hours'] ?? null) ? $values['hours'] : decode_hours($values['operating_hours'] ?? null);
$latValue = $values['latitude'] ?? config('center.lat');
$lngValue = $values['longitude'] ?? config('center.lng');
?>

<?php if ($isAdmin): ?>
<section class="form-section">
    <div class="form-section-head">
        <span class="form-section-num">00</span>
        <div><h2>Listing control</h2><p>Assign the owner and set the verification status.</p></div>
    </div>
    <div class="form-grid form-grid-3">
        <div class="field">
            <label for="owner_id">Shop owner</label>
            <select id="owner_id" name="owner_id" class="<?= invalid_class($errors, 'owner_id') ?>" required>
                <option value="">Choose an owner</option>
                <?php foreach ($owners as $owner): ?>
                    <option value="<?= (int) $owner['id'] ?>" <?= selected($values['owner_id'] ?? 0, (int) $owner['id']) ?>>
                        <?= e($owner['owner_name']) ?> — <?= e($owner['email']) ?> (<?= e(status_label($owner['approval_status'])) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($error = field_error($errors, 'owner_id')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="status">Listing status</label>
            <select id="status" name="status">
                <?php foreach (['pending' => 'Pending review', 'approved' => 'Approved / public', 'rejected' => 'Rejected', 'archived' => 'Archived'] as $statusValue => $statusLabel): ?>
                    <option value="<?= e($statusValue) ?>" <?= selected($values['status'] ?? 'pending', $statusValue) ?>><?= e($statusLabel) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($error = field_error($errors, 'status')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label class="check-field check-field-box">
                <input type="checkbox" name="is_featured" value="1" <?= checked($values['is_featured'] ?? 0) ?>>
                <span><strong>Featured listing</strong><br><small>Show this shop in the home page highlights.</small></span>
            </label>
        </div>
    </div>
    <div class="field">
        <label for="rejection_reason">Rejection / review notes <span class="optional">shown to the owner</span></label>
        <textarea id="rejection_reason" name="rejection_reason" rows="2" maxlength="500" placeholder="Explain what needs to change, if rejecting this listing."><?= e($values['rejection_reason'] ?? '') ?></textarea>
    </div>
</section>
<?php endif; ?>

<section class="form-section">
    <div class="form-section-head">
        <span class="form-section-num">01</span>
        <div><h2>Basic information</h2><p>The essentials customers see in the directory.</p></div>
    </div>

    <div class="form-grid">
        <div class="field form-col-2">
            <label for="name">Shop name</label>
            <input type="text" id="name" name="name" value="<?= e($values['name'] ?? '') ?>" maxlength="120" required class="<?= invalid_class($errors, 'name') ?>" placeholder="e.g. Blade & Fade Barbershop">
            <?php if ($error = field_error($errors, 'name')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id" required class="<?= invalid_class($errors, 'category_id') ?>">
                <option value="">Choose a category</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= selected($values['category_id'] ?? 0, (int) $category['id']) ?>><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($error = field_error($errors, 'category_id')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="price_range">Price range</label>
            <select id="price_range" name="price_range">
                <option value="₱" <?= selected($values['price_range'] ?? '₱₱', '₱') ?>>₱ — Budget-friendly</option>
                <option value="₱₱" <?= selected($values['price_range'] ?? '₱₱', '₱₱') ?>>₱₱ — Mid-range</option>
                <option value="₱₱₱" <?= selected($values['price_range'] ?? '₱₱', '₱₱₱') ?>>₱₱₱ — Premium</option>
            </select>
            <?php if ($error = field_error($errors, 'price_range')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>
    </div>

    <div class="field">
        <label for="description">Shop description</label>
        <textarea id="description" name="description" rows="5" maxlength="4000" required class="<?= invalid_class($errors, 'description') ?>" placeholder="Tell customers what makes your shop different, what services you specialise in, and what to expect on a visit."><?= e($values['description'] ?? '') ?></textarea>
        <p class="field-hint">At least 20 characters. Mention your specialities and atmosphere.</p>
        <?php if ($error = field_error($errors, 'description')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
    </div>

    <div class="form-grid">
        <div class="field">
            <label for="contact_number">Contact number</label>
            <input type="tel" id="contact_number" name="contact_number" value="<?= e($values['contact_number'] ?? '') ?>" maxlength="30" required class="<?= invalid_class($errors, 'contact_number') ?>" placeholder="0917 000 0000">
            <?php if ($error = field_error($errors, 'contact_number')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="email">Shop email <span class="optional">optional</span></label>
            <input type="email" id="email" name="email" value="<?= e($values['email'] ?? '') ?>" maxlength="150" class="<?= invalid_class($errors, 'email') ?>" placeholder="shop@example.com">
            <?php if ($error = field_error($errors, 'email')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>
    </div>
</section>

<section class="form-section">
    <div class="form-section-head">
        <span class="form-section-num">02</span>
        <div><h2>Location</h2><p>Pin the exact business location on the map.</p></div>
    </div>

    <div class="form-grid">
        <div class="field form-col-2">
            <label for="address">Street address</label>
            <input type="text" id="address" name="address" value="<?= e($values['address'] ?? '') ?>" maxlength="220" required class="<?= invalid_class($errors, 'address') ?>" placeholder="e.g. Mabini Street, Poblacion, Mati City">
            <?php if ($error = field_error($errors, 'address')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="barangay">Barangay</label>
            <select id="barangay" name="barangay" required class="<?= invalid_class($errors, 'barangay') ?>">
                <option value="">Choose a barangay</option>
                <?php foreach (mati_barangays() as $barangay): ?>
                    <option value="<?= e($barangay) ?>" <?= selected($values['barangay'] ?? '', $barangay) ?>><?= e($barangay) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($error = field_error($errors, 'barangay')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>
    </div>

    <div class="field">
        <label for="landmark">Landmark / directions note <span class="optional">optional</span></label>
        <input type="text" id="landmark" name="landmark" value="<?= e($values['landmark'] ?? '') ?>" maxlength="220" placeholder="e.g. Across from City Hall, beside the pharmacy.">
        <?php if ($error = field_error($errors, 'landmark')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
    </div>

    <div class="map-picker" data-map-picker data-lat="<?= e((string) $latValue) ?>" data-lng="<?= e((string) $lngValue) ?>">
        <div class="map-picker-toolbar">
            <div class="input-icon map-search-input">
                <?= icon('search') ?>
                <input type="text" id="location-search" placeholder="Search an address or landmark in Mati City…" aria-label="Search for an address">
            </div>
            <button type="button" class="btn btn-outline btn-sm" data-location-search><?= icon('search') ?> Search</button>
            <button type="button" class="btn btn-outline btn-sm" data-location-me><?= icon('navigation') ?> My location</button>
        </div>
        <div id="location-map" class="map-picker-canvas" role="application" aria-label="Click the map to pin your shop location"></div>
        <p class="map-picker-hint"><?= icon('info') ?> Click the map or drag the pin to set the exact location. Use the search box if you cannot find it.</p>
        <p class="map-picker-status" data-location-status aria-live="polite"></p>
        <div class="form-grid form-grid-2">
            <div class="field">
                <label for="latitude">Latitude</label>
                <input type="text" inputmode="decimal" id="latitude" name="latitude" value="<?= e((string) $latValue) ?>" required class="<?= invalid_class($errors, 'latitude') ?>" data-lat-input>
                <?php if ($error = field_error($errors, 'latitude')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
            </div>
            <div class="field">
                <label for="longitude">Longitude</label>
                <input type="text" inputmode="decimal" id="longitude" name="longitude" value="<?= e((string) $lngValue) ?>" required class="<?= invalid_class($errors, 'longitude') ?>" data-lng-input>
                <?php if ($error = field_error($errors, 'longitude')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="form-section">
    <div class="form-section-head">
        <span class="form-section-num">03</span>
        <div><h2>Capacity &amp; opening hours</h2><p>Help customers know what to expect before visiting.</p></div>
    </div>

    <div class="form-grid form-grid-3">
        <div class="field">
            <label for="chairs">Barber chairs</label>
            <input type="number" id="chairs" name="chairs" min="0" max="100" value="<?= e((string) ($values['chairs'] ?? 0)) ?>" required class="<?= invalid_class($errors, 'chairs') ?>">
            <p class="field-hint">Use 0 for a salon without barber chairs.</p>
            <?php if ($error = field_error($errors, 'chairs')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="stations">Salon stations</label>
            <input type="number" id="stations" name="stations" min="0" max="100" value="<?= e((string) ($values['stations'] ?? 0)) ?>" required class="<?= invalid_class($errors, 'stations') ?>">
            <p class="field-hint">Use 0 for a barbershop without styling stations.</p>
            <?php if ($error = field_error($errors, 'stations')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>
        <div class="field">
            <label for="capacity">Maximum customer capacity</label>
            <input type="number" id="capacity" name="capacity" min="1" max="300" value="<?= e((string) ($values['capacity'] ?? 10)) ?>" required class="<?= invalid_class($errors, 'capacity') ?>">
            <?php if ($error = field_error($errors, 'capacity')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
        </div>
    </div>

    <div class="hours-editor">
        <div class="hours-editor-head">
            <h3><?= icon('clock') ?> Operating hours</h3>
            <p>Uncheck “Open” for days the shop is closed. Overnight closing times are supported.</p>
        </div>
        <div class="hours-rows">
            <?php foreach (week_days() as $dayKey => $dayLabel): ?>
                <?php $row = $hours[$dayKey] ?? ['closed' => false, 'open' => '09:00', 'close' => '19:00']; ?>
                <div class="hours-row">
                    <label class="hours-day">
                        <input type="checkbox" name="hours[<?= e($dayKey) ?>][closed]" value="1" <?= checked($row['closed'] ?? false) ?>>
                        <span class="closed-toggle">Closed</span>
                        <strong><?= e($dayLabel) ?></strong>
                    </label>
                    <div class="hours-times">
                        <label>
                            <span>Open</span>
                            <input type="time" name="hours[<?= e($dayKey) ?>][open]" value="<?= e($row['open'] ?? '09:00') ?>">
                        </label>
                        <span class="hours-dash">–</span>
                        <label>
                            <span>Close</span>
                            <input type="time" name="hours[<?= e($dayKey) ?>][close]" value="<?= e($row['close'] ?? '19:00') ?>">
                        </label>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($error = field_error($errors, 'hours')): ?><p class="field-error"><?= icon('alert') ?> <?= e($error) ?></p><?php endif; ?>
    </div>
</section>
